<?php

declare(strict_types=1);

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Inventory\Models\Product;
use Modules\Payments\Models\Payment;
use Modules\Sales\Models\CashSale;
use Modules\Sales\Models\CreditNote;
use Modules\Sales\Models\Customer;
use Modules\Sales\Models\DeliveryNote;
use Modules\Sales\Models\Invoice;
use Modules\Sales\Models\RecurringInvoice;
use Modules\Sales\Models\SalesOrder;
use Modules\Sales\Models\SalesOrderItem;
use Modules\Sales\Models\SalesQuote;

class SalesDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->integer('year', (int) now()->year);
        if ($year < 2020 || $year > 2100) {
            $year = (int) now()->year;
        }

        $invoicedTotal = (int) Invoice::whereIn('status', [
            Invoice::STATUS_ISSUED,
            Invoice::STATUS_PAID,
            Invoice::STATUS_OVERDUE,
        ])->sum('total_amount');

        $cashSalesTotal = (int) CashSale::where('status', CashSale::STATUS_COMPLETED)->sum('total_amount');

        $paidTotal = (int) Invoice::whereIn('status', [
            Invoice::STATUS_ISSUED,
            Invoice::STATUS_PAID,
            Invoice::STATUS_OVERDUE,
        ])->sum('amount_paid');

        $openInvoicesCount = Invoice::whereIn('status', [
            Invoice::STATUS_DRAFT,
            Invoice::STATUS_ISSUED,
            Invoice::STATUS_OVERDUE,
        ])->count();

        $openOrdersCount = SalesOrder::whereIn('status', [
            SalesOrder::STATUS_DRAFT,
            SalesOrder::STATUS_CONFIRMED,
        ])->count();

        $stats = [
            'customers_count' => Customer::count(),
            'orders_count' => SalesOrder::count(),
            'open_orders' => $openOrdersCount,
            'open_invoices' => $openInvoicesCount,
            'invoiced_revenue' => $invoicedTotal + $cashSalesTotal,
            'paid_total' => $paidTotal + $cashSalesTotal,
            'outstanding_receivables' => max(0, $invoicedTotal - $paidTotal),
            'collection_pct' => $invoicedTotal > 0 ? min(100, (int) round(($paidTotal / $invoicedTotal) * 100)) : 0,
            'quotes_count' => SalesQuote::count(),
            'quotes_converted' => SalesQuote::where('status', SalesQuote::STATUS_CONVERTED)->count(),
            'recurring_active' => RecurringInvoice::where('status', RecurringInvoice::STATUS_ACTIVE)->count(),
            'credit_notes_total' => (int) CreditNote::whereIn('status', [CreditNote::STATUS_ISSUED, CreditNote::STATUS_APPLIED])->sum('amount'),
            'cash_sales_total' => $cashSalesTotal,
            'deliveries_delivered' => DeliveryNote::where('status', DeliveryNote::STATUS_DELIVERED)->count(),
            'deliveries_total' => DeliveryNote::count(),
        ];

        // Monthly Revenue Trends (Jan-Dec for selected year: Invoices + Cash Sales)
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthlyRevenue = array_fill(0, 12, 0.0);

        $yearInvoices = Invoice::query()
            ->whereYear('invoice_date', $year)
            ->where('status', '!=', Invoice::STATUS_CANCELLED)
            ->get(['invoice_date', 'total_amount']);

        foreach ($yearInvoices as $inv) {
            $mIdx = (int) Carbon::parse($inv->invoice_date)->month - 1;
            $monthlyRevenue[$mIdx] += round(((int) $inv->total_amount) / 100, 2);
        }

        $yearCashSales = CashSale::query()
            ->whereYear('sale_date', $year)
            ->where('status', CashSale::STATUS_COMPLETED)
            ->get(['sale_date', 'total_amount']);

        foreach ($yearCashSales as $cs) {
            $mIdx = (int) Carbon::parse($cs->sale_date)->month - 1;
            $monthlyRevenue[$mIdx] += round(((int) $cs->total_amount) / 100, 2);
        }

        // Top 5 Customers by Billed Revenue
        $topCustomers = Invoice::query()
            ->select('customer_id', DB::raw('SUM(total_amount) as total_billed'), DB::raw('COUNT(*) as invoices_count'))
            ->with('customer:id,code,name')
            ->groupBy('customer_id')
            ->orderByDesc('total_billed')
            ->take(5)
            ->get();

        // Top 5 Selling Products
        $topProducts = SalesOrderItem::query()
            ->leftJoin('products', 'sales_order_items.product_id', '=', 'products.id')
            ->select(
                'sales_order_items.product_id',
                DB::raw('COALESCE(products.name, sales_order_items.description) as product_name'),
                DB::raw('SUM(sales_order_items.quantity) as qty'),
                DB::raw('AVG(sales_order_items.unit_price) as avg_price')
            )
            ->groupBy('sales_order_items.product_id', 'product_name')
            ->orderByDesc('qty')
            ->take(5)
            ->get()
            ->map(function ($row): array {
                $stockQty = $row->product_id
                    ? (int) DB::table('stock_levels')->where('product_id', $row->product_id)->sum('quantity_on_hand')
                    : 0;

                return [
                    'name' => $row->product_name,
                    'price' => (int) round((float) $row->avg_price),
                    'qty' => (int) $row->qty,
                    'in_stock' => $stockQty > 0,
                ];
            });

        if ($topProducts->isEmpty()) {
            $topProducts = Product::query()
                ->withSum('stockLevels as total_qty', 'quantity_on_hand')
                ->take(5)
                ->get()
                ->map(fn (Product $p): array => [
                    'name' => $p->name,
                    'price' => (int) $p->selling_price,
                    'qty' => 0,
                    'in_stock' => ((int) ($p->total_qty ?? 0)) > 0,
                ]);
        }

        // Recent Transactions (Payments)
        $recentTransactions = Payment::query()
            ->with('customer:id,name')
            ->latest('payment_date')
            ->take(5)
            ->get();

        // Recent Sales Activity (Invoices + Sales Orders + Sales Quotes + Credit Notes)
        $invActivities = Invoice::with('customer:id,name')
            ->latest('invoice_date')
            ->take(3)
            ->get()
            ->map(fn (Invoice $inv): array => [
                'code' => $inv->invoice_number,
                'type' => 'Invoice',
                'customer' => $inv->customer?->name ?? '-',
                'amount' => (int) $inv->total_amount,
                'date' => $inv->invoice_date,
                'status' => $inv->status,
            ]);

        $ordActivities = SalesOrder::with('customer:id,name')
            ->latest('order_date')
            ->take(3)
            ->get()
            ->map(fn (SalesOrder $ord): array => [
                'code' => $ord->order_number,
                'type' => 'Sales Order',
                'customer' => $ord->customer?->name ?? '-',
                'amount' => (int) $ord->total_amount,
                'date' => $ord->order_date,
                'status' => $ord->status,
            ]);

        $quoteActivities = SalesQuote::with('customer:id,name')
            ->latest('quote_date')
            ->take(2)
            ->get()
            ->map(fn (SalesQuote $qt): array => [
                'code' => $qt->quote_number,
                'type' => 'Sales Quote',
                'customer' => $qt->customer?->name ?? '-',
                'amount' => (int) $qt->total_amount,
                'date' => $qt->quote_date,
                'status' => $qt->status,
            ]);

        $cnActivities = CreditNote::with('customer:id,name')
            ->latest('issue_date')
            ->take(2)
            ->get()
            ->map(fn (CreditNote $cn): array => [
                'code' => $cn->credit_note_number,
                'type' => 'Credit Note',
                'customer' => $cn->customer?->name ?? '-',
                'amount' => (int) $cn->amount,
                'date' => $cn->issue_date,
                'status' => $cn->status,
            ]);

        $recentActivity = $invActivities
            ->concat($ordActivities)
            ->concat($quoteActivities)
            ->concat($cnActivities)
            ->sortByDesc(fn (array $row) => $row['date']?->timestamp ?? 0)
            ->take(8)
            ->values();

        $chartData = [
            'months' => $months,
            'monthly_revenue' => $monthlyRevenue,
        ];

        return view('admin.sales.dashboard', compact(
            'year',
            'stats',
            'chartData',
            'topCustomers',
            'topProducts',
            'recentTransactions',
            'recentActivity'
        ));
    }
}

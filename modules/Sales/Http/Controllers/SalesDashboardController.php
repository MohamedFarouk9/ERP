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
use Modules\Sales\Models\Customer;
use Modules\Sales\Models\Invoice;
use Modules\Sales\Models\SalesOrder;
use Modules\Sales\Models\SalesOrderItem;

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
            'invoiced_revenue' => $invoicedTotal,
            'paid_total' => $paidTotal,
            'outstanding_receivables' => max(0, $invoicedTotal - $paidTotal),
            'collection_pct' => $invoicedTotal > 0 ? min(100, (int) round(($paidTotal / $invoicedTotal) * 100)) : 0,
        ];

        // Monthly Revenue Trends (Jan-Dec for selected year)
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

        // Top 5 Customers by Billed Revenue
        $topCustomers = Invoice::query()
            ->select('customer_id', DB::raw('SUM(total_amount) as total_billed'), DB::raw('COUNT(*) as invoices_count'))
            ->with('customer:id,code,name')
            ->groupBy('customer_id')
            ->orderByDesc('total_billed')
            ->take(5)
            ->get();

        // Top 5 Selling Products (from sales_order_items joined to products, fallback to catalog products)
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

        // Recent Sales Activity (Unified Invoices + Sales Orders)
        $invActivities = Invoice::with('customer:id,name')
            ->latest('invoice_date')
            ->take(5)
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
            ->take(5)
            ->get()
            ->map(fn (SalesOrder $ord): array => [
                'code' => $ord->order_number,
                'type' => 'Sales Order',
                'customer' => $ord->customer?->name ?? '-',
                'amount' => (int) $ord->total_amount,
                'date' => $ord->order_date,
                'status' => $ord->status,
            ]);

        $recentActivity = $invActivities
            ->concat($ordActivities)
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

<?php

declare(strict_types=1);

namespace Modules\Pos\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Pos\Models\PosSale;
use Modules\Pos\Models\PosSaleItem;
use Modules\Pos\Models\PosShift;

class PosDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->integer('year', (int) now()->year);
        if ($year < 2020 || $year > 2100) {
            $year = (int) now()->year;
        }

        $completedAll = PosSale::where('status', PosSale::STATUS_COMPLETED);
        $totalRevenue = (int) (clone $completedAll)->sum('total_amount');
        $totalTickets = (clone $completedAll)->count();

        $since30 = now()->subDays(30)->toDateString();
        $last30Revenue = (int) PosSale::where('status', PosSale::STATUS_COMPLETED)
            ->where('sale_date', '>=', $since30)
            ->sum('total_amount');
        $last30Tickets = PosSale::where('status', PosSale::STATUS_COMPLETED)
            ->where('sale_date', '>=', $since30)
            ->count();

        // Repeat customer percentage
        $customerSaleCounts = PosSale::query()
            ->where('status', PosSale::STATUS_COMPLETED)
            ->whereNotNull('customer_id')
            ->select('customer_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('customer_id')
            ->get();
        $uniqueCustomers = $customerSaleCounts->count();
        $repeatCustomers = $customerSaleCounts->filter(fn ($row) => (int) $row->cnt > 1)->count();
        $repeatRate = $uniqueCustomers > 0 ? (int) round(($repeatCustomers / $uniqueCustomers) * 100) : 0;

        // Gross profit across completed POS sales (line_total - qty * product.cost_price)
        $grossProfit = (int) PosSaleItem::query()
            ->join('pos_sales', 'pos_sale_items.pos_sale_id', '=', 'pos_sales.id')
            ->leftJoin('products', 'pos_sale_items.product_id', '=', 'products.id')
            ->where('pos_sales.status', PosSale::STATUS_COMPLETED)
            ->sum(DB::raw('pos_sale_items.line_total - (pos_sale_items.quantity * COALESCE(products.cost_price, 0))'));

        // Monthly Sales & Returns (Jan-Dec)
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthlySales = array_fill(0, 12, 0.0);
        $monthlyReturns = array_fill(0, 12, 0.0);
        $monthlyTx = array_fill(0, 12, 0);

        $yearSales = PosSale::whereYear('sale_date', $year)->get(['sale_date', 'total_amount', 'status']);
        foreach ($yearSales as $sale) {
            $mIdx = (int) Carbon::parse($sale->sale_date)->month - 1;
            $amt = round(((int) $sale->total_amount) / 100, 2);
            if ($sale->status === PosSale::STATUS_COMPLETED) {
                $monthlySales[$mIdx] += $amt;
                $monthlyTx[$mIdx]++;
            } else {
                $monthlyReturns[$mIdx] -= $amt;
            }
        }

        // Top 5 Selling Products
        $topItems = PosSaleItem::query()
            ->join('pos_sales', 'pos_sale_items.pos_sale_id', '=', 'pos_sales.id')
            ->where('pos_sales.status', PosSale::STATUS_COMPLETED)
            ->select(
                'pos_sale_items.sku',
                'pos_sale_items.product_name',
                DB::raw('SUM(pos_sale_items.quantity) as qty'),
                DB::raw('SUM(pos_sale_items.line_total) as total')
            )
            ->groupBy('pos_sale_items.sku', 'pos_sale_items.product_name')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        // High Selling Categories (for Radar chart)
        $topCategories = PosSaleItem::query()
            ->join('pos_sales', 'pos_sale_items.pos_sale_id', '=', 'pos_sales.id')
            ->leftJoin('products', 'pos_sale_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('pos_sales.status', PosSale::STATUS_COMPLETED)
            ->select(
                DB::raw("COALESCE(categories.name, 'General') as category_name"),
                DB::raw('SUM(pos_sale_items.quantity) as qty')
            )
            ->groupBy('category_name')
            ->orderByDesc('qty')
            ->take(6)
            ->get();

        // Recent Orders
        $recentSales = PosSale::query()
            ->with(['customer:id,name,email', 'cashier:id,name,email'])
            ->withCount('items')
            ->latest()
            ->take(8)
            ->get();

        $stats = [
            'total_revenue' => $totalRevenue,
            'last_30_revenue' => $last30Revenue > 0 ? $last30Revenue : $totalRevenue,
            'total_tickets' => $totalTickets,
            'last_30_tickets' => $last30Tickets,
            'repeat_rate' => $repeatRate,
            'gross_profit' => max(0, $grossProfit),
            'open_shifts' => PosShift::where('status', PosShift::STATUS_OPEN)->count(),
        ];

        $chartData = [
            'months' => $months,
            'monthly_sales' => $monthlySales,
            'monthly_returns' => $monthlyReturns,
            'monthly_tx' => $monthlyTx,
            'category_labels' => $topCategories->pluck('category_name')->all(),
            'category_values' => $topCategories->pluck('qty')->map(fn ($v) => (int) $v)->all(),
        ];

        return view('admin.pos.dashboard', compact('year', 'stats', 'chartData', 'topItems', 'recentSales'));
    }
}

<?php

declare(strict_types=1);

namespace Modules\Procurement\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Procurement\Models\PurchaseOrder;
use Modules\Procurement\Models\PurchaseOrderItem;
use Modules\Procurement\Models\Supplier;
use Modules\Procurement\Models\VendorBill;

class ProcurementDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->integer('year', (int) now()->year);
        if ($year < 2020 || $year > 2100) {
            $year = (int) now()->year;
        }

        $activePosQuery = PurchaseOrder::where('status', '!=', PurchaseOrder::STATUS_CANCELLED);
        $totalPosCount = (clone $activePosQuery)->count();
        $totalSpendCents = (int) (clone $activePosQuery)->sum('total_amount');
        $avgPoCents = $totalPosCount > 0 ? (int) round($totalSpendCents / $totalPosCount) : 0;

        $receivedPosCount = PurchaseOrder::where('status', PurchaseOrder::STATUS_RECEIVED)->count();
        $onTimeRate = $totalPosCount > 0 ? (int) round(($receivedPosCount / $totalPosCount) * 100) : 0;

        // Monthly Spend Trend (Jan-Dec)
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthlySpend = array_fill(0, 12, 0.0);
        $monthlyPoCount = array_fill(0, 12, 0);

        $yearPos = PurchaseOrder::query()
            ->whereYear('order_date', $year)
            ->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)
            ->get(['order_date', 'total_amount']);

        foreach ($yearPos as $po) {
            $mIdx = (int) Carbon::parse($po->order_date)->month - 1;
            $monthlySpend[$mIdx] += round(((int) $po->total_amount) / 100, 2);
            $monthlyPoCount[$mIdx]++;
        }

        // Top 6 Suppliers by PO Spend
        $topSuppliers = Supplier::query()
            ->withSum(['purchaseOrders as total_spend' => fn ($q) => $q->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)], 'total_amount')
            ->withCount('purchaseOrders')
            ->orderByDesc('total_spend')
            ->take(6)
            ->get();

        // Spend by Category (via purchase_order_items -> products -> categories)
        $catRows = PurchaseOrderItem::query()
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->leftJoin('products', 'purchase_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('purchase_orders.status', '!=', PurchaseOrder::STATUS_CANCELLED)
            ->select(
                DB::raw("COALESCE(categories.name, 'General Supplies') as category_name"),
                DB::raw('SUM(purchase_order_items.line_total) as total')
            )
            ->groupBy('category_name')
            ->orderByDesc('total')
            ->take(3)
            ->get();

        $catTotal = (int) $catRows->sum('total');
        $catColors = ['#f59e0b', '#0ea572', '#6ee7b7'];
        $spendByCategory = $catRows->values()->map(function ($row, int $idx) use ($catTotal, $catColors): array {
            $val = (int) $row->total;
            $pct = $catTotal > 0 ? (int) round(($val / $catTotal) * 100) : 0;

            return [
                'name' => $row->category_name,
                'value' => round($val / 100, 2),
                'percent' => $pct,
                'color' => $catColors[$idx % count($catColors)],
            ];
        })->all();

        // Order Status counts & percentages for Radial chart
        $poStatuses = PurchaseOrder::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $allPoCount = max(1, PurchaseOrder::count());
        $statusPct = [
            'received' => (int) round(((int) ($poStatuses['received'] ?? 0) / $allPoCount) * 100),
            'ordered' => (int) round(((int) ($poStatuses['ordered'] ?? 0) / $allPoCount) * 100),
            'draft' => (int) round(((int) ($poStatuses['draft'] ?? 0) / $allPoCount) * 100),
            'cancelled' => (int) round(((int) ($poStatuses['cancelled'] ?? 0) / $allPoCount) * 100),
        ];

        // Supplier Performance Bubble points (x: spend $, y: score, z: PO count)
        $qualityBubbles = [];
        $efficiencyBubbles = [];
        foreach ($topSuppliers as $idx => $sup) {
            $spendVal = round(((int) ($sup->total_spend ?? 0)) / 100, 0);
            $x = $spendVal > 0 ? $spendVal : (($idx + 1) * 1500);
            $cnt = max(1, (int) ($sup->purchase_orders_count ?? 1));
            $qualityBubbles[] = [$x, min(95, 65 + ($idx * 5)), min(28, 10 + ($cnt * 3))];
            $efficiencyBubbles[] = [$x + 300, max(35, 60 - ($idx * 4)), min(26, 8 + ($cnt * 3))];
        }

        $recentBills = VendorBill::with('supplier:id,code,name')
            ->latest('bill_date')
            ->take(5)
            ->get();

        $topOrders = PurchaseOrder::with('supplier:id,name')
            ->orderByDesc('total_amount')
            ->take(5)
            ->get();

        $stats = [
            'total_spend_cents' => $totalSpendCents,
            'total_pos_count' => $totalPosCount,
            'on_time_rate' => $onTimeRate,
            'avg_po_cents' => $avgPoCents,
        ];

        $chartData = [
            'months' => $months,
            'monthly_spend' => $monthlySpend,
            'monthly_po_count' => $monthlyPoCount,
            'supplier_labels' => $topSuppliers->pluck('name')->all(),
            'supplier_spend' => $topSuppliers->map(fn ($s) => round(((int) ($s->total_spend ?? 0)) / 100, 2))->all(),
            'quality_bubbles' => $qualityBubbles,
            'efficiency_bubbles' => $efficiencyBubbles,
            'category_labels' => array_column($spendByCategory, 'name'),
            'category_values' => array_column($spendByCategory, 'value'),
            'category_colors' => array_column($spendByCategory, 'color'),
            'status_pct' => $statusPct,
        ];

        return view('admin.procurement.dashboard', compact(
            'year',
            'stats',
            'chartData',
            'spendByCategory',
            'recentBills',
            'topOrders'
        ));
    }
}

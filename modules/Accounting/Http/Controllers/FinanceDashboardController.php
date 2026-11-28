<?php

declare(strict_types=1);

namespace Modules\Accounting\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Finance\Models\Budget;
use Modules\Finance\Models\Expense;
use Modules\Hrm\Models\PayrollRun;
use Modules\Payments\Models\Payment;
use Modules\Pos\Models\PosSale;
use Modules\Sales\Models\Invoice;

class FinanceDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->integer('year', (int) now()->year);
        if ($year < 2020 || $year > 2100) {
            $year = (int) now()->year;
        }

        // Totals
        $b2bRevenue = (int) Invoice::where('status', '!=', Invoice::STATUS_CANCELLED)->sum('total_amount');
        $posRevenue = (int) PosSale::where('status', PosSale::STATUS_COMPLETED)->sum('total_amount');
        $totalRevenue = $b2bRevenue + $posRevenue;

        $opExpenses = (int) Expense::whereIn('status', [Expense::STATUS_APPROVED, Expense::STATUS_PAID])->sum('total_amount');
        $payrollExpenses = (int) PayrollRun::where('status', PayrollRun::STATUS_PAID)->sum('total_net');
        $totalExpenses = $opExpenses + $payrollExpenses;

        $netProfit = $totalRevenue - $totalExpenses;
        $pendingInvoices = Invoice::whereIn('status', [Invoice::STATUS_DRAFT, Invoice::STATUS_ISSUED, Invoice::STATUS_OVERDUE])->count();

        $totalBudget = (int) Budget::sum('allocated_amount');
        $budgetUtilization = $totalBudget > 0 ? min(100, (int) round(($opExpenses / $totalBudget) * 100)) : 0;

        // Monthly Revenue, Expense & Profit Margin (Jan-Dec)
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthlyRevenue = array_fill(0, 12, 0.0);
        $monthlyExpense = array_fill(0, 12, 0.0);
        $monthlyMargin = array_fill(0, 12, 0.0);

        foreach (Invoice::whereYear('invoice_date', $year)->where('status', '!=', Invoice::STATUS_CANCELLED)->get(['invoice_date', 'total_amount']) as $inv) {
            $m = (int) Carbon::parse($inv->invoice_date)->month - 1;
            $monthlyRevenue[$m] += round(((int) $inv->total_amount) / 100, 2);
        }
        foreach (PosSale::whereYear('sale_date', $year)->where('status', PosSale::STATUS_COMPLETED)->get(['sale_date', 'total_amount']) as $sale) {
            $m = (int) Carbon::parse($sale->sale_date)->month - 1;
            $monthlyRevenue[$m] += round(((int) $sale->total_amount) / 100, 2);
        }
        foreach (Expense::whereYear('expense_date', $year)->whereIn('status', [Expense::STATUS_APPROVED, Expense::STATUS_PAID])->get(['expense_date', 'total_amount']) as $exp) {
            $m = (int) Carbon::parse($exp->expense_date)->month - 1;
            $monthlyExpense[$m] += round(((int) $exp->total_amount) / 100, 2);
        }
        foreach (PayrollRun::whereYear('pay_date', $year)->where('status', PayrollRun::STATUS_PAID)->get(['pay_date', 'total_net']) as $run) {
            $m = (int) Carbon::parse($run->pay_date)->month - 1;
            $monthlyExpense[$m] += round(((int) $run->total_net) / 100, 2);
        }
        for ($i = 0; $i < 12; $i++) {
            $monthlyMargin[$i] = round($monthlyRevenue[$i] - $monthlyExpense[$i], 2);
        }

        // Revenue Donut Breakdown
        $paymentsCollected = (int) Payment::where('status', Payment::STATUS_COMPLETED)->sum('amount');
        $revSum = max(1, $b2bRevenue + $posRevenue);
        $b2bPct = (int) round(($b2bRevenue / $revSum) * 100);
        $posPct = 100 - $b2bPct;

        // Expense Breakdown by Category + Payroll
        $expCatRows = Expense::query()
            ->leftJoin('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
            ->whereIn('expenses.status', [Expense::STATUS_APPROVED, Expense::STATUS_PAID])
            ->select(
                DB::raw("COALESCE(expense_categories.name, 'Operations') as cat_name"),
                DB::raw('SUM(expenses.total_amount) as total')
            )
            ->groupBy('cat_name')
            ->orderByDesc('total')
            ->take(2)
            ->get();

        $expenseBreakdown = [];
        $expPalette = ['#f59e0b', '#9333ea', '#14b8a6'];
        if ($payrollExpenses > 0) {
            $expenseBreakdown[] = ['name' => 'Salaries', 'amount' => $payrollExpenses];
        }
        foreach ($expCatRows as $row) {
            $expenseBreakdown[] = ['name' => $row->cat_name, 'amount' => (int) $row->total];
        }
        $expenseBreakdown = array_slice($expenseBreakdown, 0, 3);
        $expTotalAll = max(1, array_sum(array_column($expenseBreakdown, 'amount')));
        foreach ($expenseBreakdown as $idx => &$eb) {
            $eb['percent'] = (int) round(($eb['amount'] / $expTotalAll) * 100);
            $eb['color'] = $expPalette[$idx % count($expPalette)];
        }
        unset($eb);

        $topExpense = $expenseBreakdown[0] ?? ['name' => 'Expenses', 'percent' => 0];

        $recentInvoices = Invoice::with('customer:id,name')
            ->latest('invoice_date')
            ->take(5)
            ->get();

        $recentPayments = Payment::with(['paymentMethod:id,name', 'customer:id,name', 'invoice:id,invoice_number'])
            ->latest('payment_date')
            ->take(8)
            ->get();

        $stats = [
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'pending_invoices' => $pendingInvoices,
            'budget_utilization' => $budgetUtilization,
            'net_profit' => $netProfit,
            'payments_collected' => $paymentsCollected,
            'primary_rev_pct' => max($b2bPct, $posPct),
        ];

        $chartData = [
            'months' => $months,
            'monthly_revenue' => $monthlyRevenue,
            'monthly_expense' => $monthlyExpense,
            'monthly_margin' => $monthlyMargin,
            'revenue_mix' => [
                round($b2bRevenue / 100, 2),
                round($posRevenue / 100, 2),
                round($paymentsCollected / 100, 2),
            ],
            'expense_labels' => array_column($expenseBreakdown, 'name'),
            'expense_values' => array_map(fn ($e) => round($e['amount'] / 100, 2), $expenseBreakdown),
            'expense_colors' => array_column($expenseBreakdown, 'color'),
        ];

        return view('admin.accounting.dashboard', compact(
            'year',
            'stats',
            'chartData',
            'expenseBreakdown',
            'topExpense',
            'recentInvoices',
            'recentPayments'
        ));
    }
}

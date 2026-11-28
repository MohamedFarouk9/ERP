<?php

declare(strict_types=1);

namespace Modules\Hrm\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Hrm\Models\Attendance;
use Modules\Hrm\Models\Employee;
use Modules\Hrm\Models\LeaveRequest;
use Modules\Hrm\Models\PayrollRun;

class HrmDashboardController extends Controller
{
    public function index(): View
    {
        $totalEmployees = Employee::count();
        $activeEmployees = Employee::where('status', Employee::STATUS_ACTIVE)->count();
        $onLeaveEmployees = Employee::where('status', Employee::STATUS_ON_LEAVE)->count();
        $terminatedEmployees = Employee::where('status', Employee::STATUS_TERMINATED)->count();

        $hiredThisMonth = Employee::whereYear('hire_date', now()->year)
            ->whereMonth('hire_date', now()->month)
            ->count();

        $today = now()->toDateString();

        $todayStatusCounts = Attendance::query()
            ->where('work_date', $today)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $presentCount = (int) ($todayStatusCounts[Attendance::STATUS_PRESENT] ?? 0);
        $lateCount = (int) ($todayStatusCounts[Attendance::STATUS_LATE] ?? 0);
        $absentCount = (int) ($todayStatusCounts[Attendance::STATUS_ABSENT] ?? 0);
        $remoteCount = (int) ($todayStatusCounts[Attendance::STATUS_REMOTE] ?? 0);
        $presentToday = $presentCount + $lateCount + $remoteCount;

        $onLeaveToday = LeaveRequest::query()
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->count();

        $onLeaveDisplay = max($onLeaveToday, $onLeaveEmployees);

        $pendingLeaves = LeaveRequest::where('status', LeaveRequest::STATUS_PENDING)->count();
        $approvedLeaves = LeaveRequest::where('status', LeaveRequest::STATUS_APPROVED)->count();

        $monthlyPayrollLiability = (int) Employee::where('status', Employee::STATUS_ACTIVE)->sum('base_salary');
        $avgSalary = $activeEmployees > 0 ? (int) round($monthlyPayrollLiability / $activeEmployees) : 0;

        $payrollHistory = PayrollRun::orderBy('period_month')->take(6)->get(['period_month', 'total_gross', 'total_net', 'status', 'pay_date']);
        $latestRun = $payrollHistory->last();
        $prevRun = $payrollHistory->count() >= 2 ? $payrollHistory->get($payrollHistory->count() - 2) : null;

        $lastMonthPayroll = (int) ($prevRun?->total_net ?? $latestRun?->total_net ?? $monthlyPayrollLiability);
        $currentPayroll = (int) ($latestRun?->total_net ?? $monthlyPayrollLiability);
        $momGrowth = $lastMonthPayroll > 0
            ? round((($currentPayroll - $lastMonthPayroll) / $lastMonthPayroll) * 100, 1)
            : 0.0;

        $deptBreakdown = Employee::query()
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->select(DB::raw("COALESCE(departments.name, 'Unassigned') as dept_name"), DB::raw('COUNT(employees.id) as total'))
            ->groupBy('dept_name')
            ->orderByDesc('total')
            ->get();

        // Weekly attendance trend (Mon..Sun of current week)
        $weekStart = Carbon::now()->startOfWeek();
        $weekDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $weeklyAttendance = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $weekStart->copy()->addDays($i)->toDateString();
            $weeklyAttendance[] = Attendance::query()
                ->where('work_date', $d)
                ->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE, Attendance::STATUS_REMOTE])
                ->count();
        }

        // Top 3 employees by attendance records (fallback to newest active employees)
        $topEmployees = Employee::query()
            ->withCount(['attendances as present_days' => fn ($q) => $q->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_REMOTE])])
            ->orderByDesc('present_days')
            ->orderByDesc('base_salary')
            ->take(3)
            ->get();

        $recentEmployees = Employee::query()
            ->latest()
            ->take(4)
            ->get();

        $recentPayrolls = PayrollRun::orderByDesc('pay_date')->take(6)->get();

        $attendanceRate = $activeEmployees > 0 ? min(100.0, round(($presentToday / $activeEmployees) * 100, 1)) : 0.0;
        $retentionRate = $totalEmployees > 0 ? round(($activeEmployees / $totalEmployees) * 100, 1) : 100.0;

        $stats = [
            'total_employees' => $totalEmployees,
            'active_employees' => $activeEmployees,
            'on_leave_employees' => $onLeaveEmployees,
            'terminated_employees' => $terminatedEmployees,
            'hired_this_month' => $hiredThisMonth,
            'departments_count' => $deptBreakdown->count(),
            'on_leave_today' => $onLeaveDisplay,
            'attendance_rate' => $attendanceRate,
            'retention_rate' => $retentionRate,
            'present_today' => $presentCount,
            'late_today' => $lateCount,
            'absent_today' => $absentCount,
            'remote_today' => $remoteCount,
            'pending_leaves' => $pendingLeaves,
            'approved_leaves' => $approvedLeaves,
            'monthly_payroll_liability' => $monthlyPayrollLiability,
            'avg_salary' => $avgSalary,
            'last_month_payroll' => $lastMonthPayroll,
            'mom_growth' => $momGrowth,
        ];

        $chartData = [
            'dept_labels' => $deptBreakdown->pluck('dept_name')->all(),
            'dept_counts' => $deptBreakdown->pluck('total')->map(fn ($v) => (int) $v)->all(),
            'week_days' => $weekDays,
            'weekly_attendance' => $weeklyAttendance,
            'payroll_months' => $payrollHistory->isNotEmpty()
                ? $payrollHistory->pluck('period_month')->all()
                : [now()->subMonths(2)->format('M'), now()->subMonth()->format('M'), now()->format('M')],
            'payroll_net' => $payrollHistory->isNotEmpty()
                ? $payrollHistory->map(fn ($r) => round($r->total_net / 100, 2))->all()
                : [round($monthlyPayrollLiability / 100, 2), round($monthlyPayrollLiability / 100, 2), round($monthlyPayrollLiability / 100, 2)],
        ];

        return view('admin.hrm.dashboard', compact(
            'stats',
            'chartData',
            'deptBreakdown',
            'topEmployees',
            'recentEmployees',
            'recentPayrolls'
        ));
    }
}

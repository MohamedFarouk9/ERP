<?php

declare(strict_types=1);

namespace Modules\Hrm\Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Modules\Core\Services\TenantContext;
use Modules\Hrm\Models\Attendance;
use Modules\Hrm\Models\Employee;
use Modules\Hrm\Models\LeaveRequest;
use Modules\Hrm\Models\PayrollItem;
use Modules\Hrm\Models\PayrollRun;
use Modules\Users\Models\Department;

class HrmDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = app(TenantContext::class)->requireId();
        $admin = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->first();
        $depts = Department::withoutGlobalScopes()->where('tenant_id', $tenantId)->pluck('id', 'code')->all();

        $staffDefs = [
            ['EMP-001', 'ENG', 'Evelyn', 'Hayes', 'Product Manager', 920000, 'active', 18],
            ['EMP-002', 'ENG', 'Emily', 'Carter', 'Android Developer', 840000, 'active', 14],
            ['EMP-003', 'ENG', 'Daniel', 'Roberts', 'Lead UI/UX Designer', 790000, 'active', 22],
            ['EMP-004', 'ENG', 'Marcus', 'Vance', 'Staff Backend Engineer', 980000, 'active', 30],
            ['EMP-005', 'ENG', 'Alex', 'Thompson', 'Senior Laravel Engineer', 880000, 'active', 11],
            ['EMP-006', 'ENG', 'Thomas', 'Mervin', 'DevOps Architect', 940000, 'active', 26],
            ['EMP-007', 'ENG', 'Regina', 'Bryant', 'iOS Developer', 820000, 'active', 0],
            ['EMP-008', 'ENG', 'Kevin', 'Patel', 'QA Automation Lead', 710000, 'active', 15],
            ['EMP-009', 'ENG', 'Priya', 'Sharma', 'Cloud Security Engineer', 910000, 'on_leave', 20],
            ['EMP-010', 'MKT', 'Maria', 'Garcia', 'Growth Marketing Lead', 740000, 'active', 16],
            ['EMP-011', 'MKT', 'Chloe', 'Bennett', 'Content Strategist', 580000, 'active', 9],
            ['EMP-012', 'MKT', 'Liam', 'OConnor', 'Performance Ads Manager', 660000, 'active', 12],
            ['EMP-013', 'MKT', 'Sophia', 'Chen', 'Brand Director', 850000, 'active', 28],
            ['EMP-014', 'MKT', 'Noah', 'Kim', 'SEO Specialist', 540000, 'active', 0],
            ['EMP-015', 'FIN', 'Sarah', 'Jenkins', 'Senior Accountant', 720000, 'active', 32],
            ['EMP-016', 'FIN', 'Lina', 'Khoury', 'Financial Analyst', 650000, 'active', 19],
            ['EMP-017', 'FIN', 'Avery', 'Thompson', 'Treasury Controller', 810000, 'active', 25],
            ['EMP-018', 'FIN', 'Hassan', 'Al-Mansoor', 'Tax Compliance Lead', 690000, 'active', 13],
            ['EMP-019', 'FIN', 'Claire', 'Dubois', 'AP/AR Specialist', 520000, 'on_leave', 17],
            ['EMP-020', 'SLS', 'David', 'Miller', 'Sales Director', 960000, 'active', 34],
            ['EMP-021', 'SLS', 'Ethan', 'Walker', 'Enterprise Account Exec', 760000, 'active', 21],
            ['EMP-022', 'SLS', 'Madison', 'Clark', 'Mid-Market AE', 640000, 'active', 8],
            ['EMP-023', 'SLS', 'Tariq', 'Mansour', 'Solutions Consultant', 680000, 'active', 15],
            ['EMP-024', 'SLS', 'Hannah', 'Brooks', 'SDR Team Lead', 550000, 'active', 0],
            ['EMP-025', 'OPS', 'Nadia', 'Hassan', 'Warehouse Supervisor', 560000, 'active', 24],
            ['EMP-026', 'OPS', 'Omar', 'Farouk', 'Procurement Specialist', 590000, 'active', 18],
            ['EMP-027', 'OPS', 'Lucas', 'Silva', 'Inventory Coordinator', 480000, 'active', 10],
            ['EMP-028', 'OPS', 'Grace', 'Nguyen', 'Logistics Analyst', 530000, 'terminated', 29],
            ['EMP-029', 'HRM', 'Elena', 'Rostova', 'HR Business Partner', 640000, 'active', 23],
            ['EMP-030', 'HRM', 'Maya', 'Alvarez', 'Talent Acquisition Lead', 610000, 'active', 14],
            ['EMP-031', 'HRM', 'Victor', 'Stone', 'Payroll Administrator', 570000, 'on_leave', 19],
            ['EMP-032', 'HRM', 'Zoe', 'Keller', 'People Ops Coordinator', 490000, 'terminated', 27],
        ];

        $employees = [];
        foreach ($staffDefs as $idx => [$code, $deptCode, $first, $last, $title, $salary, $status, $monthsAgo]) {
            $employees[] = Employee::firstOrCreate(
                ['tenant_id' => $tenantId, 'employee_code' => $code],
                [
                    'department_id' => $depts[$deptCode] ?? null,
                    'first_name' => $first,
                    'last_name' => $last,
                    'email' => strtolower("{$first}.{$last}@acme.test"),
                    'phone' => sprintf('+1-555-%04d', 1900 + $idx),
                    'job_title' => $title,
                    'employment_type' => 'full_time',
                    'hire_date' => $monthsAgo === 0 ? now()->startOfMonth()->addDays($idx % 5)->toDateString() : now()->subMonths($monthsAgo)->toDateString(),
                    'base_salary' => $salary,
                    'currency_code' => 'USD',
                    'status' => $status,
                ]
            );
        }

        // Seed full 7-day weekly attendance (Mon..Sun of current week + today)
        $weekStart = Carbon::now()->startOfWeek();
        $activeEmps = array_values(array_filter($employees, fn (Employee $e) => $e->status === Employee::STATUS_ACTIVE));

        for ($d = 0; $d < 7; $d++) {
            $workDate = $weekStart->copy()->addDays($d)->toDateString();
            foreach ($activeEmps as $idx => $emp) {
                // Weekend lighter attendance, Thursday slightly more late/remote for visual variety
                if ($d >= 5 && $idx % 3 !== 0) {
                    continue;
                }
                $attStatus = match (true) {
                    ($idx + $d) % 13 === 0 => Attendance::STATUS_ABSENT,
                    ($idx + $d) % 7 === 0 => Attendance::STATUS_LATE,
                    ($idx + $d) % 4 === 0 => Attendance::STATUS_REMOTE,
                    default => Attendance::STATUS_PRESENT,
                };

                Attendance::firstOrCreate(
                    ['tenant_id' => $tenantId, 'employee_id' => $emp->id, 'work_date' => $workDate],
                    [
                        'check_in' => $attStatus === Attendance::STATUS_ABSENT ? null : ($attStatus === Attendance::STATUS_LATE ? '09:35:00' : '08:52:00'),
                        'check_out' => $attStatus === Attendance::STATUS_ABSENT ? null : '17:10:00',
                        'status' => $attStatus,
                    ]
                );
            }
        }

        // Seed 12 Leave Requests (Pending, Approved, Rejected)
        if (LeaveRequest::withoutGlobalScopes()->where('tenant_id', $tenantId)->count() === 0) {
            $leaveDefs = [
                [1, 'annual', 2, 5, LeaveRequest::STATUS_PENDING, 'Annual family trip'],
                [3, 'sick', 1, 2, LeaveRequest::STATUS_PENDING, 'Dental procedure recovery'],
                [5, 'annual', 7, 11, LeaveRequest::STATUS_PENDING, 'Holiday travel'],
                [10, 'unpaid', 3, 4, LeaveRequest::STATUS_PENDING, 'Personal errands'],
                [14, 'annual', 10, 14, LeaveRequest::STATUS_PENDING, 'Overseas wedding'],
                [8, 'annual', -1, 3, LeaveRequest::STATUS_APPROVED, 'Approved vacation'],
                [18, 'sick', -2, 1, LeaveRequest::STATUS_APPROVED, 'Medical leave'],
                [30, 'annual', -1, 4, LeaveRequest::STATUS_APPROVED, 'Scheduled PTO'],
                [2, 'sick', -12, -10, LeaveRequest::STATUS_APPROVED, 'Flu recovery'],
                [6, 'annual', -20, -16, LeaveRequest::STATUS_APPROVED, 'Summer break'],
                [11, 'unpaid', -8, -7, LeaveRequest::STATUS_REJECTED, 'Peak campaign week'],
                [21, 'annual', -5, -3, LeaveRequest::STATUS_APPROVED, 'Long weekend'],
            ];

            foreach ($leaveDefs as [$eIdx, $type, $startOff, $endOff, $status, $reason]) {
                $emp = $employees[$eIdx % count($employees)];
                $start = now()->addDays($startOff);
                $end = now()->addDays($endOff);
                LeaveRequest::create([
                    'tenant_id' => $tenantId,
                    'employee_id' => $emp->id,
                    'leave_type' => $type,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'days_count' => max(1, $endOff - $startOff + 1),
                    'reason' => $reason,
                    'status' => $status,
                    'reviewed_by' => $status === LeaveRequest::STATUS_PENDING ? null : $admin?->id,
                    'reviewed_at' => $status === LeaveRequest::STATUS_PENDING ? null : now()->subDays(2),
                ]);
            }
        }

        // Seed 6 Monthly Payroll Runs (last 6 months with gradual MoM growth)
        $growthFactors = [0.92, 0.95, 0.94, 0.98, 0.99, 1.03];
        foreach ([6, 5, 4, 3, 2, 1] as $idx => $mAgo) {
            $monthDate = now()->subMonths($mAgo);
            $monthStr = $monthDate->format('Y-m');
            $num = 'PAYROLL-'.$monthDate->format('Ym');

            $run = PayrollRun::firstOrCreate(
                ['tenant_id' => $tenantId, 'payroll_number' => $num],
                [
                    'period_month' => $monthStr,
                    'pay_date' => $monthDate->copy()->endOfMonth()->toDateString(),
                    'status' => PayrollRun::STATUS_PAID,
                    'processed_by' => $admin?->id,
                    'paid_at' => $monthDate->copy()->endOfMonth(),
                ]
            );

            if ($run->items()->count() === 0) {
                $gross = 0;
                $ded = 0;
                $net = 0;
                $factor = $growthFactors[$idx];

                foreach ($activeEmps as $emp) {
                    $base = (int) round($emp->base_salary * $factor);
                    $allow = (int) round($base * 0.12);
                    $g = $base + $allow;
                    $d = (int) round($g * 0.11);
                    $n = $g - $d;
                    $gross += $g;
                    $ded += $d;
                    $net += $n;

                    PayrollItem::create([
                        'payroll_run_id' => $run->id,
                        'employee_id' => $emp->id,
                        'base_salary' => $base,
                        'allowances' => $allow,
                        'deductions' => $d,
                        'net_pay' => $n,
                    ]);
                }

                $run->update([
                    'total_gross' => $gross,
                    'total_deductions' => $ded,
                    'total_net' => $net,
                ]);
            }
        }
    }
}

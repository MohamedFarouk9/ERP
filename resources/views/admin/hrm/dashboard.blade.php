@extends('admin.layouts.app')
@section('title', __('HRM Analytics'))

@push('styles')
<style>
    .hr-card {
        border-radius: 12px;
        border: 1px solid rgba(148, 163, 184, 0.16);
    }
    .hr-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        color: #fff;
        flex-shrink: 0;
    }
    .hr-soft-emerald { background: rgba(14, 165, 114, 0.16); color: #10b981; }
    .hr-soft-orange { background: rgba(249, 115, 22, 0.16); color: #f97316; }
    .hr-soft-purple { background: rgba(168, 85, 247, 0.16); color: #a855f7; }
    .hr-soft-danger { background: rgba(239, 68, 68, 0.16); color: #ef4444; }
    .hr-soft-blue { background: rgba(59, 130, 246, 0.16); color: #3b82f6; }
    .hr-inner-tile {
        border-radius: 10px;
        border: 1px solid rgba(148, 163, 184, 0.14);
        background: rgba(148, 163, 184, 0.05);
        padding: 12px 14px;
    }
    .hr-payroll-cta {
        border-radius: 12px;
        background: linear-gradient(135deg, #0ea572 0%, #0d9488 100%);
        color: #fff;
        padding: 18px 20px;
    }
    .hr-payroll-hero {
        border-radius: 12px 12px 0 0;
        background: linear-gradient(135deg, #172554 0%, #1e3a8a 60%, #1d4ed8 100%);
        color: #fff;
        padding: 20px;
    }
    .hr-avatar-circle {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 13px;
        color: #fff;
        flex-shrink: 0;
        position: relative;
    }
    .hr-rank-badge {
        position: absolute;
        bottom: -2px;
        right: -2px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        font-size: 10px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        border: 2px solid #0f172a;
    }
    @media print {
        .d-print-none { display: none !important; }
    }
</style>
@endpush

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <!-- Top Greeting Header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div>
                <h4 class="mb-1 fw-bold">{{ __('Good morning') }}, {{ auth()->user()?->name ?? __('Admin') }}</h4>
                <p class="mb-0 small text-secondary">
                    {{ __('You have') }} <strong>{{ $stats['pending_leaves'] }}</strong> {{ __('pending leave requests and') }} <strong>{{ $stats['absent_today'] }}</strong> {{ __('absences today.') }}
                </p>
            </div>
            <div class="d-flex align-items-center gap-2 d-print-none">
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-download me-1"></i> {{ __('Export') }}
                </button>
                <a href="{{ route('admin.hrm.employees.index') }}" class="btn btn-sm btn-primary">
                    <i class="bx bx-plus-circle me-1"></i> {{ __('Add Employee') }}
                </a>
            </div>
        </div>

        <!-- Row 1: Workforce KPIs | Employee Distribution + Run Payroll | Attendance Summary -->
        <div class="row g-3 mb-3">
            <!-- Left Column: Total Workforce + 2x2 KPI Grid -->
            <div class="col-xl-4 d-flex flex-column gap-3">
                <div class="card hr-card mb-0">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <div>
                                <div class="fw-semibold text-secondary small mb-2">{{ __('Total Workforce') }}</div>
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <h2 class="mb-0 fw-bold">{{ number_format($stats['total_employees']) }}</h2>
                                    <span class="badge hr-soft-emerald">
                                        <i class="bx bx-trending-up"></i> {{ $stats['hired_this_month'] }} {{ __('new this month') }}
                                    </span>
                                </div>
                                <div class="small text-secondary">
                                    {{ __('Active employees across') }} {{ $stats['departments_count'] }} {{ __('Departments') }}
                                </div>
                            </div>
                            <span class="hr-icon-box" style="background: #4f46e5;">
                                <i class="bx bx-group"></i>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="row g-3 flex-fill">
                    <div class="col-6 d-flex">
                        <div class="card hr-card mb-0 w-100">
                            <div class="card-body d-flex flex-column justify-content-between">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="hr-icon-box" style="background: #0ea572;"><i class="bx bx-calendar-event"></i></span>
                                    <span class="badge hr-soft-emerald">{{ $stats['approved_leaves'] }}</span>
                                </div>
                                <div>
                                    <div class="small text-secondary mb-1">{{ __('On Leave Today') }}</div>
                                    <h4 class="mb-0 fw-bold">{{ number_format($stats['on_leave_today']) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 d-flex">
                        <div class="card hr-card mb-0 w-100">
                            <div class="card-body d-flex flex-column justify-content-between">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="hr-icon-box" style="background: #f59e0b;"><i class="bx bx-user-check"></i></span>
                                    <span class="badge hr-soft-emerald">{{ $stats['attendance_rate'] }}%</span>
                                </div>
                                <div>
                                    <div class="small text-secondary mb-1">{{ __('Attendance Rate') }}</div>
                                    <h4 class="mb-0 fw-bold">{{ number_format($stats['attendance_rate'], 1) }}%</h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 d-flex">
                        <div class="card hr-card mb-0 w-100">
                            <div class="card-body d-flex flex-column justify-content-between">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="hr-icon-box" style="background: #9333ea;"><i class="bx bx-time-five"></i></span>
                                    <span class="badge hr-soft-purple">{{ __('Pending') }}</span>
                                </div>
                                <div>
                                    <div class="small text-secondary mb-1">{{ __('Pending Leaves') }}</div>
                                    <h4 class="mb-0 fw-bold">{{ number_format($stats['pending_leaves']) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 d-flex">
                        <div class="card hr-card mb-0 w-100">
                            <div class="card-body d-flex flex-column justify-content-between">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="hr-icon-box" style="background: #ef4444;"><i class="bx bx-dollar-circle"></i></span>
                                    <span class="badge hr-soft-emerald">{{ $stats['mom_growth'] >= 0 ? '+' : '' }}{{ $stats['mom_growth'] }}%</span>
                                </div>
                                <div>
                                    <div class="small text-secondary mb-1">{{ __('Monthly Payroll') }}</div>
                                    <h4 class="mb-0 fw-bold">${{ number_format($stats['monthly_payroll_liability'] / 100, 0) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Middle Column: Employee Distribution Donut + Run Payroll CTA -->
            <div class="col-xl-4 d-flex flex-column gap-3">
                <div class="card hr-card mb-0 flex-fill">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-bold">{{ __('Employee Distribution') }}</h6>
                            <span class="badge hr-soft-emerald">{{ __('Live') }}</span>
                        </div>

                        <div class="row align-items-center my-2">
                            <div class="col-6">
                                <div id="hrmDeptDonut" style="min-height: 175px;"></div>
                            </div>
                            <div class="col-6">
                                @php
                                    $deptColors = ['#0ea572', '#f97316', '#10b981', '#d946ef', '#64748b', '#3b82f6'];
                                @endphp
                                <div class="d-flex flex-column gap-2 small">
                                    @forelse($deptBreakdown->take(5) as $idx => $dept)
                                        <div class="d-flex align-items-center justify-content-between gap-2">
                                            <span class="text-truncate text-secondary">
                                                <span style="width: 8px; height: 8px; border-radius: 50%; background: {{ $deptColors[$idx % count($deptColors)] }}; display: inline-block; margin-inline-end: 6px;"></span>
                                                {{ $dept->dept_name }}
                                            </span>
                                            <span class="fw-semibold">{{ $dept->total }}</span>
                                        </div>
                                    @empty
                                        <span class="text-secondary">{{ __('No departments yet') }}</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <div class="row g-2 text-center mt-2">
                            <div class="col-4">
                                <div class="hr-inner-tile py-2">
                                    <div class="fs-5 fw-bold">{{ $stats['active_employees'] }}</div>
                                    <div class="small text-secondary">{{ __('Active') }}</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="hr-inner-tile py-2">
                                    <div class="fs-5 fw-bold">{{ $stats['on_leave_employees'] }}</div>
                                    <div class="small text-secondary">{{ __('On Leave') }}</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="hr-inner-tile py-2">
                                    <div class="fs-5 fw-bold">{{ $stats['terminated_employees'] }}</div>
                                    <div class="small text-secondary">{{ __('Inactive') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Emerald Run Payroll Banner -->
                <div class="hr-payroll-cta d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <h6 class="mb-0 fw-bold text-white">{{ __('Run Payroll') }}</h6>
                        <small style="opacity: 0.9;">{{ __('Process Monthly Pay') }}</small>
                    </div>
                    <a href="{{ route('admin.hrm.payroll.index') }}" class="btn btn-sm btn-dark px-3">
                        <i class="bx bx-dollar-circle me-1"></i> {{ __('Run Payroll') }}
                    </a>
                </div>
            </div>

            <!-- Right Column: Attendance Summary + Weekly Trend -->
            <div class="col-xl-4 d-flex">
                <div class="card hr-card mb-0 w-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Attendance Summary') }}</h6>
                            <a href="{{ route('admin.hrm.attendance.index') }}" class="btn btn-sm btn-outline-secondary">
                                {{ __('View Logs') }} <i class="bx bx-chevron-right"></i>
                            </a>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="hr-inner-tile">
                                    <div class="small text-secondary">{{ __('Present') }}</div>
                                    <h4 class="my-1 fw-bold">{{ $stats['present_today'] }}</h4>
                                    <div class="small text-secondary">{{ $stats['attendance_rate'] }}% {{ __('of workforce') }}</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="hr-inner-tile">
                                    <div class="small text-secondary">{{ __('Late') }}</div>
                                    <h4 class="my-1 fw-bold">{{ $stats['late_today'] }}</h4>
                                    <div class="small text-secondary">{{ __('Late arrivals') }}</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="hr-inner-tile">
                                    <div class="small text-secondary">{{ __('Absent') }}</div>
                                    <h4 class="my-1 fw-bold">{{ $stats['absent_today'] }}</h4>
                                    <div class="small text-secondary">{{ __('Unplanned absence') }}</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="hr-inner-tile">
                                    <div class="small text-secondary">{{ __('Remote') }}</div>
                                    <h4 class="my-1 fw-bold">{{ $stats['remote_today'] }}</h4>
                                    <div class="small text-secondary">{{ __('WFH approved') }}</div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="small fw-semibold mb-1">{{ __('Weekly Attendance Trend') }}</div>
                            <div id="hrmWeeklyAttendanceBar" style="min-height: 115px;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: Monthly Payroll Gradient + 6-Month Trend | Staff & Leave Pipeline -->
        <div class="row g-3 mb-3">
            <div class="col-xl-6 d-flex">
                <div class="card hr-card mb-0 w-100 overflow-hidden">
                    <div class="hr-payroll-hero">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                            <div>
                                <div class="small" style="opacity: 0.85;">{{ __('Monthly Payroll') }}</div>
                                <h2 class="mb-1 fw-bold text-white">${{ number_format($stats['monthly_payroll_liability'] / 100, 0) }}</h2>
                                <div class="small" style="opacity: 0.8;">
                                    {{ now()->format('F Y') }} · {{ $stats['active_employees'] }} {{ __('Employees') }}
                                </div>
                            </div>
                            <a href="{{ route('admin.hrm.payroll.index') }}" class="btn btn-sm btn-dark">
                                <i class="bx bx-download me-1"></i> {{ __('Payroll Runs') }}
                            </a>
                        </div>
                        <div class="row g-2 pt-2 border-top" style="border-color: rgba(255,255,255,0.18) !important;">
                            <div class="col-4">
                                <div class="small" style="opacity: 0.75;">{{ __('Avg Salary') }}</div>
                                <div class="fs-6 fw-bold">${{ number_format($stats['avg_salary'] / 100, 0) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="small" style="opacity: 0.75;">{{ __('Last Month') }}</div>
                                <div class="fs-6 fw-bold">${{ number_format($stats['last_month_payroll'] / 100, 0) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="small" style="opacity: 0.75;">{{ __('MOM Growth') }}</div>
                                <div class="fs-6 fw-bold">{{ $stats['mom_growth'] >= 0 ? '+' : '' }}{{ $stats['mom_growth'] }}%</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <h6 class="mb-2 fw-bold">{{ __('6-Month Payroll Trend') }}</h6>
                        <div id="hrmSixMonthPayroll" style="min-height: 120px;"></div>
                    </div>
                </div>
            </div>

            <!-- Staff & Leave Pipeline -->
            <div class="col-xl-6 d-flex">
                <div class="card hr-card mb-0 w-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h6 class="mb-0 fw-bold">{{ __('Workforce & Leave Pipeline') }}</h6>
                                <a href="{{ route('admin.hrm.leaves.index') }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="bx bx-plus me-1"></i> {{ __('Leave Requests') }}
                                </a>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-4">
                                    <div class="hr-inner-tile" style="border-bottom: 3px solid #0ea572;">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bx bx-user-check fs-5 text-success"></i>
                                            <h4 class="mb-0 fw-bold">{{ $stats['active_employees'] }}</h4>
                                        </div>
                                        <div class="small text-secondary mt-1">{{ __('Active Staff') }}</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="hr-inner-tile" style="border-bottom: 3px solid #a855f7;">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bx bx-time-five fs-5" style="color: #a855f7;"></i>
                                            <h4 class="mb-0 fw-bold">{{ $stats['pending_leaves'] }}</h4>
                                        </div>
                                        <div class="small text-secondary mt-1">{{ __('Pending Leaves') }}</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="hr-inner-tile" style="border-bottom: 3px solid #3b82f6;">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bx bx-check-circle fs-5 text-info"></i>
                                            <h4 class="mb-0 fw-bold">{{ $stats['approved_leaves'] }}</h4>
                                        </div>
                                        <div class="small text-secondary mt-1">{{ __('Approved Leaves') }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="small fw-semibold text-secondary mb-2">{{ __('Recent Employees') }}</div>
                            <div class="row g-2">
                                @php
                                    $avatarBgs = ['#0ea572', '#4f46e5', '#f97316', '#ec4899'];
                                @endphp
                                @forelse($recentEmployees as $idx => $emp)
                                    @php
                                        $initials = strtoupper(substr($emp->first_name, 0, 1) . substr($emp->last_name, 0, 1));
                                        $photoIdx = (crc32($emp->email ?? $emp->fullName()) % 65) + 1;
                                    @endphp
                                    <div class="col-md-6">
                                        <div class="hr-inner-tile d-flex align-items-center justify-content-between gap-2">
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                <span class="hr-avatar-circle" style="background: {{ $avatarBgs[$idx % count($avatarBgs)] }}; overflow: hidden;">
                                                    <img src="https://i.pravatar.cc/120?img={{ $photoIdx }}" alt="{{ $emp->fullName() }}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.remove();">
                                                </span>
                                                <div class="text-truncate">
                                                    <div class="fw-semibold small text-truncate">{{ $emp->fullName() }}</div>
                                                    <div class="text-secondary" style="font-size: 11px;">{{ $emp->job_title ?? __('Staff') }}</div>
                                                </div>
                                            </div>
                                            @if($emp->status === 'active')
                                                <span class="badge hr-soft-emerald">{{ __('Active') }}</span>
                                            @elseif($emp->status === 'on_leave')
                                                <span class="badge hr-soft-orange">{{ __('On Leave') }}</span>
                                            @else
                                                <span class="badge hr-soft-danger">{{ __('Inactive') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-center text-secondary py-3">{{ __('No employees recorded yet.') }}</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 3: Performance & Retention Tracking | Recent Payroll Runs Table -->
        <div class="row g-3">
            <div class="col-xl-5 d-flex">
                <div class="card hr-card mb-0 w-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h6 class="mb-0 fw-bold">{{ __('Performance Tracking') }}</h6>
                                <a href="{{ route('admin.hrm.employees.index') }}" class="btn btn-sm btn-outline-secondary">
                                    {{ __('Full Report') }} <i class="bx bx-chevron-right"></i>
                                </a>
                            </div>

                            @php
                                $rankColors = ['#f97316', '#0ea572', '#3b82f6'];
                            @endphp
                            <div class="d-flex flex-column gap-2 mb-4">
                                @forelse($topEmployees as $idx => $emp)
                                    @php
                                        $initials = strtoupper(substr($emp->first_name, 0, 1) . substr($emp->last_name, 0, 1));
                                        $score = min(100, max(75, 80 + ((int) $emp->present_days * 2)));
                                        $photoIdx = (crc32($emp->email ?? $emp->fullName()) % 65) + 1;
                                    @endphp
                                    <div class="hr-inner-tile d-flex align-items-center justify-content-between gap-2">
                                        <div class="d-flex align-items-center gap-3 min-w-0">
                                            <div class="hr-avatar-circle" style="background: {{ $rankColors[$idx % count($rankColors)] }};">
                                                <img src="https://i.pravatar.cc/120?img={{ $photoIdx }}" alt="{{ $emp->fullName() }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;" onerror="this.remove();">
                                                <span class="hr-rank-badge" style="background: {{ $rankColors[$idx % count($rankColors)] }};">{{ $idx + 1 }}</span>
                                            </div>
                                            <div class="text-truncate">
                                                <div class="fw-semibold text-truncate">{{ $emp->fullName() }}</div>
                                                <div class="small text-secondary text-truncate">{{ $emp->job_title ?? __('Employee') }}</div>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="fw-bold">{{ $score }}</div>
                                            <div class="small text-success"><i class="bx bx-trending-up"></i> {{ $emp->present_days }}d</div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center text-secondary py-3">{{ __('No employee records yet.') }}</div>
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-secondary">{{ __('Attendance Target') }}</span>
                                    <span class="fw-semibold">{{ number_format($stats['attendance_rate'], 0) }}%</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar" style="width: {{ min(100, $stats['attendance_rate']) }}%; background: #0ea572;"></div>
                                </div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-secondary">{{ __('Employee Retention') }}</span>
                                    <span class="fw-semibold">{{ number_format($stats['retention_rate'], 0) }}%</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar" style="width: {{ min(100, $stats['retention_rate']) }}%; background: #f97316;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-7 d-flex">
                <div class="card hr-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Recent Payroll Runs') }}</h6>
                            <a href="{{ route('admin.hrm.payroll.index') }}" class="btn btn-sm btn-outline-secondary">
                                {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Payroll #') }}</th>
                                        <th>{{ __('Period') }}</th>
                                        <th>{{ __('Pay Date') }}</th>
                                        <th class="text-end">{{ __('Net Total') }}</th>
                                        <th class="text-center">{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentPayrolls as $run)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="hr-icon-box" style="width: 32px; height: 32px; font-size: 16px; background: rgba(14,165,114,0.16); color: #10b981;">
                                                        <i class="bx bx-wallet"></i>
                                                    </span>
                                                    <span class="fw-semibold">{{ $run->payroll_number }}</span>
                                                </div>
                                            </td>
                                            <td class="text-secondary">{{ $run->period_month }}</td>
                                            <td class="text-secondary">{{ optional($run->pay_date)->format('M d, Y') ?? '-' }}</td>
                                            <td class="text-end fw-bold">${{ number_format(($run->total_net ?? 0) / 100, 2) }}</td>
                                            <td class="text-center">
                                                @if($run->status === 'paid')
                                                    <span class="badge hr-soft-emerald px-3 py-1"><i class="bx bx-check-circle me-1"></i>{{ __('Paid') }}</span>
                                                @else
                                                    <span class="badge hr-soft-orange px-3 py-1">{{ ucfirst($run->status) }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-secondary py-4">{{ __('No payroll runs yet.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof ApexCharts === 'undefined') return;

    const isDark = document.documentElement.classList.contains('dark-theme');
    const labelColor = isDark ? '#94a3b8' : '#64748b';
    const gridColor = isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.08)';
    const deptLabels = @json($chartData['dept_labels']);
    const deptCounts = @json($chartData['dept_counts']);
    const weekDays = @json($chartData['week_days']);
    const weeklyAttendance = @json($chartData['weekly_attendance']);
    const payrollMonths = @json($chartData['payroll_months']);
    const payrollNet = @json($chartData['payroll_net']);

    // 1. Employee Distribution Donut
    new ApexCharts(document.querySelector('#hrmDeptDonut'), {
        series: deptCounts.length ? deptCounts : [1],
        labels: deptLabels.length ? deptLabels : [@json(__('Unassigned'))],
        chart: { type: 'donut', height: 175 },
        colors: ['#0ea572', '#f97316', '#10b981', '#d946ef', '#64748b', '#3b82f6'],
        legend: { show: false },
        dataLabels: { enabled: false },
        stroke: { width: 0 },
        plotOptions: {
            pie: {
                donut: {
                    size: '72%',
                    labels: {
                        show: true,
                        name: { show: true, fontSize: '11px', color: labelColor },
                        value: { show: true, fontSize: '18px', fontWeight: 700, color: isDark ? '#f8fafc' : '#0f172a' },
                        total: {
                            show: true,
                            label: @json(__('Employees')),
                            color: labelColor,
                            formatter: () => '{{ $stats['total_employees'] }}'
                        }
                    }
                }
            }
        },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    }).render();

    // 2. Weekly Attendance Trend (highlight Thu/4th bar in orange)
    const maxWeek = Math.max(...weeklyAttendance, 1);
    const barColors = weeklyAttendance.map((_, idx) => idx === 3 ? '#f97316' : '#0ea572');
    new ApexCharts(document.querySelector('#hrmWeeklyAttendanceBar'), {
        series: [{ name: @json(__('Present')), data: weeklyAttendance.every(v => v === 0) ? [0,0,0,0,0,0,0] : weeklyAttendance }],
        chart: { type: 'bar', height: 115, toolbar: { show: false }, sparkline: { enabled: false } },
        colors: barColors,
        plotOptions: { bar: { distributed: true, borderRadius: 4, columnWidth: '52%' } },
        dataLabels: { enabled: false },
        legend: { show: false },
        grid: { show: false },
        xaxis: {
            categories: weekDays,
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: { style: { colors: labelColor, fontSize: '11px' } }
        },
        yaxis: { show: false, max: maxWeek },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    }).render();

    // 3. 6-Month Payroll Trend
    new ApexCharts(document.querySelector('#hrmSixMonthPayroll'), {
        series: [{ name: @json(__('Net Payroll')), data: payrollNet }],
        chart: { type: 'area', height: 120, toolbar: { show: false } },
        colors: ['#0ea572'],
        stroke: { curve: 'smooth', width: 2.5 },
        fill: {
            type: 'gradient',
            gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.02, stops: [0, 100] }
        },
        dataLabels: { enabled: false },
        grid: { borderColor: gridColor, yaxis: { lines: { show: false } } },
        xaxis: {
            categories: payrollMonths,
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: { style: { colors: labelColor, fontSize: '11px' } }
        },
        yaxis: { show: false },
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            y: { formatter: (val) => '$' + Number(val).toLocaleString() }
        }
    }).render();
});
</script>
@endpush

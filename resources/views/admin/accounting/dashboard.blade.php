@extends('admin.layouts.app')
@section('title', __('Finance Dashboard'))

@push('styles')
<style>
    .fin-card {
        border-radius: 12px;
        border: 1px solid rgba(148, 163, 184, 0.16);
        overflow: hidden;
    }
    .fin-soft-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }
    .fin-inv-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 0;
        border-bottom: 1px solid rgba(148, 163, 184, 0.12);
    }
    .fin-inv-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .fin-inv-row:first-child { padding-top: 2px; }
    .fin-soft-emerald { background: rgba(14, 165, 114, 0.16); color: #10b981; }
    .fin-soft-orange { background: rgba(249, 115, 22, 0.16); color: #f97316; }
    .fin-soft-danger { background: rgba(239, 68, 68, 0.16); color: #ef4444; }
    .fin-soft-blue { background: rgba(59, 130, 246, 0.16); color: #3b82f6; }
    .fin-soft-purple { background: rgba(168, 85, 247, 0.16); color: #a855f7; }
    .fin-soft-pink { background: rgba(236, 72, 153, 0.16); color: #ec4899; }
    .fin-year-pill {
        font-size: 12px;
        padding: 4px 10px;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.22);
    }
    @media print {
        .d-print-none { display: none !important; }
    }
</style>
@endpush

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <!-- Header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h4 class="mb-0 fw-bold">{{ __('Finance Dashboard') }}</h4>
            <div class="d-flex align-items-center gap-2 flex-wrap d-print-none">
                <form method="GET" action="{{ route('admin.accounting.dashboard') }}" class="d-inline-flex">
                    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()" style="width: 100px;">
                        @for($y = now()->year + 1; $y >= now()->year - 3; $y--)
                            <option value="{{ $y }}" {{ $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </form>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-download me-1"></i> {{ __('Export') }}
                </button>
                @if(Route::has('admin.finance.reports.profit-loss'))
                    <a href="{{ route('admin.finance.reports.profit-loss') }}" class="btn btn-sm btn-primary">
                        <i class="bx bx-pie-chart-alt-2 me-1"></i> {{ __('Profit & Loss') }}
                    </a>
                @endif
            </div>
        </div>

        <!-- Row 1: Revenue vs Expense | Recent Invoices -->
        <div class="row g-3 mb-3">
            <div class="col-xl-8 d-flex">
                <div class="card fin-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-bold">{{ __('Revenue vs Expense') }}</h6>
                            <span class="fin-year-pill">{{ $year }}</span>
                        </div>
                        <div id="finRevExpBar" style="min-height: 295px;"></div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 d-flex">
                <div class="card fin-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Recent Invoices') }}</h6>
                            <a href="{{ route('admin.invoices.index') }}" class="btn btn-sm btn-outline-secondary">
                                {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                            </a>
                        </div>

                        @php
                            $invIcons = [
                                ['fin-soft-orange', 'bx-desktop'],
                                ['fin-soft-blue', 'bx-headphone'],
                                ['fin-soft-pink', 'bx-shopping-bag'],
                                ['fin-soft-purple', 'bx-package'],
                                ['fin-soft-emerald', 'bx-store'],
                            ];
                        @endphp
                        @forelse($recentInvoices as $idx => $inv)
                            @php
                                $ic = $invIcons[$idx % count($invIcons)];
                                $stBadge = match ($inv->status) {
                                    'paid' => ['fin-soft-emerald', __('Paid')],
                                    'cancelled' => ['fin-soft-danger', __('Cancelled')],
                                    'issued' => ['fin-soft-blue', __('Issued')],
                                    'overdue' => ['fin-soft-orange', __('Overdue')],
                                    default => ['fin-soft-orange', __('Draft')],
                                };
                            @endphp
                            <div class="fin-inv-row">
                                <div class="d-flex align-items-center gap-2 min-w-0" style="flex: 1 1 48%;">
                                    <span class="fin-soft-icon {{ $ic[0] }}"><i class="bx {{ $ic[1] }}"></i></span>
                                    <div class="text-truncate">
                                        <div class="small text-secondary">#{{ $inv->invoice_number }}</div>
                                        <div class="fw-semibold small text-truncate">{{ $inv->customer?->name ?? '-' }}</div>
                                    </div>
                                </div>
                                <div class="text-end" style="flex: 0 0 auto;">
                                    <div class="small text-secondary">{{ __('Amount') }}</div>
                                    <div class="fw-bold small">${{ number_format(((int) $inv->total_amount) / 100, 0) }}</div>
                                </div>
                                <div class="text-end" style="flex: 0 0 74px;">
                                    <div class="small text-secondary">{{ __('Status') }}</div>
                                    <span class="badge {{ $stBadge[0] }}">{{ $stBadge[1] }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-secondary py-4">{{ __('No invoices found.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: 5 Compact KPI Cards -->
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-5 g-3 mb-3">
            <div class="col">
                <div class="card fin-card mb-0 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <div class="small text-secondary mb-1">{{ __('Total Revenue') }}</div>
                                <h4 class="mb-0 fw-bold">${{ number_format($stats['total_revenue'] / 100, 0) }}</h4>
                            </div>
                            <span class="fin-soft-icon fin-soft-orange"><i class="bx bx-wallet"></i></span>
                        </div>
                        <div class="small text-success"><i class="bx bx-up-arrow-alt"></i> {{ __('B2B + POS') }}</div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card fin-card mb-0 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <div class="small text-secondary mb-1">{{ __('Total Expenses') }}</div>
                                <h4 class="mb-0 fw-bold">${{ number_format($stats['total_expenses'] / 100, 0) }}</h4>
                            </div>
                            <span class="fin-soft-icon fin-soft-blue"><i class="bx bx-credit-card"></i></span>
                        </div>
                        <div class="small text-danger"><i class="bx bx-down-arrow-alt"></i> {{ __('Ops + Payroll') }}</div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card fin-card mb-0 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <div class="small text-secondary mb-1">{{ __('Pending Invoices') }}</div>
                                <h4 class="mb-0 fw-bold">{{ number_format($stats['pending_invoices']) }}</h4>
                            </div>
                            <span class="fin-soft-icon fin-soft-pink"><i class="bx bx-file"></i></span>
                        </div>
                        <div class="small text-secondary">{{ __('Awaiting payment') }}</div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card fin-card mb-0 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <div class="small text-secondary mb-1">{{ __('Budget Utilization') }}</div>
                                <h4 class="mb-0 fw-bold">{{ $stats['budget_utilization'] }}%</h4>
                            </div>
                            <span class="fin-soft-icon fin-soft-purple"><i class="bx bx-bar-chart-alt-2"></i></span>
                        </div>
                        <div class="small text-info">{{ __('Of allocated budgets') }}</div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card fin-card mb-0 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <div class="small text-secondary mb-1">{{ __('Net Profit / Loss') }}</div>
                                <h4 class="mb-0 fw-bold {{ $stats['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    ${{ number_format($stats['net_profit'] / 100, 0) }}
                                </h4>
                            </div>
                            <span class="fin-soft-icon fin-soft-emerald"><i class="bx bx-trending-up"></i></span>
                        </div>
                        <div class="small text-success">{{ __('Net position') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 3: Revenue Donut | Profit Margin vs Sales | Expenses Donut -->
        <div class="row g-3 mb-3">
            <div class="col-xl-3 d-flex">
                <div class="card fin-card mb-0 w-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-bold">{{ __('Revenue') }}</h6>
                            <span class="fin-year-pill">{{ $year }}</span>
                        </div>
                        <div id="finRevenueDonut" style="min-height: 225px;"></div>
                        <div class="d-flex justify-content-center gap-3 small pt-2 flex-wrap">
                            <span><span style="width: 8px; height: 8px; border-radius: 50%; background: #0ea572; display: inline-block; margin-inline-end: 4px;"></span>{{ __('Sales') }}</span>
                            <span><span style="width: 8px; height: 8px; border-radius: 50%; background: #ea580c; display: inline-block; margin-inline-end: 4px;"></span>{{ __('POS') }}</span>
                            <span><span style="width: 8px; height: 8px; border-radius: 50%; background: #9333ea; display: inline-block; margin-inline-end: 4px;"></span>{{ __('Collected') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-6 d-flex">
                <div class="card fin-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-bold">{{ __('Profit Margin vs Sales') }}</h6>
                            <span class="fin-year-pill">{{ $year }}</span>
                        </div>
                        <div id="finMarginSalesLine" style="min-height: 265px;"></div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 d-flex">
                <div class="card fin-card mb-0 w-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-bold">{{ __('Expenses') }}</h6>
                            <span class="fin-year-pill">{{ $year }}</span>
                        </div>
                        <div id="finExpensesDonut" style="min-height: 195px;"></div>
                        <div class="d-flex flex-column gap-1 small pt-2">
                            @forelse($expenseBreakdown as $eb)
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="text-secondary text-truncate">
                                        <span style="width: 8px; height: 8px; border-radius: 50%; background: {{ $eb['color'] }}; display: inline-block; margin-inline-end: 5px;"></span>
                                        {{ __($eb['name']) }}
                                    </span>
                                    <span class="fw-bold">{{ $eb['percent'] }}%</span>
                                </div>
                            @empty
                                <div class="text-center text-secondary">{{ __('No expenses yet.') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 4: Recent Payments Table -->
        <div class="row g-3">
            <div class="col-12">
                <div class="card fin-card mb-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Recent Payments') }}</h6>
                            @if(Route::has('admin.payments.index'))
                                <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-outline-secondary">
                                    {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                                </a>
                            @endif
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Payment ID') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Payee') }}</th>
                                        <th>{{ __('Description') }}</th>
                                        <th>{{ __('Invoice ID') }}</th>
                                        <th class="text-end">{{ __('Amount') }}</th>
                                        <th>{{ __('Payment Method') }}</th>
                                        <th class="text-center">{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentPayments as $pay)
                                        @php
                                            $pBadge = match ($pay->status) {
                                                'completed' => ['fin-soft-emerald', __('Completed')],
                                                'failed', 'refunded' => ['fin-soft-danger', __(ucfirst($pay->status))],
                                                default => ['fin-soft-orange', __('Pending')],
                                            };
                                        @endphp
                                        <tr>
                                            <td class="fw-semibold text-primary">#{{ $pay->payment_number }}</td>
                                            <td class="text-secondary small">{{ optional($pay->payment_date)->format('d M Y') }}</td>
                                            <td class="fw-semibold">{{ $pay->customer?->name ?? '-' }}</td>
                                            <td class="text-secondary small">{{ $pay->reference ?? $pay->notes ?? __('Invoice Payment') }}</td>
                                            <td class="text-secondary small">{{ $pay->invoice?->invoice_number ?? '-' }}</td>
                                            <td class="text-end fw-bold">${{ number_format(((int) $pay->amount) / 100, 2) }}</td>
                                            <td>{{ $pay->paymentMethod?->name ?? '-' }}</td>
                                            <td class="text-center"><span class="badge {{ $pBadge[0] }} px-3 py-1">{{ $pBadge[1] }}</span></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-secondary py-4">{{ __('No payments recorded yet.') }}</td>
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
    const months = @json($chartData['months']);
    const monthlyRevenue = @json($chartData['monthly_revenue']);
    const monthlyExpense = @json($chartData['monthly_expense']);
    const monthlyMargin = @json($chartData['monthly_margin']);
    const revenueMix = @json($chartData['revenue_mix']);
    const expLabels = @json($chartData['expense_labels']);
    const expValues = @json($chartData['expense_values']);
    const expColors = @json($chartData['expense_colors']);

    // 1. Revenue vs Expense Grouped Emerald & Orange Bars
    new ApexCharts(document.querySelector('#finRevExpBar'), {
        series: [
            { name: @json(__('Revenue')), data: monthlyRevenue },
            { name: @json(__('Expenses')), data: monthlyExpense }
        ],
        chart: { type: 'bar', height: 295, toolbar: { show: false } },
        colors: ['#0ea572', '#ea580c'],
        plotOptions: { bar: { borderRadius: 4, columnWidth: '48%' } },
        dataLabels: { enabled: false },
        grid: { borderColor: gridColor, strokeDashArray: 4 },
        xaxis: { categories: months, labels: { style: { colors: labelColor } } },
        yaxis: {
            labels: {
                style: { colors: labelColor },
                formatter: (v) => '$' + Number(v).toLocaleString()
            }
        },
        legend: { position: 'bottom', labels: { colors: labelColor }, markers: { radius: 12 } },
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            y: { formatter: (v) => '$' + Number(v).toLocaleString() }
        }
    }).render();

    // 2. Revenue Donut
    const hasRev = revenueMix.some(v => v > 0);
    new ApexCharts(document.querySelector('#finRevenueDonut'), {
        series: hasRev ? revenueMix : [1],
        labels: hasRev ? [@json(__('Sales')), @json(__('POS')), @json(__('Collected'))] : [@json(__('No Data'))],
        chart: { type: 'donut', height: 225 },
        colors: hasRev ? ['#0ea572', '#ea580c', '#9333ea'] : ['#64748b'],
        legend: { show: false },
        dataLabels: { enabled: false },
        stroke: { width: 0 },
        plotOptions: {
            pie: {
                donut: {
                    size: '72%',
                    labels: {
                        show: true,
                        name: { show: false },
                        value: { show: true, fontSize: '22px', fontWeight: 700, color: isDark ? '#f8fafc' : '#0f172a' },
                        total: {
                            show: true,
                            formatter: () => '{{ $stats['primary_rev_pct'] }}%'
                        }
                    }
                }
            }
        },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    }).render();

    // 3. Profit Margin vs Sales Dual Smooth Line
    new ApexCharts(document.querySelector('#finMarginSalesLine'), {
        series: [
            { name: @json(__('Profit Margin')), data: monthlyMargin },
            { name: @json(__('Sales')), data: monthlyRevenue }
        ],
        chart: { type: 'line', height: 265, toolbar: { show: false } },
        colors: ['#f97316', '#0ea572'],
        stroke: { curve: 'smooth', width: 2.5 },
        dataLabels: { enabled: false },
        grid: { borderColor: gridColor, strokeDashArray: 4 },
        xaxis: { categories: months, labels: { style: { colors: labelColor } } },
        yaxis: {
            labels: {
                style: { colors: labelColor },
                formatter: (v) => '$' + Number(v).toLocaleString()
            }
        },
        legend: { position: 'bottom', labels: { colors: labelColor }, markers: { radius: 12 } },
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            y: { formatter: (v) => '$' + Number(v).toLocaleString() }
        }
    }).render();

    // 4. Expenses Donut
    const hasExp = expValues.some(v => v > 0);
    new ApexCharts(document.querySelector('#finExpensesDonut'), {
        series: hasExp ? expValues : [1],
        labels: hasExp ? expLabels : [@json(__('No Data'))],
        chart: { type: 'donut', height: 195 },
        colors: hasExp ? expColors : ['#64748b'],
        legend: { show: false },
        dataLabels: { enabled: false },
        stroke: { width: 2, colors: [isDark ? '#1e293b' : '#ffffff'] },
        plotOptions: {
            pie: {
                donut: {
                    size: '74%',
                    labels: {
                        show: true,
                        name: { show: true, fontSize: '11px', color: labelColor },
                        value: { show: true, fontSize: '18px', fontWeight: 700, color: isDark ? '#f8fafc' : '#0f172a' },
                        total: {
                            show: true,
                            label: @json(__($topExpense['name'])),
                            color: labelColor,
                            formatter: () => '{{ $topExpense['percent'] }}%'
                        }
                    }
                }
            }
        },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    }).render();
});
</script>
@endpush

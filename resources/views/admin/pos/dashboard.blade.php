@extends('admin.layouts.app')

@section('title', __('POS Dashboard'))

@push('styles')
<style>
    .pos-card {
        border-radius: 12px;
        border: 1px solid rgba(148, 163, 184, 0.16);
        overflow: hidden;
    }
    .pos-prod-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 11px 0;
        border-bottom: 1px solid rgba(148, 163, 184, 0.12);
    }
    .pos-prod-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .pos-prod-row:first-child { padding-top: 2px; }
    .pos-tile-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(148, 163, 184, 0.12);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }
    .pos-kpi-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        color: #fff;
        flex-shrink: 0;
    }
    .pos-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 700;
        color: #fff;
        flex-shrink: 0;
    }
    .pos-soft-emerald { background: rgba(14, 165, 114, 0.16); color: #10b981; }
    .pos-soft-danger { background: rgba(239, 68, 68, 0.16); color: #ef4444; }
    .pos-year-pill {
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
            <h4 class="mb-0 fw-bold">{{ __('POS Dashboard') }}</h4>
            <div class="d-flex align-items-center gap-2 flex-wrap d-print-none">
                <form method="GET" action="{{ route('admin.pos.dashboard') }}" class="d-inline-flex">
                    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()" style="width: 100px;">
                        @for($y = now()->year + 1; $y >= now()->year - 3; $y--)
                            <option value="{{ $y }}" {{ $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </form>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-download me-1"></i> {{ __('Export') }}
                </button>
                @can('pos.terminal.view')
                <a href="{{ route('admin.pos.terminal') }}" class="btn btn-sm btn-primary">
                    <i class="bx bx-desktop me-1"></i> {{ __('Open POS Terminal') }}
                </a>
                @endcan
            </div>
        </div>

        <!-- Row 1: Top Products | Product Sales -->
        <div class="row g-3 mb-3">
            <div class="col-xl-5 d-flex">
                <div class="card pos-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Top Products') }}</h6>
                            @if(Route::has('admin.products.index'))
                                <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary">
                                    {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                                </a>
                            @endif
                        </div>

                        @php
                            $prodIcons = ['bx-mobile-alt', 'bx-laptop', 'bx-headphone', 'bx-shopping-bag', 'bx-cube'];
                        @endphp
                        @forelse($topItems as $idx => $item)
                            <div class="pos-prod-row">
                                <div class="d-flex align-items-center gap-3 min-w-0" style="flex: 1 1 50%;">
                                    <span class="pos-tile-icon"><i class="bx {{ $prodIcons[$idx % count($prodIcons)] }}"></i></span>
                                    <div class="text-truncate">
                                        <div class="small text-secondary">#{{ $item->sku }}</div>
                                        <div class="fw-semibold text-truncate">{{ $item->product_name }}</div>
                                    </div>
                                </div>
                                <div class="text-center" style="flex: 0 0 85px;">
                                    <div class="small text-secondary">{{ __('No of Sales') }}</div>
                                    <div class="fw-bold">{{ number_format((int) $item->qty) }}</div>
                                </div>
                                <div class="text-end" style="flex: 0 0 95px;">
                                    <div class="small text-secondary">{{ __('Amount') }}</div>
                                    <div class="fw-bold">${{ number_format(((int) $item->total) / 100, 0) }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-secondary py-5">{{ __('No POS sales recorded yet.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-xl-7 d-flex">
                <div class="card pos-card mb-0 w-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="mb-0 fw-bold">{{ __('Product Sales') }}</h6>
                                <span class="pos-year-pill">{{ $year }}</span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <div class="small text-secondary">{{ __('Total Sales') }}</div>
                                    <div class="d-flex align-items-center gap-2">
                                        <h3 class="mb-0 fw-bold">${{ number_format($stats['total_revenue'] / 100, 0) }}</h3>
                                        <span class="badge pos-soft-emerald rounded-circle p-1"><i class="bx bx-trending-up"></i></span>
                                    </div>
                                </div>
                                <span class="pos-year-pill text-secondary">
                                    {{ __('Updated') }}: {{ now()->format('d M Y') }}
                                </span>
                            </div>
                        </div>
                        <div id="posProductSalesBar" style="min-height: 225px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: 4 Sparkline KPI Cards -->
        <div class="row g-3 mb-3">
            <div class="col-xl-3 col-md-6">
                <div class="card pos-card mb-0">
                    <div class="card-body pb-0">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="pos-kpi-circle" style="background: #0ea572;"><i class="bx bx-store-alt"></i></span>
                            <div>
                                <div class="small text-secondary">{{ __('Total Sales') }}</div>
                                <h4 class="mb-0 fw-bold">${{ number_format($stats['last_30_revenue'] / 100, 0) }}</h4>
                            </div>
                        </div>
                        <div class="small mb-2">
                            <span class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> {{ $stats['open_shifts'] }}</span>
                            <span class="text-secondary">{{ __('Last 30 days') }}</span>
                        </div>
                    </div>
                    <div id="posSparkSales" style="min-height: 58px;"></div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card pos-card mb-0">
                    <div class="card-body pb-0">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="pos-kpi-circle" style="background: #9333ea;"><i class="bx bx-refresh"></i></span>
                            <div>
                                <div class="small text-secondary">{{ __('Repeat Customers') }}</div>
                                <h4 class="mb-0 fw-bold">{{ $stats['repeat_rate'] }}%</h4>
                            </div>
                        </div>
                        <div class="small mb-2">
                            <span class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> {{ __('Returning') }}</span>
                            <span class="text-secondary">{{ __('Last 30 days') }}</span>
                        </div>
                    </div>
                    <div id="posSparkRepeat" style="min-height: 58px;"></div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card pos-card mb-0">
                    <div class="card-body pb-0">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="pos-kpi-circle" style="background: #0ea5e9;"><i class="bx bx-list-ul"></i></span>
                            <div>
                                <div class="small text-secondary">{{ __('Total Transactions') }}</div>
                                <h4 class="mb-0 fw-bold">{{ number_format($stats['total_tickets']) }}</h4>
                            </div>
                        </div>
                        <div class="small mb-2">
                            <span class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> {{ $stats['last_30_tickets'] }}</span>
                            <span class="text-secondary">{{ __('Last 30 days') }}</span>
                        </div>
                    </div>
                    <div id="posSparkTx" style="min-height: 58px;"></div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card pos-card mb-0">
                    <div class="card-body pb-0">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="pos-kpi-circle" style="background: #d946ef;"><i class="bx bx-dollar-circle"></i></span>
                            <div>
                                <div class="small text-secondary">{{ __('Gross Profit') }}</div>
                                <h4 class="mb-0 fw-bold">${{ number_format($stats['gross_profit'] / 100, 0) }}</h4>
                            </div>
                        </div>
                        <div class="small mb-2">
                            <span class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> {{ __('Margin') }}</span>
                            <span class="text-secondary">{{ __('Last 30 days') }}</span>
                        </div>
                    </div>
                    <div id="posSparkProfit" style="min-height: 58px;"></div>
                </div>
            </div>
        </div>

        <!-- Row 3: Sales Vs Returns | High Selling Categories Radar -->
        <div class="row g-3 mb-3">
            <div class="col-xl-7 d-flex">
                <div class="card pos-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Sales Vs Returns') }}</h6>
                            <span class="pos-year-pill">{{ $year }}</span>
                        </div>
                        <div id="posSalesReturnsBar" style="min-height: 290px;"></div>
                    </div>
                </div>
            </div>

            <div class="col-xl-5 d-flex">
                <div class="card pos-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('High Selling Categories') }}</h6>
                            <span class="pos-year-pill">{{ $year }}</span>
                        </div>
                        <div id="posCategoryRadar" style="min-height: 290px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 4: Recent Orders Table -->
        <div class="row g-3">
            <div class="col-12">
                <div class="card pos-card mb-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Recent Orders') }}</h6>
                            <a href="{{ route('admin.pos.orders.index') }}" class="btn btn-sm btn-outline-secondary">
                                {{ __('View Orders') }} <i class="bx bx-chevron-right"></i>
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('ID') }}</th>
                                        <th>{{ __('Customer') }}</th>
                                        <th>{{ __('Email') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th class="text-center">{{ __('Items') }}</th>
                                        <th class="text-end">{{ __('Total') }}</th>
                                        <th>{{ __('Payment Method') }}</th>
                                        <th class="text-center">{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $avatarBgs = ['#0ea572', '#f97316', '#3b82f6', '#9333ea', '#ec4899'];
                                    @endphp
                                    @forelse($recentSales as $idx => $sale)
                                        @php
                                            $custName = $sale->customer?->name ?? __('Walk-in Customer');
                                            $custEmail = $sale->customer?->email ?? $sale->cashier?->email ?? '-';
                                            $initials = strtoupper(substr($custName, 0, 2));
                                        @endphp
                                        <tr>
                                            <td>
                                                <a href="{{ route('admin.pos.receipt', $sale->id) }}" target="_blank" class="fw-semibold text-primary">
                                                    #{{ $sale->receipt_number }}
                                                </a>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="pos-avatar" style="background: {{ $avatarBgs[$idx % count($avatarBgs)] }}; overflow: hidden;">
                                                        <img src="https://i.pravatar.cc/120?img={{ (($idx * 6 + 31) % 65) + 1 }}" alt="{{ $custName }}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.remove();">
                                                    </span>
                                                    <span class="fw-semibold">{{ $custName }}</span>
                                                </div>
                                            </td>
                                            <td class="text-secondary small">{{ $custEmail }}</td>
                                            <td class="text-secondary small">{{ optional($sale->sale_date)->format('d M Y') }}</td>
                                            <td class="text-center">{{ str_pad((string) ($sale->items_count ?? 0), 2, '0', STR_PAD_LEFT) }}</td>
                                            <td class="text-end fw-bold">${{ number_format(($sale->total_amount ?? 0) / 100, 2) }}</td>
                                            <td class="text-capitalize">{{ __($sale->payment_type) }}</td>
                                            <td class="text-center">
                                                @if($sale->status === 'completed')
                                                    <span class="badge pos-soft-emerald px-3 py-1">{{ __('Completed') }}</span>
                                                @else
                                                    <span class="badge pos-soft-danger px-3 py-1">{{ __('Voided') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-secondary py-4">{{ __('No recent orders found.') }}</td>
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
    const monthlySales = @json($chartData['monthly_sales']);
    const monthlyReturns = @json($chartData['monthly_returns']);
    const monthlyTx = @json($chartData['monthly_tx']);
    const catLabels = @json($chartData['category_labels']);
    const catValues = @json($chartData['category_values']);

    // 1. Product Sales Emerald Vertical Gradient Bars
    new ApexCharts(document.querySelector('#posProductSalesBar'), {
        series: [{ name: @json(__('Total Sales')), data: monthlySales }],
        chart: { type: 'bar', height: 225, toolbar: { show: false } },
        colors: ['#0ea572'],
        plotOptions: { bar: { borderRadius: 5, columnWidth: '52%' } },
        fill: {
            type: 'gradient',
            gradient: {
                shade: 'dark',
                type: 'vertical',
                opacityFrom: 0.95,
                opacityTo: 0.35,
                stops: [0, 100]
            }
        },
        dataLabels: { enabled: false },
        grid: { borderColor: gridColor, strokeDashArray: 4 },
        xaxis: { categories: months, labels: { style: { colors: labelColor } } },
        yaxis: {
            labels: {
                style: { colors: labelColor },
                formatter: (v) => '$' + Number(v).toLocaleString()
            }
        },
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            y: { formatter: (v) => '$' + Number(v).toLocaleString() }
        }
    }).render();

    // 2. Four Colored Sparklines
    const makeSpark = (el, data, color) => {
        new ApexCharts(document.querySelector(el), {
            series: [{ data: data.some(v => v > 0) ? data : [10, 14, 12, 18, 16, 22] }],
            chart: { type: 'area', height: 58, sparkline: { enabled: true } },
            stroke: { curve: 'smooth', width: 2 },
            colors: [color],
            fill: {
                type: 'gradient',
                gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.02, stops: [0, 100] }
            },
            tooltip: { enabled: false }
        }).render();
    };
    makeSpark('#posSparkSales', monthlySales, '#0ea572');
    makeSpark('#posSparkRepeat', monthlyTx, '#9333ea');
    makeSpark('#posSparkTx', monthlyTx, '#0ea5e9');
    makeSpark('#posSparkProfit', monthlySales, '#d946ef');

    // 3. Sales Vs Returns Diverging Bar Chart
    new ApexCharts(document.querySelector('#posSalesReturnsBar'), {
        series: [
            { name: @json(__('Sales')), data: monthlySales },
            { name: @json(__('Returns')), data: monthlyReturns }
        ],
        chart: { type: 'bar', height: 290, stacked: true, toolbar: { show: false } },
        colors: ['#2a9d8f', '#e77f33'],
        plotOptions: { bar: { borderRadius: 4, columnWidth: '48%' } },
        dataLabels: { enabled: false },
        grid: { borderColor: gridColor, strokeDashArray: 4 },
        xaxis: { categories: months, labels: { style: { colors: labelColor } } },
        yaxis: {
            labels: {
                style: { colors: labelColor },
                formatter: (v) => '$' + Math.abs(Number(v)).toLocaleString()
            }
        },
        legend: {
            position: 'bottom',
            labels: { colors: labelColor },
            markers: { radius: 12 }
        },
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            y: { formatter: (v) => '$' + Math.abs(Number(v)).toLocaleString() }
        }
    }).render();

    // 4. High Selling Categories Orange Radar Chart
    const radarLabels = catLabels.length >= 3 ? catLabels : ['Electronics', 'Accessories', 'General', 'Hardware', 'Software', 'Services'];
    const radarData = catLabels.length >= 3 ? catValues : [0, 0, 0, 0, 0, 0];
    new ApexCharts(document.querySelector('#posCategoryRadar'), {
        series: [{ name: @json(__('Units Sold')), data: radarData }],
        chart: { type: 'radar', height: 290, toolbar: { show: false } },
        colors: ['#f97316'],
        stroke: { width: 2, colors: ['#f97316'] },
        fill: { opacity: 0.28, colors: ['#f97316'] },
        markers: { size: 3, colors: ['#f97316'] },
        xaxis: {
            categories: radarLabels,
            labels: { style: { colors: Array(radarLabels.length).fill(labelColor), fontSize: '11px' } }
        },
        yaxis: { show: false },
        plotOptions: {
            radar: {
                polygons: {
                    strokeColors: isDark ? 'rgba(255,255,255,0.22)' : 'rgba(15,23,42,0.15)',
                    connectorColors: isDark ? 'rgba(255,255,255,0.18)' : 'rgba(15,23,42,0.12)'
                }
            }
        },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    }).render();
});
</script>
@endpush

@extends('admin.layouts.app')
@section('title', __('Procurement Dashboard'))

@push('styles')
<style>
    .proc-card {
        border-radius: 12px;
        border: 1px solid rgba(148, 163, 184, 0.16);
        overflow: hidden;
    }
    .proc-kpi-circle {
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
    .proc-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
        color: #fff;
        flex-shrink: 0;
    }
    .proc-tile-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }
    .proc-list-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 0;
        border-bottom: 1px solid rgba(148, 163, 184, 0.12);
    }
    .proc-list-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .proc-list-row:first-child { padding-top: 2px; }
    .proc-soft-emerald { background: rgba(14, 165, 114, 0.16); color: #10b981; }
    .proc-soft-orange { background: rgba(249, 115, 22, 0.16); color: #f97316; }
    .proc-soft-blue { background: rgba(59, 130, 246, 0.16); color: #3b82f6; }
    .proc-soft-danger { background: rgba(239, 68, 68, 0.16); color: #ef4444; }
    .proc-year-pill {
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
            <h4 class="mb-0 fw-bold">{{ __('Procurement Dashboard') }}</h4>
            <div class="d-flex align-items-center gap-2 flex-wrap d-print-none">
                <form method="GET" action="{{ route('admin.procurement.dashboard') }}" class="d-inline-flex">
                    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()" style="width: 100px;">
                        @for($y = now()->year + 1; $y >= now()->year - 3; $y--)
                            <option value="{{ $y }}" {{ $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </form>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-download me-1"></i> {{ __('Export') }}
                </button>
                <a href="{{ route('admin.procurement.orders.index') }}" class="btn btn-sm btn-primary">
                    <i class="bx bx-shopping-bag me-1"></i> {{ __('Purchase Orders') }}
                </a>
            </div>
        </div>

        <!-- Row 1: 4 Sparkline KPI Cards -->
        <div class="row g-3 mb-3">
            <div class="col-xl-3 col-md-6">
                <div class="card proc-card mb-0">
                    <div class="card-body pb-0">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="proc-kpi-circle" style="background: #0ea572;"><i class="bx bx-user-check"></i></span>
                            <div>
                                <div class="small text-secondary">{{ __('Total Spend') }}</div>
                                <h4 class="mb-0 fw-bold">${{ number_format($stats['total_spend_cents'] / 100, 0) }}</h4>
                            </div>
                        </div>
                    </div>
                    <div id="procSparkSpend" style="min-height: 58px;"></div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card proc-card mb-0">
                    <div class="card-body pb-0">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="proc-kpi-circle" style="background: #9333ea;"><i class="bx bx-info-circle"></i></span>
                            <div>
                                <div class="small text-secondary">{{ __('Purchase Orders') }}</div>
                                <h4 class="mb-0 fw-bold">{{ number_format($stats['total_pos_count']) }}</h4>
                            </div>
                        </div>
                    </div>
                    <div id="procSparkPos" style="min-height: 58px;"></div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card proc-card mb-0">
                    <div class="card-body pb-0">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="proc-kpi-circle" style="background: #f97316;"><i class="bx bx-time-five"></i></span>
                            <div>
                                <div class="small text-secondary">{{ __('On Time Delivery') }}</div>
                                <h4 class="mb-0 fw-bold">{{ $stats['on_time_rate'] }}%</h4>
                            </div>
                        </div>
                    </div>
                    <div id="procSparkOnTime" style="min-height: 58px;"></div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card proc-card mb-0">
                    <div class="card-body pb-0">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="proc-kpi-circle" style="background: #d946ef;"><i class="bx bx-credit-card"></i></span>
                            <div>
                                <div class="small text-secondary">{{ __('Avg PO Value') }}</div>
                                <h4 class="mb-0 fw-bold">${{ number_format($stats['avg_po_cents'] / 100, 0) }}</h4>
                            </div>
                        </div>
                    </div>
                    <div id="procSparkAvg" style="min-height: 58px;"></div>
                </div>
            </div>
        </div>

        <!-- Row 2: Top Suppliers | Monthly Spend Trend -->
        <div class="row g-3 mb-3">
            <div class="col-xl-5 d-flex">
                <div class="card proc-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Top Suppliers') }}</h6>
                            <span class="proc-year-pill">{{ $year }}</span>
                        </div>
                        <div id="procTopSuppliersBar" style="min-height: 270px;"></div>
                    </div>
                </div>
            </div>

            <div class="col-xl-7 d-flex">
                <div class="card proc-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Monthly Spend Trend') }}</h6>
                            <span class="proc-year-pill">{{ $year }}</span>
                        </div>
                        <div id="procMonthlySpendArea" style="min-height: 270px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 3: Vendor Payments | Top Orders -->
        @php
            $avatarColors = ['#0ea572', '#f97316', '#9333ea', '#3b82f6', '#ec4899'];
            $tileStyles = [
                ['rgba(14,165,114,0.16)', '#10b981', 'bx-buildings'],
                ['rgba(249,115,22,0.16)', '#f97316', 'bx-store'],
                ['rgba(59,130,246,0.16)', '#3b82f6', 'bx-leaf'],
                ['rgba(168,85,247,0.16)', '#a855f7', 'bx-cube'],
            ];
        @endphp
        <div class="row g-3 mb-3">
            <div class="col-xl-4 d-flex">
                <div class="card proc-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Vendor Bills') }}</h6>
                            <a href="{{ route('admin.procurement.bills.index') }}" class="btn btn-sm btn-outline-secondary">
                                {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                            </a>
                        </div>

                        @forelse($recentBills as $idx => $bill)
                            @php
                                $sName = $bill->supplier?->name ?? __('Supplier');
                                $initials = strtoupper(substr($sName, 0, 2));
                                $bClass = match ($bill->status) {
                                    'paid' => ['proc-soft-emerald', __('Paid')],
                                    'cancelled' => ['proc-soft-danger', __('Cancelled')],
                                    default => ['proc-soft-orange', __('Pending')],
                                };
                            @endphp
                            <div class="proc-list-row">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="proc-avatar" style="background: {{ $avatarColors[$idx % count($avatarColors)] }}; overflow: hidden;">
                                        <img src="https://i.pravatar.cc/120?img={{ (($idx * 6 + 50) % 65) + 1 }}" alt="{{ $sName }}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.remove();">
                                    </span>
                                    <div class="text-truncate">
                                        <div class="fw-semibold small text-truncate">{{ $sName }}</div>
                                        <div class="text-secondary" style="font-size: 11px;">#{{ $bill->bill_number }}</div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold small">${{ number_format(((int) $bill->total_amount) / 100, 0) }}</div>
                                    <span class="badge {{ $bClass[0] }}">{{ $bClass[1] }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-secondary py-4">{{ __('No vendor bills yet.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-xl-8 d-flex">
                <div class="card proc-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Top Orders') }}</h6>
                            <a href="{{ route('admin.procurement.orders.index') }}" class="btn btn-sm btn-outline-secondary">
                                {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('ID') }}</th>
                                        <th>{{ __('Supplier') }}</th>
                                        <th>{{ __('Expected Date') }}</th>
                                        <th class="text-end">{{ __('Amount') }}</th>
                                        <th class="text-center">{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($topOrders as $idx => $po)
                                        @php
                                            $tStyle = $tileStyles[$idx % count($tileStyles)];
                                            $poBadge = match ($po->status) {
                                                'received' => ['proc-soft-emerald', __('Delivered')],
                                                'ordered' => ['proc-soft-blue', __('In Transit')],
                                                'cancelled' => ['proc-soft-danger', __('Cancelled')],
                                                default => ['proc-soft-orange', __('Pending')],
                                            };
                                        @endphp
                                        <tr>
                                            <td class="text-secondary small fw-semibold">#{{ $po->po_number }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="proc-tile-icon" style="background: {{ $tStyle[0] }}; color: {{ $tStyle[1] }};">
                                                        <i class="bx {{ $tStyle[2] }}"></i>
                                                    </span>
                                                    <span class="fw-semibold">{{ $po->supplier?->name ?? '-' }}</span>
                                                </div>
                                            </td>
                                            <td class="text-secondary small">{{ optional($po->expected_date ?? $po->order_date)->format('d M Y') }}</td>
                                            <td class="text-end fw-bold">${{ number_format(((int) $po->total_amount) / 100, 2) }}</td>
                                            <td class="text-center">
                                                <span class="badge {{ $poBadge[0] }} px-3 py-1">{{ $poBadge[1] }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-secondary py-4">{{ __('No purchase orders yet.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 4: Supplier Performance Bubble | Spend by Category Semi-Donut | Order Status Radial -->
        <div class="row g-3">
            <div class="col-xl-4 d-flex">
                <div class="card proc-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-bold">{{ __('Supplier Performance') }}</h6>
                            <span class="proc-year-pill">{{ $year }}</span>
                        </div>
                        <div id="procSupplierBubble" style="min-height: 265px;"></div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 d-flex">
                <div class="card proc-card mb-0 w-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-bold">{{ __('Spend by Category') }}</h6>
                            <span class="proc-year-pill">{{ $year }}</span>
                        </div>
                        <div id="procSpendCategoryHalf" style="min-height: 175px;"></div>
                        <div class="d-flex flex-column gap-2 small pt-2">
                            @forelse($spendByCategory as $cat)
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="text-secondary">
                                        <span style="width: 8px; height: 8px; border-radius: 50%; background: {{ $cat['color'] }}; display: inline-block; margin-inline-end: 6px;"></span>
                                        {{ $cat['name'] }}
                                    </span>
                                    <span class="fw-bold">{{ $cat['percent'] }}%</span>
                                </div>
                            @empty
                                <div class="text-center text-secondary">{{ __('No category spend yet.') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 d-flex">
                <div class="card proc-card mb-0 w-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-bold">{{ __('Order Status') }}</h6>
                            <span class="proc-year-pill">{{ $year }}</span>
                        </div>
                        <div id="procOrderStatusRadial" style="min-height: 205px;"></div>
                        <div class="row g-2 small pt-2">
                            <div class="col-6"><span style="width: 8px; height: 8px; border-radius: 50%; background: #0ea572; display: inline-block; margin-inline-end: 6px;"></span>{{ __('Delivered') }} ({{ $chartData['status_pct']['received'] }}%)</div>
                            <div class="col-6"><span style="width: 8px; height: 8px; border-radius: 50%; background: #f97316; display: inline-block; margin-inline-end: 6px;"></span>{{ __('Pending') }} ({{ $chartData['status_pct']['draft'] }}%)</div>
                            <div class="col-6"><span style="width: 8px; height: 8px; border-radius: 50%; background: #3b82f6; display: inline-block; margin-inline-end: 6px;"></span>{{ __('In Transit') }} ({{ $chartData['status_pct']['ordered'] }}%)</div>
                            <div class="col-6"><span style="width: 8px; height: 8px; border-radius: 50%; background: #ef4444; display: inline-block; margin-inline-end: 6px;"></span>{{ __('Cancelled') }} ({{ $chartData['status_pct']['cancelled'] }}%)</div>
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
    const monthlySpend = @json($chartData['monthly_spend']);
    const monthlyPoCount = @json($chartData['monthly_po_count']);
    const supplierLabels = @json($chartData['supplier_labels']);
    const supplierSpend = @json($chartData['supplier_spend']);
    const qualityBubbles = @json($chartData['quality_bubbles']);
    const efficiencyBubbles = @json($chartData['efficiency_bubbles']);
    const catLabels = @json($chartData['category_labels']);
    const catValues = @json($chartData['category_values']);
    const catColors = @json($chartData['category_colors']);
    const statusPct = @json($chartData['status_pct']);

    // 1. Four Sparklines
    const makeSpark = (el, data, color) => {
        new ApexCharts(document.querySelector(el), {
            series: [{ data: data.some(v => v > 0) ? data : [10, 14, 12, 18, 15, 22] }],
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
    makeSpark('#procSparkSpend', monthlySpend, '#0ea572');
    makeSpark('#procSparkPos', monthlyPoCount, '#9333ea');
    makeSpark('#procSparkOnTime', monthlyPoCount, '#f97316');
    makeSpark('#procSparkAvg', monthlySpend, '#d946ef');

    // 2. Top Suppliers Horizontal Bar
    new ApexCharts(document.querySelector('#procTopSuppliersBar'), {
        series: [{ name: @json(__('Total Spend')), data: supplierSpend.length ? supplierSpend : [0] }],
        chart: { type: 'bar', height: 270, toolbar: { show: false } },
        colors: ['#0ea572'],
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '52%' } },
        dataLabels: { enabled: false },
        grid: { borderColor: gridColor, xaxis: { lines: { show: true } }, yaxis: { lines: { show: false } } },
        xaxis: {
            categories: supplierLabels.length ? supplierLabels : [@json(__('No Data'))],
            labels: {
                style: { colors: labelColor },
                formatter: (v) => '$' + Number(v).toLocaleString()
            }
        },
        yaxis: { labels: { style: { colors: labelColor } } },
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            y: { formatter: (v) => '$' + Number(v).toLocaleString() }
        }
    }).render();

    // 3. Monthly Spend Trend Orange Spline Area
    new ApexCharts(document.querySelector('#procMonthlySpendArea'), {
        series: [{ name: @json(__('Monthly Spend Trend')), data: monthlySpend }],
        chart: { type: 'area', height: 270, toolbar: { show: false } },
        colors: ['#f97316'],
        stroke: { curve: 'smooth', width: 2.5 },
        fill: {
            type: 'gradient',
            gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.02, stops: [0, 100] }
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

    // 4. Supplier Performance Bubble Chart
    new ApexCharts(document.querySelector('#procSupplierBubble'), {
        series: [
            { name: @json(__('Quality')), data: qualityBubbles.length ? qualityBubbles : [[2000, 75, 16], [5000, 82, 20]] },
            { name: @json(__('Cost Efficiency')), data: efficiencyBubbles.length ? efficiencyBubbles : [[2500, 50, 14], [5500, 58, 18]] }
        ],
        chart: { type: 'bubble', height: 265, toolbar: { show: false } },
        colors: ['#0284c7', '#c2410c'],
        dataLabels: { enabled: false },
        fill: { opacity: 0.85 },
        grid: { borderColor: gridColor, strokeDashArray: 4 },
        xaxis: {
            type: 'numeric',
            labels: {
                style: { colors: labelColor },
                formatter: (v) => '$' + Math.round(v).toLocaleString()
            }
        },
        yaxis: { min: 0, max: 100, labels: { style: { colors: labelColor } } },
        legend: { position: 'bottom', labels: { colors: labelColor } },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    }).render();

    // 5. Spend by Category Semi-Donut
    const hasCat = catValues.some(v => v > 0);
    new ApexCharts(document.querySelector('#procSpendCategoryHalf'), {
        series: hasCat ? catValues : [1],
        labels: hasCat ? catLabels : [@json(__('No Data'))],
        chart: { type: 'donut', height: 210 },
        colors: hasCat ? catColors : ['#64748b'],
        plotOptions: {
            pie: {
                startAngle: -90,
                endAngle: 90,
                offsetY: 10,
                donut: { size: '68%' }
            }
        },
        legend: { show: false },
        dataLabels: { enabled: false },
        stroke: { width: 2, colors: [isDark ? '#1e293b' : '#ffffff'] },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    }).render();

    // 6. Order Status Concentric Radial Bars
    new ApexCharts(document.querySelector('#procOrderStatusRadial'), {
        series: [
            Math.max(5, statusPct.received || 0),
            Math.max(5, statusPct.ordered || 0),
            Math.max(5, statusPct.draft || 0),
            Math.max(5, statusPct.cancelled || 0)
        ],
        labels: [@json(__('Delivered')), @json(__('In Transit')), @json(__('Pending')), @json(__('Cancelled'))],
        chart: { type: 'radialBar', height: 210 },
        colors: ['#0ea572', '#3b82f6', '#f97316', '#ef4444'],
        plotOptions: {
            radialBar: {
                hollow: { size: '38%', background: isDark ? '#e2e8f0' : '#f1f5f9' },
                track: { background: isDark ? 'rgba(148,163,184,0.18)' : 'rgba(15,23,42,0.08)' },
                dataLabels: { show: false }
            }
        },
        stroke: { lineCap: 'round' },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    }).render();
});
</script>
@endpush

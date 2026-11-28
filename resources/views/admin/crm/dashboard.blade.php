@extends('admin.layouts.app')

@section('title', __('CRM Dashboard'))

@push('styles')
<style>
    .crm-card {
        border-radius: 12px;
        border: 1px solid rgba(148, 163, 184, 0.16);
        overflow: hidden;
    }
    .crm-kpi-card {
        position: relative;
        border-radius: 12px;
        border: 1px solid rgba(148, 163, 184, 0.16);
        overflow: hidden;
    }
    .crm-kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
    }
    .crm-kpi-emerald::before { background: linear-gradient(90deg, #0ea572, #f97316); }
    .crm-kpi-purple::before { background: linear-gradient(90deg, #a855f7, #ec4899); }
    .crm-kpi-orange::before { background: linear-gradient(90deg, #f97316, #eab308); }
    .crm-kpi-pink::before { background: linear-gradient(90deg, #ec4899, #d946ef); }

    .crm-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        color: #fff;
        flex-shrink: 0;
    }
    .crm-avatar {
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
    .crm-lead-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 11px 0;
        border-bottom: 1px solid rgba(148, 163, 184, 0.12);
    }
    .crm-lead-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .crm-lead-row:first-child { padding-top: 2px; }
    .crm-soft-emerald { background: rgba(14, 165, 114, 0.16); color: #10b981; }
    .crm-soft-danger { background: rgba(239, 68, 68, 0.16); color: #ef4444; }
    .crm-soft-blue { background: rgba(59, 130, 246, 0.16); color: #3b82f6; }
    .crm-soft-purple { background: rgba(168, 85, 247, 0.16); color: #a855f7; }
    .crm-soft-orange { background: rgba(249, 115, 22, 0.16); color: #f97316; }
    .crm-year-pill {
        font-size: 12px;
        padding: 4px 10px;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.22);
    }
    .crm-seg-bar {
        display: flex;
        height: 10px;
        border-radius: 999px;
        overflow: hidden;
        background: rgba(148, 163, 184, 0.15);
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
            <h4 class="mb-0 fw-bold">{{ __('CRM Dashboard') }}</h4>
            <div class="d-flex align-items-center gap-2 flex-wrap d-print-none">
                <form method="GET" action="{{ route('admin.crm.dashboard') }}" class="d-inline-flex">
                    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()" style="width: 100px;">
                        @for($y = now()->year + 1; $y >= now()->year - 3; $y--)
                            <option value="{{ $y }}" {{ $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </form>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-download me-1"></i> {{ __('Export') }}
                </button>
                @can('crm.leads.view')
                <a href="{{ route('admin.crm.leads.index') }}" class="btn btn-sm btn-primary">
                    <i class="bx bx-user-plus me-1"></i> {{ __('Leads') }}
                </a>
                @endcan
            </div>
        </div>

        <!-- Row 1: 4 Gradient Top-Border KPI Cards -->
        <div class="row g-3 mb-3">
            <div class="col-xl-3 col-md-6">
                <div class="card crm-kpi-card crm-kpi-emerald mb-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="small text-secondary mb-1">{{ __('Total Leads') }}</div>
                                <h3 class="mb-2 fw-bold">${{ number_format($stats['total_leads_value'] / 100, 0) }}</h3>
                                <div class="small">
                                    <span class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> {{ $stats['conversion_rate'] }}%</span>
                                    <span class="text-secondary">{{ $stats['total_leads'] }} {{ __('Leads') }}</span>
                                </div>
                            </div>
                            <span class="crm-kpi-icon" style="background: #0ea572;">
                                <i class="bx bx-user"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card crm-kpi-card crm-kpi-purple mb-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="small text-secondary mb-1">{{ __('Total Deals Closed') }}</div>
                                <h3 class="mb-2 fw-bold">${{ number_format($stats['closed_deals_value'] / 100, 0) }}</h3>
                                <div class="small">
                                    <span class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> {{ $stats['win_rate'] }}%</span>
                                    <span class="text-secondary">{{ __('Win Rate') }}</span>
                                </div>
                            </div>
                            <span class="crm-kpi-icon" style="background: #9333ea;">
                                <i class="bx bx-info-circle"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card crm-kpi-card crm-kpi-orange mb-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="small text-secondary mb-1">{{ __('Total Opportunities') }}</div>
                                <h3 class="mb-2 fw-bold">${{ number_format($stats['open_pipeline_value'] / 100, 0) }}</h3>
                                <div class="small">
                                    <span class="text-warning fw-semibold">{{ $stats['open_deals_count'] }}</span>
                                    <span class="text-secondary">{{ __('Active opportunities') }}</span>
                                </div>
                            </div>
                            <span class="crm-kpi-icon" style="background: #f97316;">
                                <i class="bx bx-award"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card crm-kpi-card crm-kpi-pink mb-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="small text-secondary mb-1">{{ __('Total Revenue') }}</div>
                                <h3 class="mb-2 fw-bold">${{ number_format($stats['won_revenue'] / 100, 0) }}</h3>
                                <div class="small">
                                    <span class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> {{ $stats['won_deals_count'] }}</span>
                                    <span class="text-secondary">{{ __('Won Deals') }}</span>
                                </div>
                            </div>
                            <span class="crm-kpi-icon" style="background: #d946ef;">
                                <i class="bx bx-credit-card"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: Recent Leads | Leads Generated Chart -->
        <div class="row g-3 mb-3">
            <div class="col-xl-4 d-flex">
                <div class="card crm-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Recent Leads') }}</h6>
                            <a href="{{ route('admin.crm.leads.index') }}" class="btn btn-sm btn-outline-secondary">
                                {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                            </a>
                        </div>

                        @php
                            $leadAvatars = ['#0ea572', '#f97316', '#9333ea', '#3b82f6', '#ec4899'];
                        @endphp
                        @forelse($recentLeads as $idx => $lead)
                            @php
                                $initials = strtoupper(substr($lead->name, 0, 2));
                                $statusBadge = match ($lead->status) {
                                    'converted' => 'crm-soft-emerald',
                                    'contacted' => 'crm-soft-blue',
                                    'qualified' => 'crm-soft-purple',
                                    'lost' => 'crm-soft-danger',
                                    default => 'crm-soft-orange',
                                };
                            @endphp
                            <div class="crm-lead-row">
                                <div class="d-flex align-items-center gap-2 min-w-0" style="flex: 1 1 48%;">
                                    <span class="crm-avatar" style="background: {{ $leadAvatars[$idx % count($leadAvatars)] }}; overflow: hidden;">
                                        <img src="https://i.pravatar.cc/120?img={{ (($idx * 7 + 11) % 65) + 1 }}" alt="{{ $lead->name }}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.remove();">
                                    </span>
                                    <div class="text-truncate">
                                        <div class="small text-secondary">#{{ $lead->lead_code }}</div>
                                        <div class="fw-semibold small text-truncate">{{ $lead->name }}</div>
                                    </div>
                                </div>
                                <div class="d-none d-sm-block text-truncate" style="flex: 1 1 32%;">
                                    <div class="small text-secondary">{{ __('Lead Owner') }}</div>
                                    <div class="small fw-medium text-truncate">{{ $lead->owner?->name ?? '-' }}</div>
                                </div>
                                <div>
                                    <span class="badge {{ $statusBadge }} px-2 py-1 text-capitalize">{{ __($lead->status) }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-secondary py-4">{{ __('No leads recorded yet.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-xl-8 d-flex">
                <div class="card crm-card mb-0 w-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-bold">{{ __('Leads Generated') }}</h6>
                            <span class="crm-year-pill">{{ $year }}</span>
                        </div>
                        <div id="crmLeadsGeneratedChart" class="flex-fill" style="min-height: 295px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 3: Recent Deals | Deals Pipeline -->
        <div class="row g-3 mb-3">
            <div class="col-xl-7 d-flex">
                <div class="card crm-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Recent Deals') }}</h6>
                            <a href="{{ route('admin.crm.deals.index') }}" class="btn btn-sm btn-outline-secondary">
                                {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('ID') }}</th>
                                        <th>{{ __('Deal Name') }}</th>
                                        <th>{{ __('Stage') }}</th>
                                        <th class="text-center">{{ __('Probability') }}</th>
                                        <th class="text-center">{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentDeals as $deal)
                                        @php
                                            $stageClass = match ($deal->stage) {
                                                'qualified' => 'crm-soft-orange',
                                                'proposal' => 'crm-soft-blue',
                                                'negotiation' => 'crm-soft-purple',
                                                'won' => 'crm-soft-emerald',
                                                default => 'crm-soft-danger',
                                            };
                                            $tagClass = $deal->stage === 'won'
                                                ? 'crm-soft-emerald'
                                                : ($deal->stage === 'lost' ? 'crm-soft-danger' : 'crm-soft-blue');
                                            $tagLabel = $deal->stage === 'won'
                                                ? __('Won')
                                                : ($deal->stage === 'lost' ? __('Lost') : __('Open'));
                                        @endphp
                                        <tr>
                                            <td class="text-secondary small">#{{ $deal->deal_code }}</td>
                                            <td class="fw-semibold">{{ $deal->title }}</td>
                                            <td><span class="badge {{ $stageClass }} px-2 py-1 text-capitalize">{{ __($deal->stage) }}</span></td>
                                            <td class="text-center">{{ $deal->probability ?? 0 }}%</td>
                                            <td class="text-center"><span class="badge {{ $tagClass }} px-2 py-1">{{ $tagLabel }}</span></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-secondary py-4">{{ __('No deals recorded yet.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-5 d-flex">
                <div class="card crm-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Deals Pipeline') }}</h6>
                            <span class="crm-year-pill">{{ $year }}</span>
                        </div>

                        <!-- Multi-color segmented pipeline bar -->
                        <div class="crm-seg-bar mb-4">
                            @foreach($pipelineStages as $st)
                                <div style="width: {{ max(4, $st['percent']) }}%; background: {{ $st['color'] }};" title="{{ __($st['label']) }}: {{ $st['count'] }}"></div>
                            @endforeach
                        </div>

                        <div class="d-flex flex-column gap-3">
                            @foreach($pipelineStages as $st)
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        <span style="width: 9px; height: 9px; border-radius: 50%; background: {{ $st['color'] }}; display: inline-block;"></span>
                                        <span class="text-secondary">{{ __($st['label']) }}</span>
                                    </div>
                                    <div class="text-end">
                                        <span class="fw-bold me-2">{{ $st['count'] }}</span>
                                        <small class="text-secondary">(${{ number_format($st['value'] / 100, 0) }})</small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 4: Contact By Sources | Recent Contacts -->
        <div class="row g-3">
            <div class="col-xl-5 d-flex">
                <div class="card crm-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Contact By Sources') }}</h6>
                            <span class="crm-year-pill">{{ $year }}</span>
                        </div>
                        <div class="row align-items-center">
                            <div class="col-sm-6">
                                <div id="crmSourcesDonut" style="min-height: 220px;"></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="d-flex flex-column gap-2 small">
                                    @foreach($sourceBreakdown as $src)
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="text-secondary">
                                                <span style="width: 8px; height: 8px; border-radius: 50%; background: {{ $src['color'] }}; display: inline-block; margin-inline-end: 6px;"></span>
                                                {{ __($src['label']) }}
                                            </span>
                                            <span class="fw-bold">{{ $src['percent'] }}%</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-7 d-flex">
                <div class="card crm-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Recent Contacts') }}</h6>
                            @if(Route::has('admin.customers.index'))
                                <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-outline-secondary">
                                    {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                                </a>
                            @endif
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('ID') }}</th>
                                        <th>{{ __('Contact') }}</th>
                                        <th>{{ __('Phone Number') }}</th>
                                        <th class="text-center">{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentContacts as $idx => $contact)
                                        @php
                                            $initials = strtoupper(substr($contact->name, 0, 2));
                                        @endphp
                                        <tr>
                                            <td class="text-secondary small">#{{ $contact->code }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="crm-avatar" style="background: {{ $leadAvatars[$idx % count($leadAvatars)] }}; overflow: hidden;">
                                                        <img src="https://i.pravatar.cc/120?img={{ (($idx * 9 + 21) % 65) + 1 }}" alt="{{ $contact->name }}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.remove();">
                                                    </span>
                                                    <span class="fw-semibold">{{ $contact->name }}</span>
                                                </div>
                                            </td>
                                            <td class="text-secondary">{{ $contact->phone ?? $contact->email ?? '-' }}</td>
                                            <td class="text-center">
                                                @if($contact->is_active)
                                                    <span class="badge crm-soft-emerald px-3 py-1"><i class="bx bx-check-circle me-1"></i>{{ __('Active') }}</span>
                                                @else
                                                    <span class="badge crm-soft-danger px-3 py-1"><i class="bx bx-x-circle me-1"></i>{{ __('Inactive') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-secondary py-4">{{ __('No contacts found.') }}</td>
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
    const monthlyLeads = @json($chartData['monthly_leads']);
    const monthlyExpected = @json($chartData['monthly_expected']);
    const sourceLabels = @json($chartData['source_labels']);
    const sourceCounts = @json($chartData['source_counts']);
    const sourceColors = @json($chartData['source_colors']);

    // 1. Leads Generated (Magenta->Emerald Gradient Bars + Orange Smooth Line)
    new ApexCharts(document.querySelector('#crmLeadsGeneratedChart'), {
        series: [
            { name: @json(__('Leads Generated')), type: 'column', data: monthlyLeads },
            { name: @json(__('Qualified / Converted')), type: 'line', data: monthlyExpected }
        ],
        chart: { height: 295, type: 'line', toolbar: { show: false } },
        colors: ['#d946ef', '#f97316'],
        stroke: { width: [0, 2.5], curve: 'smooth' },
        plotOptions: {
            bar: { borderRadius: 5, columnWidth: '46%' }
        },
        fill: {
            type: ['gradient', 'solid'],
            gradient: {
                shade: 'dark',
                type: 'vertical',
                shadeIntensity: 0.4,
                gradientToColors: ['#0ea572'],
                inverseColors: false,
                opacityFrom: 0.95,
                opacityTo: 0.95,
                stops: [0, 100]
            }
        },
        dataLabels: { enabled: false },
        grid: { borderColor: gridColor, strokeDashArray: 4 },
        xaxis: { categories: months, labels: { style: { colors: labelColor } } },
        yaxis: { labels: { style: { colors: labelColor } } },
        legend: {
            position: 'bottom',
            labels: { colors: labelColor },
            markers: { radius: 12 }
        },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    }).render();

    // 2. Contact By Sources Donut
    const hasSources = sourceCounts.some(v => v > 0);
    new ApexCharts(document.querySelector('#crmSourcesDonut'), {
        series: hasSources ? sourceCounts : [1],
        labels: hasSources ? sourceLabels : [@json(__('No Data'))],
        chart: { type: 'donut', height: 220 },
        colors: hasSources ? sourceColors : ['#64748b'],
        legend: { show: false },
        dataLabels: { enabled: false },
        stroke: { width: 0 },
        plotOptions: {
            pie: {
                donut: {
                    size: '70%',
                    labels: {
                        show: true,
                        name: { show: true, fontSize: '11px', color: labelColor },
                        value: { show: true, fontSize: '20px', fontWeight: 700, color: isDark ? '#f8fafc' : '#0f172a' },
                        total: {
                            show: true,
                            label: @json(__($topSource['label'])),
                            color: labelColor,
                            formatter: () => '{{ $topSource['percent'] }}%'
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

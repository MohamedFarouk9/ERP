@extends('admin.layouts.app')
@section('title', __('Sales Dashboard'))

@push('styles')
<style>
    .sls-card {
        border-radius: 12px;
        border: 1px solid rgba(148, 163, 184, 0.16);
        overflow: hidden;
    }
    .sls-icon-box {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        color: #fff;
        flex-shrink: 0;
    }
    .sls-avatar {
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
    .sls-tile-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        background: rgba(148, 163, 184, 0.12);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }
    .sls-list-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 0;
        border-bottom: 1px solid rgba(148, 163, 184, 0.12);
    }
    .sls-list-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .sls-list-row:first-child { padding-top: 2px; }
    .sls-region-banner {
        border-radius: 10px;
        background: linear-gradient(135deg, #0ea572 0%, #059669 100%);
        color: #fff;
        padding: 16px 18px;
    }
    .sls-soft-emerald { background: rgba(14, 165, 114, 0.16); color: #10b981; }
    .sls-soft-orange { background: rgba(249, 115, 22, 0.16); color: #f97316; }
    .sls-soft-danger { background: rgba(239, 68, 68, 0.16); color: #ef4444; }
    .sls-soft-blue { background: rgba(59, 130, 246, 0.16); color: #3b82f6; }
    .sls-year-pill {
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
            <h4 class="mb-0 fw-bold">{{ __('Sales Dashboard') }}</h4>
            <div class="d-flex align-items-center gap-2 flex-wrap d-print-none">
                <form method="GET" action="{{ route('admin.sales.dashboard') }}" class="d-inline-flex">
                    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()" style="width: 100px;">
                        @for($y = now()->year + 1; $y >= now()->year - 3; $y--)
                            <option value="{{ $y }}" {{ $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </form>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-download me-1"></i> {{ __('Export') }}
                </button>
                <a href="{{ route('admin.invoices.index') }}" class="btn btn-sm btn-primary">
                    <i class="bx bx-receipt me-1"></i> {{ __('Invoices') }}
                </a>
            </div>
        </div>

        <!-- Row 1: Revenue Trends | Sales by Region -->
        <div class="row g-3 mb-3">
            <div class="col-xl-8 d-flex">
                <div class="card sls-card mb-0 w-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Revenue Trends') }}</h6>
                            <div class="btn-group btn-group-sm" role="group">
                                <span class="btn btn-outline-secondary disabled">1D</span>
                                <span class="btn btn-outline-secondary disabled">7D</span>
                                <span class="btn btn-outline-secondary disabled">1M</span>
                                <span class="btn btn-secondary active">1Y</span>
                            </div>
                        </div>
                        <div id="salesRevenueTrendsBar" style="min-height: 280px;"></div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 d-flex">
                <div class="card sls-card mb-0 w-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h6 class="mb-0 fw-bold">{{ __('Sales Cycle Overview') }}</h6>
                                <span class="sls-year-pill">{{ $year }}</span>
                            </div>

                            <div class="d-flex flex-column gap-2 mb-3">
                                <a href="{{ route('admin.sales.quotes.index') }}" class="sls-list-row text-decoration-none text-reset">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="sls-tile-icon sls-soft-blue"><i class="bx bx-file-blank"></i></span>
                                        <div>
                                            <div class="fw-semibold small">{{ __('Sales Quotes') }}</div>
                                            <div class="text-secondary" style="font-size: 11px;">{{ $stats['quotes_converted'] }} {{ __('Converted') }}</div>
                                        </div>
                                    </div>
                                    <span class="fw-bold">{{ number_format($stats['quotes_count']) }}</span>
                                </a>

                                <a href="{{ route('admin.sales.recurring.index') }}" class="sls-list-row text-decoration-none text-reset">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="sls-tile-icon sls-soft-emerald"><i class="bx bx-revision"></i></span>
                                        <div>
                                            <div class="fw-semibold small">{{ __('Recurring Invoices') }}</div>
                                            <div class="text-secondary" style="font-size: 11px;">{{ __('Active Schedules') }}</div>
                                        </div>
                                    </div>
                                    <span class="fw-bold">{{ number_format($stats['recurring_active']) }}</span>
                                </a>

                                <a href="{{ route('admin.sales.credit-notes.index') }}" class="sls-list-row text-decoration-none text-reset">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="sls-tile-icon sls-soft-danger"><i class="bx bx-credit-card-alt"></i></span>
                                        <div>
                                            <div class="fw-semibold small">{{ __('Credit Notes') }}</div>
                                            <div class="text-secondary" style="font-size: 11px;">{{ __('Total Credited') }}</div>
                                        </div>
                                    </div>
                                    <span class="fw-bold text-danger">${{ number_format($stats['credit_notes_total'] / 100, 0) }}</span>
                                </a>

                                <a href="{{ route('admin.sales.delivery-notes.index') }}" class="sls-list-row text-decoration-none text-reset">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="sls-tile-icon sls-soft-orange"><i class="bx bx-package"></i></span>
                                        <div>
                                            <div class="fw-semibold small">{{ __('Delivery Notes') }}</div>
                                            <div class="text-secondary" style="font-size: 11px;">{{ $stats['deliveries_delivered'] }} {{ __('Delivered') }}</div>
                                        </div>
                                    </div>
                                    <span class="fw-bold">{{ number_format($stats['deliveries_total']) }}</span>
                                </a>
                            </div>
                        </div>

                        <!-- Emerald Collection Progress Banner -->
                        <div class="sls-region-banner">
                            <div class="d-flex align-items-baseline justify-content-between gap-2 mb-2">
                                <h5 class="mb-0 fw-bold text-white">${{ number_format($stats['invoiced_revenue'] / 100, 0) }}</h5>
                                <small style="opacity: 0.9;">{{ __('Collected') }}: {{ $stats['collection_pct'] }}%</small>
                            </div>
                            <div class="progress" style="height: 5px; background: rgba(255,255,255,0.25);">
                                <div class="progress-bar bg-dark" style="width: {{ $stats['collection_pct'] }}%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: 4 Clean KPI Cards -->
        <div class="row g-3 mb-3">
            <div class="col-xl-3 col-md-6">
                <div class="card sls-card mb-0">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-secondary mb-1">{{ __('Revenue') }}</div>
                            <h3 class="mb-0 fw-bold">${{ number_format($stats['invoiced_revenue'] / 100, 0) }}</h3>
                        </div>
                        <span class="sls-icon-box" style="background: #0ea572;"><i class="bx bx-dollar-circle"></i></span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card sls-card mb-0">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-secondary mb-1">{{ __('Open Invoices') }}</div>
                            <h3 class="mb-0 fw-bold">{{ number_format($stats['open_invoices']) }}</h3>
                        </div>
                        <span class="sls-icon-box" style="background: #f97316;"><i class="bx bx-file"></i></span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card sls-card mb-0">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-secondary mb-1">{{ __('Open Orders') }}</div>
                            <h3 class="mb-0 fw-bold">{{ number_format($stats['open_orders']) }}</h3>
                        </div>
                        <span class="sls-icon-box" style="background: #0d9488;"><i class="bx bx-cart"></i></span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card sls-card mb-0">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-secondary mb-1">{{ __('Customers') }}</div>
                            <h3 class="mb-0 fw-bold">{{ number_format($stats['customers_count']) }}</h3>
                        </div>
                        <span class="sls-icon-box" style="background: #9333ea;"><i class="bx bx-user-plus"></i></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 3: Top Customers | Top Selling Products | Recent Transactions -->
        @php
            $avatarColors = ['#0ea572', '#f97316', '#9333ea', '#3b82f6', '#ec4899'];
            $prodIcons = ['bx-mobile-alt', 'bx-laptop', 'bx-headphone', 'bx-shopping-bag', 'bx-cube'];
        @endphp
        <div class="row g-3 mb-3">
            <!-- Top Customers -->
            <div class="col-xl-4 d-flex">
                <div class="card sls-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Top Customers') }}</h6>
                            <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-outline-secondary">
                                {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                            </a>
                        </div>

                        @forelse($topCustomers as $idx => $row)
                            @php
                                $cName = $row->customer?->name ?? '-';
                                $initials = strtoupper(substr($cName, 0, 2));
                            @endphp
                            <div class="sls-list-row">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="sls-avatar" style="background: {{ $avatarColors[$idx % count($avatarColors)] }}; overflow: hidden;">
                                        <img src="https://i.pravatar.cc/120?img={{ (($idx * 5 + 4) % 65) + 1 }}" alt="{{ $cName }}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.remove();">
                                    </span>
                                    <div class="text-truncate">
                                        <div class="fw-semibold small text-truncate">{{ $cName }}</div>
                                        <div class="text-secondary" style="font-size: 11px;">#{{ $row->customer?->code ?? 'CUS' }}</div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold small">${{ number_format(((int) $row->total_billed) / 100, 0) }}</div>
                                    <div class="text-secondary" style="font-size: 11px;">{{ __('Spent') }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-secondary py-4">{{ __('No customer invoices yet.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Top Selling Products -->
            <div class="col-xl-4 d-flex">
                <div class="card sls-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Top Selling Products') }}</h6>
                            @if(Route::has('admin.products.index'))
                                <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary">
                                    {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                                </a>
                            @endif
                        </div>

                        @forelse($topProducts as $idx => $prod)
                            <div class="sls-list-row">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="sls-tile-icon"><i class="bx {{ $prodIcons[$idx % count($prodIcons)] }}"></i></span>
                                    <div class="text-truncate">
                                        <div class="fw-semibold small text-truncate">{{ $prod['name'] }}</div>
                                        <div class="d-flex align-items-center gap-2" style="font-size: 11px;">
                                            <span class="text-secondary">${{ number_format($prod['price'] / 100, 0) }}</span>
                                            @if($prod['in_stock'])
                                                <span class="badge sls-soft-emerald">{{ __('In Stock') }}</span>
                                            @else
                                                <span class="badge sls-soft-danger">{{ __('Out of Stock') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold small">{{ number_format($prod['qty']) }}</div>
                                    <div class="text-secondary" style="font-size: 11px;">{{ __('Sales') }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-secondary py-4">{{ __('No products found.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="col-xl-4 d-flex">
                <div class="card sls-card mb-0 w-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Recent Transactions') }}</h6>
                            @if(Route::has('admin.payments.index'))
                                <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-outline-secondary">
                                    {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                                </a>
                            @endif
                        </div>

                        @forelse($recentTransactions as $idx => $tx)
                            @php
                                $tName = $tx->customer?->name ?? __('Customer');
                                $initials = strtoupper(substr($tName, 0, 2));
                                $txBadge = match ($tx->status) {
                                    'completed' => ['sls-soft-emerald', __('Paid')],
                                    'failed', 'refunded' => ['sls-soft-danger', __(ucfirst($tx->status))],
                                    default => ['sls-soft-orange', __('Pending')],
                                };
                            @endphp
                            <div class="sls-list-row">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="sls-avatar" style="background: {{ $avatarColors[$idx % count($avatarColors)] }}; overflow: hidden;">
                                        <img src="https://i.pravatar.cc/120?img={{ (($idx * 7 + 40) % 65) + 1 }}" alt="{{ $tName }}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.remove();">
                                    </span>
                                    <div class="text-truncate">
                                        <div class="fw-semibold small text-truncate">{{ $tName }}</div>
                                        <div class="d-flex align-items-center gap-1" style="font-size: 11px;">
                                            <span class="text-secondary">#{{ $tx->payment_number }}</span>
                                            <span class="badge {{ $txBadge[0] }}">{{ $txBadge[1] }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold small">${{ number_format(((int) $tx->amount) / 100, 0) }}</div>
                                    <div class="text-secondary" style="font-size: 11px;">{{ optional($tx->payment_date)->format('d M Y') }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-secondary py-4">{{ __('No payments recorded yet.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 4: Recent Sales Activity Table -->
        <div class="row g-3">
            <div class="col-12">
                <div class="card sls-card mb-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold">{{ __('Recent Sales Activity') }}</h6>
                            <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary">
                                {{ __('View All') }} <i class="bx bx-chevron-right"></i>
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('ID') }}</th>
                                        <th>{{ __('Type') }}</th>
                                        <th>{{ __('Customer') }}</th>
                                        <th class="text-end">{{ __('Amount') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th class="text-center">{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentActivity as $idx => $act)
                                        @php
                                            $initials = strtoupper(substr($act['customer'], 0, 2));
                                            $stClass = match ($act['status']) {
                                                'paid', 'fulfilled', 'confirmed' => 'sls-soft-emerald',
                                                'issued' => 'sls-soft-blue',
                                                'overdue', 'cancelled' => 'sls-soft-danger',
                                                default => 'sls-soft-orange',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="text-secondary small fw-semibold">#{{ $act['code'] }}</td>
                                            <td class="text-secondary">{{ __($act['type']) }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="sls-avatar" style="background: {{ $avatarColors[$idx % count($avatarColors)] }}; overflow: hidden;">
                                                        <img src="https://i.pravatar.cc/120?img={{ (($idx * 8 + 15) % 65) + 1 }}" alt="{{ $act['customer'] }}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.remove();">
                                                    </span>
                                                    <span class="fw-semibold">{{ $act['customer'] }}</span>
                                                </div>
                                            </td>
                                            <td class="text-end fw-bold">${{ number_format($act['amount'] / 100, 2) }}</td>
                                            <td class="text-secondary small">{{ optional($act['date'])->format('d M Y') }}</td>
                                            <td class="text-center">
                                                <span class="badge {{ $stClass }} px-3 py-1 text-capitalize">{{ __($act['status']) }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-secondary py-4">{{ __('No sales activity recorded yet.') }}</td>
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

    // Highlight peak month in burnt orange, others in warm sand
    const peakVal = Math.max(...monthlyRevenue, 0);
    const peakIdx = peakVal > 0 ? monthlyRevenue.indexOf(peakVal) : 5;
    const barColors = monthlyRevenue.map((_, i) => i === peakIdx ? '#c2410c' : (isDark ? '#d6c8bc' : '#cbd5e1'));

    new ApexCharts(document.querySelector('#salesRevenueTrendsBar'), {
        series: [{ name: @json(__('Revenue')), data: monthlyRevenue }],
        chart: { type: 'bar', height: 280, toolbar: { show: false } },
        colors: barColors,
        plotOptions: {
            bar: { distributed: true, borderRadius: 4, columnWidth: '48%' }
        },
        dataLabels: { enabled: false },
        legend: { show: false },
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
});
</script>
@endpush

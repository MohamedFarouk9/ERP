@extends('admin.layouts.app')
@section('title', __('Recurring Invoices'))

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h4 class="mb-0 fw-bold">{{ __('Recurring Invoices') }}</h4>
            @can('sales.invoices.create')
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createRecurringModal">
                <i class="bx bx-plus me-1"></i> {{ __('New Recurring Schedule') }}
            </button>
            @endcan
        </div>

        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Active Schedules') }}</p><h4 class="my-1 fw-bold text-success">{{ number_format($stats['active_profiles']) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Paused Schedules') }}</p><h4 class="my-1 fw-bold text-warning">{{ number_format($stats['paused_profiles']) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Recurring Value') }}</p><h4 class="my-1 fw-bold text-primary">${{ number_format($stats['mrr_cents'] / 100, 2) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Invoices Generated') }}</p><h4 class="my-1 fw-bold">{{ number_format($stats['total_generated']) }}</h4></div></div></div>
        </div>

        <div class="card radius-10">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="recurringTable" class="table table-hover align-middle mb-0 w-100">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Profile #') }}</th>
                                <th>{{ __('Title') }}</th>
                                <th>{{ __('Customer') }}</th>
                                <th>{{ __('Frequency') }}</th>
                                <th>{{ __('Next Run') }}</th>
                                <th class="text-end">{{ __('Amount') }}</th>
                                <th class="text-center">{{ __('Runs') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="createRecurringModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="createRecurringForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('New Recurring Schedule') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">{{ __('Customer') }} *</label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">{{ __('Select Customer') }}</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Title') }} *</label>
                    <input type="text" name="title" class="form-control" placeholder="Monthly Cloud Retainer" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">{{ __('Frequency') }} *</label>
                        <select name="frequency" class="form-select">
                            <option value="weekly">{{ __('Weekly') }}</option>
                            <option value="monthly" selected>{{ __('Monthly') }}</option>
                            <option value="quarterly">{{ __('Quarterly') }}</option>
                            <option value="yearly">{{ __('Yearly') }}</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">{{ __('Start Date') }} *</label>
                        <input type="date" name="start_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">{{ __('Amount') }} ($) *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">{{ __('Tax') }} (%)</label>
                        <input type="number" step="0.1" min="0" max="50" name="tax_rate" class="form-control" value="10">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const table = $('#recurringTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('admin.sales.recurring.data') }}',
        columns: [
            { data: 'profile_code', render: d => `<strong class="text-primary">${d}</strong>` },
            { data: 'title' },
            { data: 'customer_name' },
            { data: 'frequency' },
            { data: 'next_run_date' },
            { data: 'total_formatted', className: 'text-end fw-bold' },
            { data: 'occurrences_count', className: 'text-center' },
            { data: 'status', render: s => `<span class="badge ${s === 'active' ? 'bg-success' : 'bg-warning'} text-uppercase">${s}</span>` },
            { data: null, orderable: false, className: 'text-end', render: row => `
                <button class="btn btn-sm btn-outline-primary me-1 btn-gen" data-id="${row.id}" title="{{ __('Generate Invoice Now') }}"><i class="bx bx-receipt"></i></button>
                <button class="btn btn-sm btn-outline-warning me-1 btn-toggle" data-id="${row.id}"><i class="bx bx-pause-circle"></i></button>
                <button class="btn btn-sm btn-outline-danger btn-del" data-id="${row.id}"><i class="bx bx-trash"></i></button>
            `}
        ]
    });

    document.getElementById('createRecurringForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const res = await fetch('{{ route('admin.sales.recurring.store') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: new FormData(this)
        });
        const data = await res.json();
        if (res.ok) {
            bootstrap.Modal.getInstance(document.getElementById('createRecurringModal')).hide();
            this.reset();
            table.ajax.reload();
            if (typeof Lobibox !== 'undefined') Lobibox.notify('success', { msg: data.message });
        }
    });

    $('#recurringTable').on('click', '.btn-gen', async function () {
        const res = await fetch(`/admin/sales/recurring-invoices/${this.dataset.id}/generate`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        const data = await res.json();
        if (res.ok) {
            table.ajax.reload();
            if (typeof Lobibox !== 'undefined') Lobibox.notify('success', { msg: data.message });
        }
    });

    $('#recurringTable').on('click', '.btn-toggle', async function () {
        await fetch(`/admin/sales/recurring-invoices/${this.dataset.id}/toggle`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        table.ajax.reload();
    });

    $('#recurringTable').on('click', '.btn-del', async function () {
        if (!confirm('{{ __('Are you sure?') }}')) return;
        await fetch(`/admin/sales/recurring-invoices/${this.dataset.id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        table.ajax.reload();
    });
});
</script>
@endpush

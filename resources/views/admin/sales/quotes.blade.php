@extends('admin.layouts.app')
@section('title', __('Sales Quotes'))

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h4 class="mb-0 fw-bold">{{ __('Sales Quotes') }}</h4>
            @can('sales.orders.create')
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createQuoteModal">
                <i class="bx bx-plus me-1"></i> {{ __('New Quote') }}
            </button>
            @endcan
        </div>

        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Total Quotes') }}</p><h4 class="my-1 fw-bold">{{ number_format($stats['total_quotes']) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Open Quote Value') }}</p><h4 class="my-1 fw-bold text-primary">${{ number_format($stats['open_value'] / 100, 2) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Accepted') }}</p><h4 class="my-1 fw-bold text-info">{{ number_format($stats['accepted_count']) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Converted to Orders') }}</p><h4 class="my-1 fw-bold text-success">{{ number_format($stats['converted_count']) }}</h4></div></div></div>
        </div>

        <div class="card radius-10">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="quotesTable" class="table table-hover align-middle mb-0 w-100">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Quote #') }}</th>
                                <th>{{ __('Customer') }}</th>
                                <th>{{ __('Quote Date') }}</th>
                                <th>{{ __('Valid Until') }}</th>
                                <th class="text-end">{{ __('Total') }}</th>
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

<div class="modal fade" id="createQuoteModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="createQuoteForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('New Quote') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">{{ __('Customer') }} *</label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">{{ __('Select Customer') }}</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">{{ __('Quote Date') }} *</label>
                        <input type="date" name="quote_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">{{ __('Valid Until') }} *</label>
                        <input type="date" name="valid_until" class="form-control" value="{{ now()->addDays(30)->toDateString() }}" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">{{ __('Subtotal') }} ($) *</label>
                        <input type="number" step="0.01" min="0.01" name="subtotal" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">{{ __('Tax') }} (%)</label>
                        <input type="number" step="0.1" min="0" max="50" name="tax_rate" class="form-control" value="10">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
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
    const table = $('#quotesTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('admin.sales.quotes.data') }}',
        columns: [
            { data: 'quote_number', render: d => `<strong class="text-primary">${d}</strong>` },
            { data: 'customer_name' },
            { data: 'quote_date' },
            { data: 'valid_until' },
            { data: 'total_formatted', className: 'text-end fw-bold' },
            { data: 'status', render: s => {
                const map = { converted: 'bg-success', accepted: 'bg-info', sent: 'bg-primary', declined: 'bg-danger', draft: 'bg-secondary' };
                return `<span class="badge ${map[s] || 'bg-secondary'} text-uppercase">${s}</span>`;
            }},
            { data: null, orderable: false, className: 'text-end', render: row => {
                let btns = '';
                if (row.status !== 'converted') {
                    btns += `<button class="btn btn-sm btn-outline-success me-1 btn-convert" data-id="${row.id}"><i class="bx bx-transfer-alt"></i> {{ __('Convert to Order') }}</button>`;
                }
                btns += `<button class="btn btn-sm btn-outline-danger btn-del" data-id="${row.id}"><i class="bx bx-trash"></i></button>`;
                return btns;
            }}
        ]
    });

    document.getElementById('createQuoteForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const res = await fetch('{{ route('admin.sales.quotes.store') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: new FormData(this)
        });
        const data = await res.json();
        if (res.ok) {
            bootstrap.Modal.getInstance(document.getElementById('createQuoteModal')).hide();
            this.reset();
            table.ajax.reload();
            if (typeof Lobibox !== 'undefined') Lobibox.notify('success', { msg: data.message });
        } else {
            alert(data.message || 'Error');
        }
    });

    $('#quotesTable').on('click', '.btn-convert', async function () {
        const id = this.dataset.id;
        const res = await fetch(`/admin/sales/quotes/${id}/convert`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        const data = await res.json();
        if (res.ok) {
            table.ajax.reload();
            if (typeof Lobibox !== 'undefined') Lobibox.notify('success', { msg: data.message });
        }
    });

    $('#quotesTable').on('click', '.btn-del', async function () {
        if (!confirm('{{ __('Are you sure?') }}')) return;
        const id = this.dataset.id;
        await fetch(`/admin/sales/quotes/${id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        table.ajax.reload();
    });
});
</script>
@endpush

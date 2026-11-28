@extends('admin.layouts.app')
@section('title', __('Cash Sales'))

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h4 class="mb-0 fw-bold">{{ __('Cash Sales') }}</h4>
            @can('sales.orders.create')
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createCashSaleModal">
                <i class="bx bx-plus me-1"></i> {{ __('Record Cash Sale') }}
            </button>
            @endcan
        </div>

        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Completed Cash Sales') }}</p><h4 class="my-1 fw-bold">{{ number_format($stats['total_sales_count']) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Total Cash Revenue') }}</p><h4 class="my-1 fw-bold text-success">${{ number_format($stats['total_revenue'] / 100, 2) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __("Today's Revenue") }}</p><h4 class="my-1 fw-bold text-primary">${{ number_format($stats['today_revenue'] / 100, 2) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Voided') }}</p><h4 class="my-1 fw-bold text-danger">{{ number_format($stats['voided_count']) }}</h4></div></div></div>
        </div>

        <div class="card radius-10">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="cashSalesTable" class="table table-hover align-middle mb-0 w-100">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Sale #') }}</th>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Customer') }}</th>
                                <th>{{ __('Item') }}</th>
                                <th class="text-center">{{ __('Qty') }}</th>
                                <th>{{ __('Payment Method') }}</th>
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

<div class="modal fade" id="createCashSaleModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="createCashSaleForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Record Cash Sale') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">{{ __('Customer Name') }} *</label>
                    <input type="text" name="customer_name" class="form-control" value="Walk-in Customer" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Item Description') }} *</label>
                    <input type="text" name="item_description" class="form-control" placeholder="Product or service sold" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <label class="form-label">{{ __('Date') }} *</label>
                        <input type="date" name="sale_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label">{{ __('Qty') }} *</label>
                        <input type="number" min="1" name="quantity" class="form-control" value="1" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label">{{ __('Unit Price') }} ($) *</label>
                        <input type="number" step="0.01" min="0.01" name="unit_price" class="form-control" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('Payment Method') }}</label>
                    <select name="payment_method" class="form-select">
                        <option value="cash">{{ __('Cash') }}</option>
                        <option value="card">{{ __('Card') }}</option>
                        <option value="transfer">{{ __('Bank Transfer') }}</option>
                    </select>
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
    const table = $('#cashSalesTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('admin.sales.cash-sales.data') }}',
        columns: [
            { data: 'sale_number', render: d => `<strong class="text-primary">${d}</strong>` },
            { data: 'sale_date' },
            { data: 'customer_name' },
            { data: 'item_description' },
            { data: 'quantity', className: 'text-center' },
            { data: 'payment_method' },
            { data: 'total_formatted', className: 'text-end fw-bold' },
            { data: 'status', render: s => `<span class="badge ${s === 'completed' ? 'bg-success' : 'bg-danger'} text-uppercase">${s}</span>` },
            { data: null, orderable: false, className: 'text-end', render: row => {
                let btns = '';
                if (row.status === 'completed') {
                    btns += `<button class="btn btn-sm btn-outline-warning me-1 btn-void" data-id="${row.id}"><i class="bx bx-block"></i></button>`;
                }
                btns += `<button class="btn btn-sm btn-outline-danger btn-del" data-id="${row.id}"><i class="bx bx-trash"></i></button>`;
                return btns;
            }}
        ]
    });

    document.getElementById('createCashSaleForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const res = await fetch('{{ route('admin.sales.cash-sales.store') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: new FormData(this)
        });
        const data = await res.json();
        if (res.ok) {
            bootstrap.Modal.getInstance(document.getElementById('createCashSaleModal')).hide();
            this.reset();
            table.ajax.reload();
            if (typeof Lobibox !== 'undefined') Lobibox.notify('success', { msg: data.message });
        }
    });

    $('#cashSalesTable').on('click', '.btn-void', async function () {
        await fetch(`/admin/sales/cash-sales/${this.dataset.id}/void`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        table.ajax.reload();
    });

    $('#cashSalesTable').on('click', '.btn-del', async function () {
        if (!confirm('{{ __('Are you sure?') }}')) return;
        await fetch(`/admin/sales/cash-sales/${this.dataset.id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        table.ajax.reload();
    });
});
</script>
@endpush

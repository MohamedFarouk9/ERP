@extends('admin.layouts.app')
@section('title', __('Delivery Notes'))

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h4 class="mb-0 fw-bold">{{ __('Delivery Notes') }}</h4>
            @can('sales.orders.create')
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createDeliveryModal">
                <i class="bx bx-plus me-1"></i> {{ __('New Delivery Note') }}
            </button>
            @endcan
        </div>

        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Total Dispatches') }}</p><h4 class="my-1 fw-bold">{{ number_format($stats['total_deliveries']) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Preparing') }}</p><h4 class="my-1 fw-bold text-warning">{{ number_format($stats['preparing_count']) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('In Transit') }}</p><h4 class="my-1 fw-bold text-info">{{ number_format($stats['in_transit_count']) }}</h4></div></div></div>
            <div class="col"><div class="card radius-10 mb-0"><div class="card-body"><p class="mb-0 text-secondary small">{{ __('Delivered') }}</p><h4 class="my-1 fw-bold text-success">{{ number_format($stats['delivered_count']) }}</h4></div></div></div>
        </div>

        <div class="card radius-10">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="deliveryNotesTable" class="table table-hover align-middle mb-0 w-100">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Delivery #') }}</th>
                                <th>{{ __('Customer') }}</th>
                                <th>{{ __('Sales Order') }}</th>
                                <th>{{ __('Warehouse') }}</th>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Carrier') }}</th>
                                <th class="text-center">{{ __('Items') }}</th>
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

<div class="modal fade" id="createDeliveryModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="createDeliveryForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('New Delivery Note') }}</h5>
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
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">{{ __('Sales Order') }}</label>
                        <select name="sales_order_id" class="form-select">
                            <option value="">{{ __('Optional') }}</option>
                            @foreach($orders as $o)
                                <option value="{{ $o->id }}">{{ $o->order_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">{{ __('Warehouse') }}</label>
                        <select name="warehouse_id" class="form-select">
                            <option value="">{{ __('Optional') }}</option>
                            @foreach($warehouses as $w)
                                <option value="{{ $w->id }}">{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Shipping Address') }} *</label>
                    <input type="text" name="shipping_address" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <label class="form-label">{{ __('Date') }} *</label>
                        <input type="date" name="delivery_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label">{{ __('Carrier') }}</label>
                        <input type="text" name="carrier" class="form-control" value="DHL Express">
                    </div>
                    <div class="col-4">
                        <label class="form-label">{{ __('Items') }} *</label>
                        <input type="number" min="1" name="items_count" class="form-control" value="2" required>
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
    const table = $('#deliveryNotesTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('admin.sales.delivery-notes.data') }}',
        columns: [
            { data: 'delivery_number', render: d => `<strong class="text-primary">${d}</strong>` },
            { data: 'customer_name' },
            { data: 'order_number' },
            { data: 'warehouse_name' },
            { data: 'delivery_date' },
            { data: 'carrier' },
            { data: 'items_count', className: 'text-center' },
            { data: 'status', render: s => {
                const map = { delivered: 'bg-success', in_transit: 'bg-info', preparing: 'bg-warning', cancelled: 'bg-danger' };
                return `<span class="badge ${map[s] || 'bg-secondary'} text-uppercase">${s.replace('_', ' ')}</span>`;
            }},
            { data: null, orderable: false, className: 'text-end', render: row => {
                let btns = '';
                if (row.status === 'preparing') {
                    btns += `<button class="btn btn-sm btn-outline-info me-1 btn-status" data-id="${row.id}" data-status="in_transit"><i class="bx bx-trip"></i></button>`;
                }
                if (row.status !== 'delivered') {
                    btns += `<button class="btn btn-sm btn-outline-success me-1 btn-status" data-id="${row.id}" data-status="delivered"><i class="bx bx-check"></i></button>`;
                }
                btns += `<button class="btn btn-sm btn-outline-danger btn-del" data-id="${row.id}"><i class="bx bx-trash"></i></button>`;
                return btns;
            }}
        ]
    });

    document.getElementById('createDeliveryForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const res = await fetch('{{ route('admin.sales.delivery-notes.store') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: new FormData(this)
        });
        const data = await res.json();
        if (res.ok) {
            bootstrap.Modal.getInstance(document.getElementById('createDeliveryModal')).hide();
            this.reset();
            table.ajax.reload();
            if (typeof Lobibox !== 'undefined') Lobibox.notify('success', { msg: data.message });
        }
    });

    $('#deliveryNotesTable').on('click', '.btn-status', async function () {
        await fetch(`/admin/sales/delivery-notes/${this.dataset.id}/status`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ status: this.dataset.status })
        });
        table.ajax.reload();
    });

    $('#deliveryNotesTable').on('click', '.btn-del', async function () {
        if (!confirm('{{ __('Are you sure?') }}')) return;
        await fetch(`/admin/sales/delivery-notes/${this.dataset.id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        table.ajax.reload();
    });
});
</script>
@endpush

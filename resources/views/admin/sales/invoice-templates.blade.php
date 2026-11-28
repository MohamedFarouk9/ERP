@extends('admin.layouts.app')
@section('title', __('Invoice Templates'))

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h4 class="mb-0 fw-bold">{{ __('Invoice Templates') }}</h4>
            @can('sales.invoices.create')
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createTemplateModal">
                <i class="bx bx-plus me-1"></i> {{ __('New Template') }}
            </button>
            @endcan
        </div>

        <div class="row g-3">
            @forelse($templates as $tpl)
            <div class="col-xl-4 col-md-6">
                <div class="card radius-10 h-100 mb-0" style="border-top: 4px solid {{ $tpl->primary_color }};">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="mb-0 fw-bold">{{ $tpl->name }}</h6>
                                @if($tpl->is_default)
                                    <span class="badge bg-success">{{ __('Default') }}</span>
                                @else
                                    <span class="badge bg-secondary text-capitalize">{{ $tpl->layout_style }}</span>
                                @endif
                            </div>

                            <!-- Mini Invoice Visual Preview -->
                            <div class="border rounded p-3 mb-3 small" style="background: rgba(148,163,184,0.06);">
                                <div class="d-flex justify-content-between align-items-center pb-2 mb-2" style="border-bottom: 2px solid {{ $tpl->primary_color }};">
                                    <strong style="color: {{ $tpl->primary_color }};">{{ $tpl->header_text ?: 'INVOICE' }}</strong>
                                    <span class="text-secondary">#INV-2026-0001</span>
                                </div>
                                <div class="d-flex justify-content-between text-secondary mb-1">
                                    <span>Enterprise Consulting</span>
                                    <span>$1,500.00</span>
                                </div>
                                <div class="d-flex justify-content-between fw-bold pt-2 border-top">
                                    <span>{{ __('Total') }}</span>
                                    <span style="color: {{ $tpl->primary_color }};">$1,650.00</span>
                                </div>
                                @if($tpl->footer_text)
                                    <div class="text-muted mt-2 pt-1 border-top" style="font-size: 11px;">{{ $tpl->footer_text }}</div>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            @if(!$tpl->is_default)
                                <button type="button" class="btn btn-sm btn-outline-success btn-set-default" data-id="{{ $tpl->id }}">
                                    <i class="bx bx-check-circle me-1"></i> {{ __('Set as Default') }}
                                </button>
                            @else
                                <span class="text-success small fw-semibold"><i class="bx bx-check-double"></i> {{ __('Active Default') }}</span>
                            @endif
                            <button type="button" class="btn btn-sm btn-outline-danger btn-del-tpl" data-id="{{ $tpl->id }}">
                                <i class="bx bx-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="card radius-10"><div class="card-body text-center py-5 text-secondary">{{ __('No invoice templates created yet.') }}</div></div>
            </div>
            @endforelse
        </div>
    </div>
</div>

<div class="modal fade" id="createTemplateModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="createTemplateForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('New Template') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">{{ __('Template Name') }} *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">{{ __('Layout Style') }}</label>
                        <select name="layout_style" class="form-select">
                            <option value="modern">Modern</option>
                            <option value="classic">Classic</option>
                            <option value="minimal">Minimal</option>
                            <option value="corporate">Corporate</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">{{ __('Accent Color') }}</label>
                        <input type="color" name="primary_color" class="form-control form-control-color w-100" value="#0ea572">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Header Text') }}</label>
                    <input type="text" name="header_text" class="form-control" value="TAX INVOICE">
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Footer Message') }}</label>
                    <input type="text" name="footer_text" class="form-control" value="Thank you for your business!">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_default" value="1" id="tplDefault">
                    <label class="form-check-label" for="tplDefault">{{ __('Set as Default') }}</label>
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

    document.getElementById('createTemplateForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const res = await fetch('{{ route('admin.sales.templates.store') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: new FormData(this)
        });
        if (res.ok) window.location.reload();
    });

    document.querySelectorAll('.btn-set-default').forEach(btn => {
        btn.addEventListener('click', async function () {
            await fetch(`/admin/sales/invoice-templates/${this.dataset.id}/default`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
            window.location.reload();
        });
    });

    document.querySelectorAll('.btn-del-tpl').forEach(btn => {
        btn.addEventListener('click', async function () {
            if (!confirm('{{ __('Are you sure?') }}')) return;
            await fetch(`/admin/sales/invoice-templates/${this.dataset.id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
            window.location.reload();
        });
    });
});
</script>
@endpush

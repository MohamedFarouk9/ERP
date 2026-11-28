<?php

declare(strict_types=1);

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Inventory\Models\Warehouse;
use Modules\Sales\Models\Customer;
use Modules\Sales\Models\DeliveryNote;
use Modules\Sales\Models\SalesOrder;

class DeliveryNoteController extends Controller
{
    public function index(): View
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'billing_address']);
        $orders = SalesOrder::with('customer:id,name')->latest('order_date')->take(40)->get(['id', 'customer_id', 'order_number']);
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);

        $stats = [
            'total_deliveries' => DeliveryNote::count(),
            'preparing_count' => DeliveryNote::where('status', DeliveryNote::STATUS_PREPARING)->count(),
            'in_transit_count' => DeliveryNote::where('status', DeliveryNote::STATUS_IN_TRANSIT)->count(),
            'delivered_count' => DeliveryNote::where('status', DeliveryNote::STATUS_DELIVERED)->count(),
        ];

        return view('admin.sales.delivery-notes', compact('customers', 'orders', 'warehouses', 'stats'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = DeliveryNote::with(['customer:id,name', 'salesOrder:id,order_number', 'warehouse:id,name'])
            ->latest('delivery_date');

        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search): void {
                $q->where('delivery_number', 'like', "%{$search}%")
                    ->orWhere('tracking_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        $total = DeliveryNote::count();
        $filtered = $query->count();
        $rows = $query->skip((int) $request->input('start', 0))
            ->take((int) $request->input('length', 25))
            ->get()
            ->map(fn (DeliveryNote $dn): array => [
                'id' => $dn->id,
                'delivery_number' => $dn->delivery_number,
                'customer_name' => $dn->customer?->name ?? '-',
                'order_number' => $dn->salesOrder?->order_number ?? '-',
                'warehouse_name' => $dn->warehouse?->name ?? '-',
                'delivery_date' => $dn->delivery_date?->format('Y-m-d') ?? '-',
                'carrier' => $dn->carrier ?? '-',
                'tracking_number' => $dn->tracking_number ?? '-',
                'items_count' => $dn->items_count,
                'status' => $dn->status,
            ]);

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $rows,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'string', 'exists:customers,id'],
            'sales_order_id' => ['nullable', 'string', 'exists:sales_orders,id'],
            'warehouse_id' => ['nullable', 'string', 'exists:warehouses,id'],
            'delivery_date' => ['required', 'date'],
            'shipping_address' => ['required', 'string', 'max:255'],
            'carrier' => ['nullable', 'string', 'max:120'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'items_count' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $seq = DeliveryNote::withTrashed()->count() + 1;

        $dn = DeliveryNote::create([
            'customer_id' => $validated['customer_id'],
            'sales_order_id' => $validated['sales_order_id'] ?? null,
            'warehouse_id' => $validated['warehouse_id'] ?? null,
            'delivery_number' => sprintf('DN-%s-%05d', now()->format('Y'), $seq),
            'delivery_date' => $validated['delivery_date'],
            'shipping_address' => $validated['shipping_address'],
            'carrier' => $validated['carrier'] ?? 'FedEx Express',
            'tracking_number' => $validated['tracking_number'] ?? 'TRK-'.strtoupper(substr(md5((string) $seq), 0, 8)),
            'items_count' => (int) $validated['items_count'],
            'status' => DeliveryNote::STATUS_PREPARING,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json(['message' => 'Delivery note created successfully.', 'data' => $dn], 201);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:preparing,in_transit,delivered,cancelled'],
        ]);

        $dn = DeliveryNote::findOrFail($id);
        $dn->update([
            'status' => $validated['status'],
            'delivered_at' => $validated['status'] === DeliveryNote::STATUS_DELIVERED ? now() : $dn->delivered_at,
        ]);

        return response()->json(['message' => 'Delivery status updated successfully.']);
    }

    public function destroy(string $id): JsonResponse
    {
        DeliveryNote::findOrFail($id)->delete();

        return response()->json(['message' => 'Delivery note deleted successfully.']);
    }
}

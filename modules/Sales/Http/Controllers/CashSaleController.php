<?php

declare(strict_types=1);

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Inventory\Models\Product;
use Modules\Sales\Models\CashSale;
use Modules\Sales\Models\Customer;

class CashSaleController extends Controller
{
    public function index(): View
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $products = Product::where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'selling_price']);

        $stats = [
            'total_sales_count' => CashSale::where('status', CashSale::STATUS_COMPLETED)->count(),
            'total_revenue' => (int) CashSale::where('status', CashSale::STATUS_COMPLETED)->sum('total_amount'),
            'today_revenue' => (int) CashSale::where('status', CashSale::STATUS_COMPLETED)->whereDate('sale_date', today())->sum('total_amount'),
            'voided_count' => CashSale::where('status', CashSale::STATUS_VOIDED)->count(),
        ];

        return view('admin.sales.cash-sales', compact('customers', 'products', 'stats'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = CashSale::latest('sale_date');

        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search): void {
                $q->where('sale_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('item_description', 'like', "%{$search}%");
            });
        }

        $total = CashSale::count();
        $filtered = $query->count();
        $rows = $query->skip((int) $request->input('start', 0))
            ->take((int) $request->input('length', 25))
            ->get()
            ->map(fn (CashSale $cs): array => [
                'id' => $cs->id,
                'sale_number' => $cs->sale_number,
                'sale_date' => $cs->sale_date?->format('Y-m-d') ?? '-',
                'customer_name' => $cs->customer_name,
                'item_description' => $cs->item_description,
                'quantity' => $cs->quantity,
                'total_formatted' => '$'.number_format($cs->total_amount / 100, 2),
                'payment_method' => ucfirst($cs->payment_method),
                'status' => $cs->status,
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
            'customer_id' => ['nullable', 'string', 'exists:customers,id'],
            'customer_name' => ['required', 'string', 'max:160'],
            'product_id' => ['nullable', 'string', 'exists:products,id'],
            'item_description' => ['required', 'string', 'max:255'],
            'sale_date' => ['required', 'date'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_price' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,card,transfer'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $unitCents = (int) round(((float) $validated['unit_price']) * 100);
        $sub = $unitCents * (int) $validated['quantity'];
        $tax = (int) round($sub * 0.10);
        $seq = CashSale::withTrashed()->count() + 1;

        $sale = CashSale::create([
            'customer_id' => $validated['customer_id'] ?? null,
            'product_id' => $validated['product_id'] ?? null,
            'sale_number' => sprintf('CS-%s-%05d', now()->format('Y'), $seq),
            'sale_date' => $validated['sale_date'],
            'customer_name' => $validated['customer_name'],
            'item_description' => $validated['item_description'],
            'quantity' => (int) $validated['quantity'],
            'unit_price' => $unitCents,
            'tax_amount' => $tax,
            'total_amount' => $sub + $tax,
            'payment_method' => $validated['payment_method'],
            'status' => CashSale::STATUS_COMPLETED,
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return response()->json(['message' => 'Cash sale recorded successfully.', 'data' => $sale], 201);
    }

    public function void(string $id): JsonResponse
    {
        CashSale::findOrFail($id)->update(['status' => CashSale::STATUS_VOIDED]);

        return response()->json(['message' => 'Cash sale voided successfully.']);
    }

    public function destroy(string $id): JsonResponse
    {
        CashSale::findOrFail($id)->delete();

        return response()->json(['message' => 'Cash sale deleted successfully.']);
    }
}

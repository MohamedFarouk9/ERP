<?php

declare(strict_types=1);

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Inventory\Models\Warehouse;
use Modules\Sales\Models\Customer;
use Modules\Sales\Models\SalesOrder;
use Modules\Sales\Models\SalesQuote;

class SalesQuoteController extends Controller
{
    public function index(): View
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $stats = [
            'total_quotes' => SalesQuote::count(),
            'open_value' => (int) SalesQuote::whereIn('status', [SalesQuote::STATUS_DRAFT, SalesQuote::STATUS_SENT, SalesQuote::STATUS_ACCEPTED])->sum('total_amount'),
            'converted_count' => SalesQuote::where('status', SalesQuote::STATUS_CONVERTED)->count(),
            'accepted_count' => SalesQuote::where('status', SalesQuote::STATUS_ACCEPTED)->count(),
        ];

        return view('admin.sales.quotes', compact('customers', 'stats'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = SalesQuote::with('customer:id,name')->latest('quote_date');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search): void {
                $q->where('quote_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        $total = SalesQuote::count();
        $filtered = $query->count();
        $rows = $query->skip((int) $request->input('start', 0))
            ->take((int) $request->input('length', 25))
            ->get()
            ->map(fn (SalesQuote $q): array => [
                'id' => $q->id,
                'quote_number' => $q->quote_number,
                'customer_name' => $q->customer?->name ?? '-',
                'quote_date' => $q->quote_date?->format('Y-m-d') ?? '-',
                'valid_until' => $q->valid_until?->format('Y-m-d') ?? '-',
                'total_formatted' => '$'.number_format($q->total_amount / 100, 2),
                'status' => $q->status,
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
            'quote_date' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:quote_date'],
            'subtotal' => ['required', 'numeric', 'min:0.01'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $subCents = (int) round(((float) $validated['subtotal']) * 100);
        $taxRate = (float) ($validated['tax_rate'] ?? 10);
        $taxCents = (int) round($subCents * ($taxRate / 100));
        $totCents = $subCents + $taxCents;

        $count = SalesQuote::withTrashed()->count() + 1;

        $quote = SalesQuote::create([
            'customer_id' => $validated['customer_id'],
            'quote_number' => sprintf('QT-%s-%05d', now()->format('Y'), $count),
            'quote_date' => $validated['quote_date'],
            'valid_until' => $validated['valid_until'],
            'status' => SalesQuote::STATUS_SENT,
            'subtotal' => $subCents,
            'tax_amount' => $taxCents,
            'total_amount' => $totCents,
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return response()->json(['message' => 'Sales quote created successfully.', 'data' => $quote], 201);
    }

    public function convertToOrder(string $id): JsonResponse
    {
        $quote = SalesQuote::findOrFail($id);
        if ($quote->status === SalesQuote::STATUS_CONVERTED) {
            return response()->json(['message' => 'Quote has already been converted.'], 422);
        }

        $order = DB::transaction(function () use ($quote): SalesOrder {
            $wh = Warehouse::where('is_default', true)->first() ?? Warehouse::first();
            $seq = SalesOrder::withTrashed()->count() + 1;

            $order = SalesOrder::create([
                'customer_id' => $quote->customer_id,
                'warehouse_id' => $wh?->id,
                'order_number' => sprintf('SO-%s-%05d', now()->format('Y'), $seq),
                'order_date' => now()->toDateString(),
                'status' => SalesOrder::STATUS_CONFIRMED,
                'subtotal' => $quote->subtotal,
                'tax_amount' => $quote->tax_amount,
                'discount_amount' => 0,
                'total_amount' => $quote->total_amount,
                'currency_code' => 'USD',
                'notes' => 'Converted from '.$quote->quote_number,
                'confirmed_by' => auth()->id(),
                'confirmed_at' => now(),
            ]);

            $quote->update([
                'status' => SalesQuote::STATUS_CONVERTED,
                'converted_order_id' => $order->id,
            ]);

            return $order;
        });

        return response()->json(['message' => 'Quote converted to Sales Order successfully.', 'order_number' => $order->order_number]);
    }

    public function destroy(string $id): JsonResponse
    {
        SalesQuote::findOrFail($id)->delete();

        return response()->json(['message' => 'Sales quote deleted successfully.']);
    }
}

<?php

declare(strict_types=1);

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Sales\Models\Customer;
use Modules\Sales\Models\Invoice;
use Modules\Sales\Models\RecurringInvoice;

class RecurringInvoiceController extends Controller
{
    public function index(): View
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $stats = [
            'active_profiles' => RecurringInvoice::where('status', RecurringInvoice::STATUS_ACTIVE)->count(),
            'paused_profiles' => RecurringInvoice::where('status', RecurringInvoice::STATUS_PAUSED)->count(),
            'mrr_cents' => (int) RecurringInvoice::where('status', RecurringInvoice::STATUS_ACTIVE)->sum('total_amount'),
            'total_generated' => (int) RecurringInvoice::sum('occurrences_count'),
        ];

        return view('admin.sales.recurring-invoices', compact('customers', 'stats'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = RecurringInvoice::with('customer:id,name')->latest();

        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search): void {
                $q->where('profile_code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        $total = RecurringInvoice::count();
        $filtered = $query->count();
        $rows = $query->skip((int) $request->input('start', 0))
            ->take((int) $request->input('length', 25))
            ->get()
            ->map(fn (RecurringInvoice $r): array => [
                'id' => $r->id,
                'profile_code' => $r->profile_code,
                'title' => $r->title,
                'customer_name' => $r->customer?->name ?? '-',
                'frequency' => ucfirst($r->frequency),
                'next_run_date' => $r->next_run_date?->format('Y-m-d') ?? '-',
                'total_formatted' => '$'.number_format($r->total_amount / 100, 2),
                'occurrences_count' => $r->occurrences_count,
                'status' => $r->status,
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
            'title' => ['required', 'string', 'max:160'],
            'frequency' => ['required', 'in:weekly,monthly,quarterly,yearly'],
            'start_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $amtCents = (int) round(((float) $validated['amount']) * 100);
        $taxCents = (int) round($amtCents * (((float) ($validated['tax_rate'] ?? 10)) / 100));
        $seq = RecurringInvoice::withTrashed()->count() + 1;

        $profile = RecurringInvoice::create([
            'customer_id' => $validated['customer_id'],
            'profile_code' => sprintf('REC-%s-%04d', now()->format('Y'), $seq),
            'title' => $validated['title'],
            'frequency' => $validated['frequency'],
            'start_date' => $validated['start_date'],
            'next_run_date' => $validated['start_date'],
            'amount' => $amtCents,
            'tax_amount' => $taxCents,
            'total_amount' => $amtCents + $taxCents,
            'status' => RecurringInvoice::STATUS_ACTIVE,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json(['message' => 'Recurring invoice schedule created successfully.', 'data' => $profile], 201);
    }

    public function toggleStatus(string $id): JsonResponse
    {
        $profile = RecurringInvoice::findOrFail($id);
        $profile->update([
            'status' => $profile->status === RecurringInvoice::STATUS_ACTIVE
                ? RecurringInvoice::STATUS_PAUSED
                : RecurringInvoice::STATUS_ACTIVE,
        ]);

        return response()->json(['message' => 'Recurring invoice status updated successfully.']);
    }

    public function generateNow(string $id): JsonResponse
    {
        $profile = RecurringInvoice::findOrFail($id);

        $invoice = DB::transaction(function () use ($profile): Invoice {
            $seq = Invoice::withTrashed()->count() + 1;
            $invoice = Invoice::create([
                'customer_id' => $profile->customer_id,
                'invoice_number' => sprintf('INV-%s-%05d', now()->format('Y'), $seq),
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(15)->toDateString(),
                'status' => Invoice::STATUS_ISSUED,
                'subtotal' => $profile->amount,
                'tax_amount' => $profile->tax_amount,
                'total_amount' => $profile->total_amount,
                'amount_paid' => 0,
                'currency_code' => 'USD',
                'notes' => 'Auto-generated from recurring profile '.$profile->profile_code,
                'issued_by' => auth()->id(),
                'issued_at' => now(),
            ]);

            $next = match ($profile->frequency) {
                'weekly' => ($profile->next_run_date ?? now())->copy()->addWeek(),
                'quarterly' => ($profile->next_run_date ?? now())->copy()->addMonths(3),
                'yearly' => ($profile->next_run_date ?? now())->copy()->addYear(),
                default => ($profile->next_run_date ?? now())->copy()->addMonth(),
            };

            $profile->update([
                'next_run_date' => $next->toDateString(),
                'occurrences_count' => $profile->occurrences_count + 1,
            ]);

            return $invoice;
        });

        return response()->json(['message' => 'Invoice generated successfully.', 'invoice_number' => $invoice->invoice_number]);
    }

    public function destroy(string $id): JsonResponse
    {
        RecurringInvoice::findOrFail($id)->delete();

        return response()->json(['message' => 'Recurring invoice deleted successfully.']);
    }
}

<?php

declare(strict_types=1);

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Sales\Models\CreditNote;
use Modules\Sales\Models\Customer;
use Modules\Sales\Models\Invoice;

class CreditNoteController extends Controller
{
    public function index(): View
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $invoices = Invoice::with('customer:id,name')->latest('invoice_date')->take(50)->get(['id', 'customer_id', 'invoice_number', 'total_amount']);

        $stats = [
            'total_notes' => CreditNote::count(),
            'issued_amount' => (int) CreditNote::whereIn('status', [CreditNote::STATUS_ISSUED, CreditNote::STATUS_APPLIED])->sum('amount'),
            'applied_count' => CreditNote::where('status', CreditNote::STATUS_APPLIED)->count(),
            'open_count' => CreditNote::whereIn('status', [CreditNote::STATUS_DRAFT, CreditNote::STATUS_ISSUED])->count(),
        ];

        return view('admin.sales.credit-notes', compact('customers', 'invoices', 'stats'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = CreditNote::with(['customer:id,name', 'invoice:id,invoice_number'])->latest('issue_date');

        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search): void {
                $q->where('credit_note_number', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        $total = CreditNote::count();
        $filtered = $query->count();
        $rows = $query->skip((int) $request->input('start', 0))
            ->take((int) $request->input('length', 25))
            ->get()
            ->map(fn (CreditNote $cn): array => [
                'id' => $cn->id,
                'credit_note_number' => $cn->credit_note_number,
                'customer_name' => $cn->customer?->name ?? '-',
                'invoice_number' => $cn->invoice?->invoice_number ?? '-',
                'issue_date' => $cn->issue_date?->format('Y-m-d') ?? '-',
                'amount_formatted' => '$'.number_format($cn->amount / 100, 2),
                'reason' => $cn->reason,
                'status' => $cn->status,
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
            'invoice_id' => ['nullable', 'string', 'exists:invoices,id'],
            'issue_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $seq = CreditNote::withTrashed()->count() + 1;

        $note = CreditNote::create([
            'customer_id' => $validated['customer_id'],
            'invoice_id' => $validated['invoice_id'] ?? null,
            'credit_note_number' => sprintf('CN-%s-%05d', now()->format('Y'), $seq),
            'issue_date' => $validated['issue_date'],
            'amount' => (int) round(((float) $validated['amount']) * 100),
            'reason' => $validated['reason'],
            'status' => CreditNote::STATUS_ISSUED,
            'notes' => $validated['notes'] ?? null,
            'issued_by' => auth()->id(),
        ]);

        return response()->json(['message' => 'Credit note issued successfully.', 'data' => $note], 201);
    }

    public function apply(string $id): JsonResponse
    {
        $cn = CreditNote::findOrFail($id);
        if ($cn->status === CreditNote::STATUS_APPLIED) {
            return response()->json(['message' => 'Credit note already applied.'], 422);
        }

        DB::transaction(function () use ($cn): void {
            if ($cn->invoice_id && $cn->invoice) {
                $newPaid = min($cn->invoice->total_amount, $cn->invoice->amount_paid + $cn->amount);
                $cn->invoice->update([
                    'amount_paid' => $newPaid,
                    'status' => $newPaid >= $cn->invoice->total_amount ? Invoice::STATUS_PAID : $cn->invoice->status,
                ]);
            }
            $cn->update(['status' => CreditNote::STATUS_APPLIED]);
        });

        return response()->json(['message' => 'Credit note applied successfully.']);
    }

    public function destroy(string $id): JsonResponse
    {
        CreditNote::findOrFail($id)->delete();

        return response()->json(['message' => 'Credit note deleted successfully.']);
    }
}

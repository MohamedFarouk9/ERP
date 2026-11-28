<?php

declare(strict_types=1);

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Sales\Models\InvoiceTemplate;

class InvoiceTemplateController extends Controller
{
    public function index(): View
    {
        $templates = InvoiceTemplate::orderByDesc('is_default')->latest()->get();

        return view('admin.sales.invoice-templates', compact('templates'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'layout_style' => ['required', 'in:modern,classic,minimal,corporate'],
            'primary_color' => ['required', 'string', 'max:20'],
            'header_text' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:255'],
            'terms_and_conditions' => ['nullable', 'string', 'max:2000'],
            'show_logo' => ['boolean'],
            'show_tax_number' => ['boolean'],
            'is_default' => ['boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            InvoiceTemplate::query()->update(['is_default' => false]);
        }

        $tpl = InvoiceTemplate::create([
            'name' => $validated['name'],
            'layout_style' => $validated['layout_style'],
            'primary_color' => $validated['primary_color'],
            'header_text' => $validated['header_text'] ?? null,
            'footer_text' => $validated['footer_text'] ?? null,
            'terms_and_conditions' => $validated['terms_and_conditions'] ?? null,
            'show_logo' => $request->boolean('show_logo', true),
            'show_tax_number' => $request->boolean('show_tax_number', true),
            'is_default' => $request->boolean('is_default', false),
        ]);

        return response()->json(['message' => 'Invoice template saved successfully.', 'data' => $tpl], 201);
    }

    public function setDefault(string $id): JsonResponse
    {
        InvoiceTemplate::query()->update(['is_default' => false]);
        InvoiceTemplate::findOrFail($id)->update(['is_default' => true]);

        return response()->json(['message' => 'Default invoice template updated successfully.']);
    }

    public function destroy(string $id): JsonResponse
    {
        InvoiceTemplate::findOrFail($id)->delete();

        return response()->json(['message' => 'Invoice template deleted successfully.']);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\PayItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PayItemController extends Controller
{
    public function index(): View
    {
        return view('payroll.items', ['items' => PayItem::withCount('links')->orderBy('sort_order')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        PayItem::create($this->validated($request) + ['sort_order' => (int) PayItem::max('sort_order') + 1, 'active' => true]);

        return back()->with('success', 'Pay item added.');
    }

    public function update(Request $request, PayItem $item): RedirectResponse
    {
        $item->update($this->validated($request, $item));

        return back()->with('success', 'Pay item updated.');
    }

    public function toggle(PayItem $item): RedirectResponse
    {
        $item->update(['active' => ! $item->active]);

        return back()->with('success', $item->active ? 'Pay item is active again.' : 'Pay item switched off. It is left out of new payslips.');
    }

    private function validated(Request $request, ?PayItem $item = null): array
    {
        $d = $request->validate([
            'name'     => ['required', 'string', 'max:100', Rule::unique('pay_items', 'name')->ignore($item?->id)],
            'type'     => ['required', 'in:earning,deduction'],
            'taxable'  => ['nullable', 'boolean'],
            'remit_to' => ['nullable', 'string', 'max:100'],
        ], ['name.unique' => 'A pay item with that name already exists.']);

        return [
            'name' => trim($d['name']), 'type' => $d['type'],
            'taxable' => $d['type'] === 'earning' ? $request->boolean('taxable') : false,
            'remit_to' => $d['type'] === 'deduction' && filled($d['remit_to'] ?? null) ? trim($d['remit_to']) : null,
        ];
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function index(Request $request): View
    {
        $vendors = Vendor::query()
            ->withCount(['expenses as expense_count' => fn ($q) => $q->whereNotIn('status', ['void', 'rejected'])])
            ->withSum(['expenses as total_paid' => fn ($q) => $q->where('status', 'paid')], 'amount')
            ->when($request->input('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")->orWhere('contact_person', 'like', "%{$s}%")))
            ->when($request->input('show') !== 'all', fn ($q) => $q->where('active', true))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('vendors.index', ['vendors' => $vendors, 'canManage' => $request->user()->hasAnyRole(['admin', 'bursar'])]);
    }

    public function show(Request $request, Vendor $vendor): View
    {
        return view('vendors.show', [
            'vendor'    => $vendor,
            'expenses'  => $vendor->expenses()->with('category')->orderByDesc('expense_date')->paginate(20),
            'paid'      => round((float) $vendor->expenses()->where('status', 'paid')->sum('amount'), 2),
            'owed'      => round((float) $vendor->expenses()->where('status', 'approved')->sum('amount'), 2),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $vendor = Vendor::create($this->validated($request) + ['active' => true]);

        return back()->with('success', "{$vendor->name} added.");
    }

    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        $vendor->update($this->validated($request, $vendor));

        return back()->with('success', 'Vendor updated.');
    }

    public function toggle(Vendor $vendor): RedirectResponse
    {
        $vendor->update(['active' => ! $vendor->active]);

        return back()->with('success', $vendor->active ? 'Vendor is active again.' : 'Vendor hidden from new expenses. Its history is kept.');
    }

    private function validated(Request $request, ?Vendor $vendor = null): array
    {
        return $request->validate([
            'name'           => ['required', 'string', 'max:150', Rule::unique('vendors', 'name')->ignore($vendor?->id)],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone'          => ['nullable', 'string', 'max:30'],
            'email'          => ['nullable', 'email', 'max:150'],
            'pay_details'    => ['nullable', 'string', 'max:200'],
            'notes'          => ['nullable', 'string', 'max:2000'],
        ], ['name.unique' => 'A vendor with that name already exists.']);
    }
}
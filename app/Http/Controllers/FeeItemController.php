<?php

namespace App\Http\Controllers;

use App\Models\FeeItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeeItemController extends Controller
{
    public function index(): View
    {
        return view('fees.items', [
            'items' => FeeItem::withCount('structureItems')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100', 'unique:fee_items,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        FeeItem::create($data + ['is_active' => true]);

        return redirect()->route('fee-items.index')->with('success', 'Fee item added.');
    }

    public function update(Request $request, FeeItem $feeItem): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100', Rule::unique('fee_items', 'name')->ignore($feeItem->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $feeItem->update($data);

        return redirect()->route('fee-items.index')->with('success', 'Fee item updated.');
    }

    public function destroy(FeeItem $feeItem): RedirectResponse
    {
        if ($feeItem->structureItems()->exists()) {
            return redirect()->route('fee-items.index')
                ->with('error', "{$feeItem->name} is used in a fee structure. Mark it inactive instead of deleting it.");
        }

        $feeItem->delete();

        return redirect()->route('fee-items.index')->with('success', 'Fee item deleted.');
    }

    /**
     * Load a typical set of school fee items (only when none exist yet).
     */
    public function defaults(): RedirectResponse
    {
        if (FeeItem::exists()) {
            return redirect()->route('fee-items.index')
                ->with('error', 'Fee items already exist. Edit them or add new ones below.');
        }

        $items = [
            ['Tuition', 'Teaching and learning costs'],
            ['Admission / Interview', 'One-off fee on joining the school'],
            ['Lunch / Meals', 'School feeding programme'],
            ['Transport', 'School bus service'],
            ['Boarding', 'Accommodation and boarding services'],
            ['Activity / Games', 'Clubs, sports and co-curricular activities'],
            ['Examination Fee', 'Assessments and exam materials'],
            ['Uniform', 'School uniform and sportswear'],
        ];

        foreach ($items as [$name, $description]) {
            FeeItem::create(['name' => $name, 'description' => $description, 'is_active' => true]);
        }

        return redirect()->route('fee-items.index')
            ->with('success', 'Common fee items loaded. Rename, add or deactivate them as needed.');
    }
}
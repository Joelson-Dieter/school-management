<?php

namespace App\Http\Controllers;

use App\Models\IncomeSource;
use App\Support\OtherIncome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IncomeSourceController extends Controller
{
    public function index(): View
    {
        return view('income.sources', [
            'sources' => IncomeSource::withCount('incomes')->orderBy('sort_order')->get()->groupBy('group'),
            'groups'  => IncomeSource::distinct()->orderBy('group')->pluck('group'),
            'kinds'   => OtherIncome::KINDS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        IncomeSource::create($this->validated($request) + ['sort_order' => (int) IncomeSource::max('sort_order') + 1, 'active' => true]);

        return back()->with('success', 'Income source added.');
    }

    public function update(Request $request, IncomeSource $source): RedirectResponse
    {
        $source->update($this->validated($request, $source));

        return back()->with('success', 'Income source updated.');
    }

    public function toggle(IncomeSource $source): RedirectResponse
    {
        $source->update(['active' => ! $source->active]);

        return back()->with('success', $source->active ? 'Source is active again.' : 'Source hidden from new records. Its history is kept.');
    }

    private function validated(Request $request, ?IncomeSource $source = null): array
    {
        return $request->validate([
            'name'  => ['required', 'string', 'max:100', Rule::unique('income_sources', 'name')->ignore($source?->id)],
            'group' => ['required', 'string', 'max:60'],
            'kind'  => ['required', Rule::in(array_keys(OtherIncome::KINDS))],
        ], ['name.unique' => 'A source with that name already exists.']);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseCategoryController extends Controller
{
    public function index(): View
    {
        return view('expenses.categories', [
            'categories' => ExpenseCategory::withCount('expenses')->orderBy('sort_order')->get()->groupBy('group'),
            'groups'     => ExpenseCategory::distinct()->orderBy('group')->pluck('group'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        ExpenseCategory::create($data + ['sort_order' => (int) ExpenseCategory::max('sort_order') + 1, 'active' => true]);

        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, ExpenseCategory $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return back()->with('success', 'Category updated.');
    }

    public function toggle(ExpenseCategory $category): RedirectResponse
    {
        $category->update(['active' => ! $category->active]);

        return back()->with('success', $category->active ? 'Category is active again.' : 'Category hidden from new expenses. Its history is kept.');
    }

    private function validated(Request $request, ?ExpenseCategory $category = null): array
    {
        return $request->validate([
            'name'  => ['required', 'string', 'max:100', Rule::unique('expense_categories', 'name')->ignore($category?->id)],
            'group' => ['required', 'string', 'max:60'],
            'kind'  => ['required', 'in:operating,capital'],
        ], ['name.unique' => 'A category with that name already exists.']);
    }
}
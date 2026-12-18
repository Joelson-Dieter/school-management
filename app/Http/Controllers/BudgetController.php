<?php

namespace App\Http\Controllers;

use App\Models\ExpenseBudget;
use App\Models\ExpenseCategory;
use App\Support\FeeBilling;
use App\Support\Finance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(Request $request): View
    {
        [, $default] = FeeBilling::defaultPeriod();

        $year = max(2020, min(2100, (int) $request->input('year', $default)));

        $amounts = [];

        foreach (ExpenseBudget::where('year', $year)->get() as $b) {
            $amounts[$b->expense_category_id][$b->term] = (float) $b->amount;
        }

        $categories = ExpenseCategory::where(function ($q) use ($year) {
            $q->where('active', true)->orWhereHas('budgets', fn ($b) => $b->where('year', $year)->where('amount', '>', 0));
        })->orderBy('sort_order')->get()->groupBy('group');

        return view('expenses.budgets', [
            'year'       => $year,
            'categories' => $categories,
            'amounts'    => $amounts,
            'spend'      => Finance::spendByCategory($year),
            'canEdit'    => $request->user()->hasAnyRole(['admin', 'bursar']),
            'hasLast'    => ExpenseBudget::where('year', $year - 1)->where('amount', '>', 0)->exists(),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year'       => ['required', 'integer', 'between:2020,2100'],
            'budget'     => ['nullable', 'array'],
            'budget.*.*' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
        ]);

        $valid = ExpenseCategory::pluck('id')->all();

        DB::transaction(function () use ($data, $valid) {
            foreach ((array) ($data['budget'] ?? []) as $categoryId => $terms) {
                if (! in_array((int) $categoryId, $valid, true)) {
                    continue;
                }

                foreach ($terms as $term => $amount) {
                    if (! in_array((int) $term, [1, 2, 3], true)) {
                        continue;
                    }

                    $keys = ['year' => (int) $data['year'], 'term' => (int) $term, 'expense_category_id' => (int) $categoryId];

                    if ($amount === null || $amount === '' || (float) $amount <= 0) {
                        ExpenseBudget::where($keys)->delete();
                    } else {
                        ExpenseBudget::updateOrCreate($keys, ['amount' => round((float) $amount, 2)]);
                    }
                }
            }
        });

        return redirect()->route('budgets.index', ['year' => $data['year']])->with('success', 'Budget saved.');
    }

    public function copy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year'     => ['required', 'integer', 'between:2021,2100'],
            'increase' => ['nullable', 'numeric', 'between:-50,200'],
        ]);

        $factor = 1 + (float) ($data['increase'] ?? 0) / 100;
        $copied = 0;

        foreach (ExpenseBudget::where('year', $data['year'] - 1)->where('amount', '>', 0)->get() as $b) {
            $row = ExpenseBudget::firstOrNew(['year' => $data['year'], 'term' => $b->term, 'expense_category_id' => $b->expense_category_id]);

            // Never overwrite a figure that has already been entered
            if (! $row->exists || (float) $row->amount <= 0) {
                $row->amount = round((float) $b->amount * $factor, 2);
                $row->save();
                $copied++;
            }
        }

        return redirect()->route('budgets.index', ['year' => $data['year']])
            ->with($copied ? 'success' : 'error', $copied ? "Copied {$copied} budget figures from " . ($data['year'] - 1) . '.' : 'Nothing to copy. Last year has no budget, or this year is already filled in.');
    }
}
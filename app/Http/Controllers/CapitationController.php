<?php

namespace App\Http\Controllers;

use App\Models\CapitationRate;
use App\Models\Income;
use App\Models\IncomeSource;
use App\Support\LessonKit;
use App\Support\OtherIncome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CapitationController extends Controller
{
    /**
     * Set the per-learner amount for a term.
     */
    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year'     => ['required', 'integer', 'between:2020,2100'],
            'term'     => ['required', 'integer', 'between:1,3'],
            'rate'     => ['required', 'numeric', 'min:0', 'max:1000000'],
            'learners' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'note'     => ['nullable', 'string', 'max:200'],
        ]);

        CapitationRate::updateOrCreate(
            ['year' => $data['year'], 'term' => $data['term']],
            ['rate' => round((float) $data['rate'], 2), 'learners' => $data['learners'] ?? null, 'note' => $data['note'] ?? null, 'updated_by' => $request->user()->id]
        );

        return back()->with('success', 'Capitation rate saved. Take the amount from the Ministry\'s circular or your disbursement notice.');
    }

    /**
     * Record the term's expected capitation as an income waiting to arrive.
     */
    public function expect(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2020,2100'],
            'term' => ['required', 'integer', 'between:1,3'],
        ]);

        $cap = OtherIncome::capitation((int) $data['term'], (int) $data['year']);

        if (! $cap['rate'] || $cap['expected'] <= 0) {
            return back()->with('error', 'Set the capitation rate for this term first.');
        }

        if ($cap['booked'] > 0) {
            return back()->with('error', 'Capitation for Term ' . $data['term'] . ' is already recorded (KES ' . number_format($cap['booked'], 2) . '). Edit that record, or add the money received to it.');
        }

        $source = IncomeSource::where('kind', 'capitation')->where('active', true)->orderBy('sort_order')->first();

        if (! $source) {
            return back()->with('error', 'There is no active capitation income source. Add one under Income Sources.');
        }

        $date = today();

        $income = Income::create([
            'income_source_id' => $source->id, 'payer_name' => 'Ministry of Education', 'title' => 'Capitation, Term ' . $data['term'] . ' ' . $data['year'],
            'description' => $cap['learners'] . ' learners at KES ' . number_format((float) $cap['rate']->rate, 2) . ' each.',
            'income_date' => $date, 'term' => (int) $data['term'], 'year' => (int) $data['year'], 'amount' => $cap['expected'],
            'status' => 'expected', 'created_by' => $request->user()->id,
        ]);

        $income->update(['number' => OtherIncome::number($income)]);

        return redirect()->route('income.show', $income)->with('success', "Recorded {$income->number}. When the money arrives, record it here.");
    }
}
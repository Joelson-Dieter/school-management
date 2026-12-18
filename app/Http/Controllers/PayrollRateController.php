<?php

namespace App\Http\Controllers;

use App\Models\PayrollRateSet;
use App\Support\Payroll\Rates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class PayrollRateController extends Controller
{
    public function index(): View
    {
        $sets = PayrollRateSet::orderByDesc('effective_from')->get();

        return view('payroll.rates', ['sets' => $sets, 'current' => PayrollRateSet::forMonth(now()->year, now()->month) ?? $sets->first(), 'isAdmin' => auth()->user()->hasRole('admin')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'name'           => ['required', 'string', 'max:150'],
            'effective_from' => ['required', 'date', 'unique:payroll_rate_sets,effective_from'],
            'source_note'    => ['nullable', 'string', 'max:300'],
            'bands'          => ['required', 'array', 'size:5'],
            'bands.*.width'  => ['nullable', 'numeric', 'min:1'],
            'bands.*.rate'   => ['required', 'numeric', 'min:0', 'max:100'],
            'personal_relief' => ['required', 'numeric', 'min:0'], 'insurance_rate' => ['required', 'numeric', 'min:0', 'max:100'], 'insurance_cap' => ['required', 'numeric', 'min:0'],
            'nssf_rate' => ['required', 'numeric', 'min:0', 'max:100'], 'nssf_lel' => ['required', 'numeric', 'min:0'], 'nssf_uel' => ['required', 'numeric', 'gt:nssf_lel'],
            'shif_rate' => ['required', 'numeric', 'min:0', 'max:100'], 'shif_min' => ['required', 'numeric', 'min:0'],
            'ahl_employee' => ['required', 'numeric', 'min:0', 'max:100'], 'ahl_employer' => ['required', 'numeric', 'min:0', 'max:100'],
            'nita' => ['required', 'numeric', 'min:0'],
            'retirement_cap' => ['required', 'numeric', 'min:0'], 'retirement_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'mortgage_cap' => ['required', 'numeric', 'min:0'], 'prmf_cap' => ['required', 'numeric', 'min:0'], 'disability_exempt' => ['required', 'numeric', 'min:0'],
            'due'            => ['required', 'array'], 'due.*' => ['required', 'integer', 'between:1,28'],
        ], ['effective_from.unique' => 'A set of rates already starts on that date.', 'nssf_uel.gt' => 'The NSSF upper limit must be above the lower limit.']);

        $bands = array_values($d['bands']);

        foreach ($bands as $i => $b) {
            $last = $i === count($bands) - 1;

            if ($last && ($b['width'] ?? '') !== '' && $b['width'] !== null) {
                throw ValidationException::withMessages(['bands' => 'The last band must have no width: it covers everything above the others.']);
            }

            if (! $last && (($b['width'] ?? '') === '' || $b['width'] === null)) {
                throw ValidationException::withMessages(['bands' => 'Every band except the last needs a width.']);
            }
        }

        PayrollRateSet::create([
            'name' => $d['name'], 'effective_from' => $d['effective_from'], 'source_note' => $d['source_note'] ?? null,
            'params' => Rates::fromForm($d), 'created_by' => $request->user()->id,
        ]);

        return redirect()->route('payroll.rates')->with('success', 'New rates saved. They apply to payroll months starting on or after ' . \Carbon\Carbon::parse($d['effective_from'])->format('d M Y') . '. Run the self-test to check them.');
    }
}
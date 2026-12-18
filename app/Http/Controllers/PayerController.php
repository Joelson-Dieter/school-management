<?php

namespace App\Http\Controllers;

use App\Models\IncomePayer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PayerController extends Controller
{
    public function index(Request $request): View
    {
        $payers = IncomePayer::query()
            ->when($request->input('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('contact_person', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->when($request->input('show') !== 'all', fn ($q) => $q->where('active', true))
            ->orderBy('name')->paginate(25)->withQueryString();

        $totals = DB::table('income_receipts as r')->join('incomes as i', 'i.id', '=', 'r.income_id')
            ->where('r.status', 'valid')->whereIn('i.income_payer_id', $payers->pluck('id'))
            ->selectRaw('i.income_payer_id as pid, sum(r.amount) as total')->groupBy('i.income_payer_id')->pluck('total', 'pid');

        return view('payers.index', ['payers' => $payers, 'totals' => $totals, 'types' => IncomePayer::TYPES, 'canManage' => $request->user()->hasAnyRole(['admin', 'bursar'])]);
    }

    public function show(Request $request, IncomePayer $payer): View
    {
        $incomes = $payer->incomes()->with('source')
            ->withSum(['receipts as received' => fn ($q) => $q->where('status', 'valid')], 'amount')
            ->orderByDesc('income_date')->paginate(20);

        return view('payers.show', [
            'payer'     => $payer,
            'incomes'   => $incomes,
            'received'  => round((float) DB::table('income_receipts as r')->join('incomes as i', 'i.id', '=', 'r.income_id')->where('r.status', 'valid')->where('i.income_payer_id', $payer->id)->sum('r.amount'), 2),
            'types'     => IncomePayer::TYPES,
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $payer = IncomePayer::create($this->validated($request) + ['active' => true]);

        return back()->with('success', "{$payer->name} added.");
    }

    public function update(Request $request, IncomePayer $payer): RedirectResponse
    {
        $payer->update($this->validated($request, $payer));

        return back()->with('success', 'Details updated.');
    }

    public function toggle(IncomePayer $payer): RedirectResponse
    {
        $payer->update(['active' => ! $payer->active]);

        return back()->with('success', $payer->active ? 'Shown again.' : 'Hidden from new records. Their history is kept.');
    }

    private function validated(Request $request, ?IncomePayer $payer = null): array
    {
        return $request->validate([
            'name'           => ['required', 'string', 'max:150', Rule::unique('income_payers', 'name')->ignore($payer?->id)],
            'type'           => ['required', Rule::in(array_keys(IncomePayer::TYPES))],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone'          => ['nullable', 'string', 'max:30'],
            'email'          => ['nullable', 'email', 'max:150'],
            'notes'          => ['nullable', 'string', 'max:2000'],
        ], ['name.unique' => 'Someone with that name already exists.']);
    }
}
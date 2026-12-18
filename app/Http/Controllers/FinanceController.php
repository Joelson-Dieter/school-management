<?php

namespace App\Http\Controllers;

use App\Models\AccountTransfer;
use App\Models\FinanceAccount;
use App\Support\FeeBilling;
use App\Support\Finance;
use App\Support\FinanceReport;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function overview(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $term = max(1, min(3, (int) $request->input('term', $term)));
        $year = max(2020, min(2100, (int) $request->input('year', $year)));

        return view('finance.overview', [
            'r'     => FinanceReport::overview($term, $year),
            'prev'  => $term > 1 ? [$term - 1, $year] : [3, $year - 1],
            'next'  => $term < 3 ? [$term + 1, $year] : [1, $year + 1],
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function cashbook(Request $request): View
    {
        $account = array_key_exists((string) $request->input('account'), Finance::ACCOUNTS) ? $request->input('account') : 'cash';

        try {
            $from = $request->filled('from') ? Carbon::parse($request->input('from')) : today()->startOfMonth();
            $to   = $request->filled('to') ? Carbon::parse($request->input('to')) : today();
        } catch (\Throwable) {
            $from = today()->startOfMonth();
            $to   = today();
        }

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        return view('finance.cashbook', [
            'account'   => $account,
            'from'      => $from,
            'to'        => $to,
            'ledger'    => Finance::ledger($account, $from, $to),
            'balances'  => Finance::balances(),
            'accounts'  => FinanceAccount::all()->keyBy('method'),
            'transfers' => AccountTransfer::orderByDesc('transfer_date')->orderByDesc('id')->limit(15)->get(),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function saveAccounts(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'opening'      => ['required', 'array'],
            'opening.*'    => ['nullable', 'numeric', 'min:-100000000', 'max:100000000'],
            'opening_date' => ['nullable', 'array'],
            'opening_date.*' => ['nullable', 'date'],
        ]);

        foreach (array_keys(Finance::ACCOUNTS) as $key) {
            FinanceAccount::where('method', $key)->first()?->update([
                'opening_balance' => round((float) ($data['opening'][$key] ?? 0), 2),
                'opening_date'    => $data['opening_date'][$key] ?? null,
            ]);
        }

        return back()->with('success', 'Opening balances saved.');
    }

    public function transfer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_method'   => ['required', Rule::in(array_keys(Finance::ACCOUNTS))],
            'to_method'     => ['required', Rule::in(array_keys(Finance::ACCOUNTS)), 'different:from_method'],
            'amount'        => ['required', 'numeric', 'min:1', 'max:100000000'],
            'transfer_date' => ['required', 'date', 'before_or_equal:today'],
            'reference'     => ['nullable', 'string', 'max:40'],
            'note'          => ['nullable', 'string', 'max:200'],
        ], ['to_method.different' => 'Choose two different accounts.']);

        AccountTransfer::create($data + ['created_by' => $request->user()->id]);

        return back()->with('success', 'Transfer recorded.');
    }

    public function deleteTransfer(AccountTransfer $transfer): RedirectResponse
    {
        $transfer->delete();

        return back()->with('success', 'Transfer removed.');
    }

    public function smsImport(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month'  => ['required', 'date_format:Y-m'],
            'method' => ['required', Rule::in(array_keys(Finance::METHODS))],
        ]);

        $result = Finance::importSms($data['month'], $data['method'], $request->user()->id);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
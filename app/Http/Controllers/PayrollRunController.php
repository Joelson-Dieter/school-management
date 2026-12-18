<?php

namespace App\Http\Controllers;

use App\Models\PayrollRateSet;
use App\Models\PayrollRun;
use App\Support\Audit;
use App\Support\Finance;
use App\Support\LearnerCsv;
use App\Support\Payroll\Payroll;
use App\Support\Payroll\PayrollExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollRunController extends Controller
{
    public function index(Request $request): View
    {
        $now = now();

        return view('payroll.runs.index', [
            'runs'      => PayrollRun::with('preparer')->orderByDesc('year')->orderByDesc('month')->paginate(12),
            'year'      => $now->year,
            'month'     => $now->month,
            'rates'     => PayrollRateSet::forMonth($now->year, $now->month),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['year' => ['required', 'integer', 'between:2024,2100'], 'month' => ['required', 'integer', 'between:1,12']]);

        try {
            $run = Payroll::start((int) $data['year'], (int) $data['month'], $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('payroll.show', $run)->with('success', 'Payroll started for ' . $run->label() . '. Check each payslip, add any adjustments, then submit it for approval.');
    }

    public function show(Request $request, PayrollRun $run): View
    {
        $run->load(['rateSet', 'preparer', 'approver', 'payer']);

        $user = $request->user();

        return view('payroll.runs.show', [
            'run'        => $run,
            'slips'      => $run->payslips()->orderBy('employee_name')->get(),
            'expenses'   => Payroll::expenses($run),
            'checks'     => $run->status === 'draft' || $run->status === 'submitted' ? Payroll::checks($run) : [],
            'methods'    => Finance::METHODS,
            'types'      => PayrollExport::TYPES,
            'canManage'  => $user->hasAnyRole(['admin', 'bursar']),
            'canApprove' => $user->hasAnyRole(['admin', 'headteacher']) && ((int) $run->prepared_by !== (int) $user->id || $user->hasRole('admin')),
            'isAdmin'    => $user->hasRole('admin'),
            'dueDays'    => $run->rateSet->params['due_days'] ?? [],
        ]);
    }

    public function recalculate(PayrollRun $run): RedirectResponse
    {
        try {
            Payroll::recalculate($run);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Recalculated from the current employee details and rates. Your adjustments were kept.');
    }

    public function submit(Request $request, PayrollRun $run): RedirectResponse
    {
        try {
            Payroll::submit($run, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Submitted to the headteacher for approval. Nothing is paid or posted until it is approved.');
    }

    public function approve(Request $request, PayrollRun $run): RedirectResponse
    {
        $user = $request->user();

        if ((int) $run->prepared_by === (int) $user->id && ! $user->hasRole('admin')) {
            return back()->with('error', 'Someone else must approve a payroll you prepared.');
        }

        try {
            Payroll::approve($run, $user, trim((string) $request->input('note', '')) ?: null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Approved. The salary and statutory payments have been added to Expenses, and the bursar can now pay the salaries.');
    }

    public function reject(Request $request, PayrollRun $run): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:300']], ['note.required' => 'Tell the bursar what to correct.']);

        try {
            Payroll::reject($run, $request->user(), $data['note']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Returned to the bursar with your comment.');
    }

    public function pay(Request $request, PayrollRun $run): RedirectResponse
    {
        $data = $request->validate([
            'method'    => ['required', Rule::in(array_keys(Finance::METHODS))],
            'paid_on'   => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:40'],
        ]);

        try {
            Payroll::pay($run, $data, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Salaries marked as paid. Staff with a login can now see their payslips. Pay PAYE, NSSF, SHIF and the levy from Expenses by their due dates.');
    }

    public function reopen(Request $request, PayrollRun $run): RedirectResponse
    {
        $user = $request->user();

        if ($run->status === 'approved' && ! $user->hasRole('admin')) {
            return back()->with('error', 'Only an administrator can reopen an approved payroll.');
        }

        $data = $request->validate(['reason' => ['required', 'string', 'max:300']], ['reason.required' => 'Say why it is being reopened.']);

        try {
            Payroll::reopen($run, $user, $data['reason']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Reopened as a draft. Any expenses it created were voided.');
    }

    public function schedule(PayrollRun $run, string $type): StreamedResponse
    {
        abort_unless(array_key_exists($type, PayrollExport::TYPES), 404);

        [$file, $header, $rows] = PayrollExport::schedule($run, $type);

        Audit::note('export', 'Exported the ' . PayrollExport::TYPES[$type] . ' for ' . $run->label());

        return response()->streamDownload(function () use ($header, $rows) {
            $handle = fopen('php://output', 'w');
            LearnerCsv::write($handle, $header, $rows);
            fclose($handle);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
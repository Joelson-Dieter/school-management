<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Payslip;
use App\Models\PayslipLine;
use App\Support\Payroll\Payroll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PayslipController extends Controller
{
    /** A payslip as the bursar, headteacher or administrator sees it */
    public function show(Request $request, Payslip $payslip): View
    {
        return $this->render($payslip, false, $request->user()->hasAnyRole(['admin', 'bursar']));
    }

    /** One-off earning or deduction on a draft payslip */
    public function adjust(Request $request, Payslip $payslip): RedirectResponse
    {
        $data = $request->validate([
            'type'   => ['required', 'in:earning,reimbursement,deduction'],
            'label'  => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:100000000'],
        ]);

        $payslip->lines()->create([
            'kind'    => $data['type'] === 'deduction' ? 'deduction' : 'earning',
            'label'   => trim($data['label']),
            'amount'  => round((float) $data['amount'], 2),
            'taxable' => $data['type'] === 'earning',
            'source'  => 'adjustment',
        ]);

        return $this->refreshed($payslip, 'Adjustment added and the payslip recalculated.');
    }

    public function removeAdjustment(Payslip $payslip, PayslipLine $line): RedirectResponse
    {
        abort_unless((int) $line->payslip_id === (int) $payslip->id && $line->source === 'adjustment', 404);

        $line->delete();

        return $this->refreshed($payslip, 'Adjustment removed.');
    }

    /** Pay for fewer days than the calendar says (unpaid leave, for example) */
    public function days(Request $request, Payslip $payslip): RedirectResponse
    {
        $data = $request->validate(['days' => ['nullable', 'integer', 'min:0', 'max:31']]);

        $payslip->update(['days_override' => $data['days'] ?? null]);

        return $this->refreshed($payslip, 'Days worked updated and the payslip recalculated.');
    }

    /* ---- Staff with a login see their own payslips ---- */

    public function mine(Request $request): View
    {
        $employee = Employee::where('user_id', $request->user()->id)->first();

        $slips = $employee
            ? $employee->payslips()->with('run')->whereHas('run', fn ($q) => $q->where('status', 'paid'))->get()
                ->sortByDesc(fn ($s) => $s->run->year * 100 + $s->run->month)->values()
            : collect();

        return view('payroll.mine', ['employee' => $employee, 'slips' => $slips]);
    }

    public function mineShow(Request $request, Payslip $payslip): View
    {
        $employee = Employee::where('user_id', $request->user()->id)->first();

        abort_unless($employee && (int) $payslip->employee_id === (int) $employee->id && $payslip->run()->value('status') === 'paid', 403);

        return $this->render($payslip, true, false);
    }

    /* ---------------------------------------------------------------- */

    private function render(Payslip $payslip, bool $mine, bool $canAdjust): View
    {
        $payslip->load(['run.rateSet', 'employee', 'lines']);

        return view('payroll.payslip', [
            'slip'      => $payslip,
            'run'       => $payslip->run,
            'employee'  => $payslip->employee,
            'earnings'  => $payslip->lines->where('kind', 'earning')->values(),
            'deductions' => $payslip->lines->where('kind', 'deduction')->values(),
            'mine'      => $mine,
            'canAdjust' => $canAdjust && $payslip->run->status === 'draft',
        ]);
    }

    private function refreshed(Payslip $payslip, string $message): RedirectResponse
    {
        try {
            Payroll::refresh($payslip->fresh());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }
}
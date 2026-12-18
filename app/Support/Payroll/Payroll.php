<?php

namespace App\Support\Payroll;

use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PayrollRateSet;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\PayslipLine;
use App\Models\User;
use App\Support\ExpenseNotices;
use App\Support\Finance;
use App\Support\LessonKit;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Payroll
{
    /* ================================================================
     |  Building a run
     * ================================================================ */

    public static function start(int $year, int $month, int $userId): PayrollRun
    {
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();

        if ($monthStart->gt(today()->startOfMonth())) {
            throw new RuntimeException('Payroll cannot be run for a month that has not started.');
        }

        $rates = PayrollRateSet::forMonth($year, $month);

        if (! $rates) {
            throw new RuntimeException('No statutory rates are set for ' . $monthStart->format('F Y') . '. Add them under Payroll, Statutory Rates.');
        }

        if (PayrollRun::where(['year' => $year, 'month' => $month])->exists()) {
            throw new RuntimeException('Payroll for ' . $monthStart->format('F Y') . ' already exists.');
        }

        $employees = self::eligible($year, $month);

        if ($employees->isEmpty()) {
            throw new RuntimeException('No employee is due pay for ' . $monthStart->format('F Y') . '. Add employees with a basic salary first.');
        }

        return DB::transaction(function () use ($year, $month, $userId, $rates, $employees) {
            $run = PayrollRun::create(['year' => $year, 'month' => $month, 'status' => 'draft', 'rate_set_id' => $rates->id, 'prepared_by' => $userId]);
            $run->setRelation('rateSet', $rates);

            foreach ($employees as $employee) {
                self::calculate($run, $employee);
            }

            self::totals($run);

            return $run;
        });
    }

    public static function recalculate(PayrollRun $run): void
    {
        if ($run->status !== 'draft') {
            throw new RuntimeException('Only a draft payroll can be recalculated.');
        }

        DB::transaction(function () use ($run) {
            $rates = PayrollRateSet::forMonth($run->year, $run->month) ?? $run->rateSet;
            $run->update(['rate_set_id' => $rates->id]);
            $run->load('rateSet');

            $employees = self::eligible($run->year, $run->month);

            $run->payslips()->whereNotIn('employee_id', $employees->pluck('id'))->delete();

            foreach ($employees as $employee) {
                self::calculate($run, $employee, $run->payslips()->where('employee_id', $employee->id)->first());
            }

            self::totals($run);
        });
    }

    /** Work out one payslip again, keeping its one-off adjustments and days-worked override */
    public static function refresh(Payslip $slip): void
    {
        $run = $slip->run()->with('rateSet')->first();

        if ($run->status !== 'draft') {
            throw new RuntimeException('This payroll is no longer a draft.');
        }

        DB::transaction(function () use ($run, $slip) {
            $employee = Employee::with('payItems')->findOrFail($slip->employee_id);
            self::calculate($run, $employee, $slip);
            self::totals($run);
        });
    }

    public static function eligible(int $year, int $month): Collection
    {
        return Employee::with('payItems')->eligible($year, $month)->orderBy('name')->get();
    }

    public static function daysWorked(Employee $e, Carbon $monthStart): int
    {
        $monthEnd = $monthStart->copy()->endOfMonth()->startOfDay();
        $from     = $e->start_date && $e->start_date->gt($monthStart) ? $e->start_date->copy()->startOfDay() : $monthStart;
        $to       = $e->end_date && $e->end_date->lt($monthEnd) ? $e->end_date->copy()->startOfDay() : $monthEnd;

        return $to->lt($from) ? 0 : intdiv($to->timestamp - $from->timestamp, 86400) + 1;
    }

    /**
     * Build one employee's payslip for a run.
     */
    public static function calculate(PayrollRun $run, Employee $e, ?Payslip $existing = null): Payslip
    {
        $run->loadMissing('rateSet');

        $p          = $run->rateSet->params;
        $monthStart = Carbon::create($run->year, $run->month, 1)->startOfDay();
        $dim        = $monthStart->daysInMonth;
        $days       = max(0, min($dim, (int) ($existing?->days_override ?? self::daysWorked($e, $monthStart))));
        $factor     = $dim > 0 ? $days / $dim : 0;

        $basic = round((float) $e->basic_salary * $factor, 2);
        $lines = [];

        // Recurring allowances are pro-rated with the basic. Deductions are not.
        foreach ($e->payItems as $link) {
            $item = $link->item;

            if (! $item || ! $item->active) {
                continue;
            }

            $amount = round((float) $link->amount * ($item->type === 'earning' ? $factor : 1), 2);

            if ($amount <= 0) {
                continue;
            }

            $lines[] = ['kind' => $item->type, 'label' => $item->name, 'amount' => $amount, 'taxable' => $item->type === 'earning' ? (bool) $item->taxable : false,
                'source' => 'recurring', 'pay_item_id' => $item->id, 'remit_to' => $item->remit_to];
        }

        // One-off adjustments added to this payslip
        if ($existing) {
            foreach ($existing->lines()->where('source', 'adjustment')->get() as $a) {
                $lines[] = ['kind' => $a->kind, 'label' => $a->label, 'amount' => (float) $a->amount, 'taxable' => (bool) $a->taxable,
                    'source' => 'adjustment', 'pay_item_id' => null, 'remit_to' => null];
            }
        }

        $pension = round((float) $e->pension * $factor, 2);

        if ($pension > 0) {
            $lines[] = ['kind' => 'deduction', 'label' => 'Pension contribution (employee)', 'amount' => $pension, 'taxable' => false,
                'source' => 'system', 'pay_item_id' => null, 'remit_to' => 'Pension scheme'];
        }

        $lineSet       = collect($lines);
        $taxableExtra  = round((float) $lineSet->where('kind', 'earning')->where('taxable', true)->sum('amount'), 2);
        $reimbursement = round((float) $lineSet->where('kind', 'earning')->where('taxable', false)->sum('amount'), 2);
        $otherDeducted = round((float) $lineSet->where('kind', 'deduction')->where('source', '!=', 'system')->sum('amount'), 2);
        $gross         = round($basic + $taxableExtra, 2);

        $t = Tax::compute([
            'gross' => $gross, 'reimbursements' => $reimbursement, 'pension' => $pension, 'other_deductions' => $otherDeducted,
            'mortgage' => (float) $e->mortgage_interest, 'prmf' => (float) $e->prmf, 'insurance' => (float) $e->insurance_premium,
            'disability' => (bool) $e->disability_exempt,
        ], $p);

        // Salary advances are recovered, but never so much that net pay goes below zero
        $advances = EmployeeAdvance::where('employee_id', $e->id)->where('status', 'active')->where('balance', '>', 0)->get();
        $due      = round((float) $advances->sum(fn ($a) => min((float) $a->installment, (float) $a->balance)), 2);
        $recovery = round(min($due, max(0, $t['net_before_advance'])), 2);

        if ($recovery > 0) {
            $lines[] = ['kind' => 'deduction', 'label' => 'Salary advance recovery', 'amount' => $recovery, 'taxable' => false,
                'source' => 'advance', 'pay_item_id' => null, 'remit_to' => null];
        }

        $net = round($t['net_before_advance'] - $recovery, 2);

        $slip = Payslip::updateOrCreate(
            ['payroll_run_id' => $run->id, 'employee_id' => $e->id],
            [
                'employee_name' => $e->name, 'staff_no' => $e->staff_no, 'job_title' => $e->job_title,
                'days_in_month' => $dim, 'days_worked' => $days, 'days_override' => $existing?->days_override,
                'basic_pay' => $basic, 'taxable_earnings' => $taxableExtra, 'gross_pay' => $gross, 'reimbursements' => $reimbursement,
                'nssf_tier1' => $t['nssf_tier1'], 'nssf_tier2' => $t['nssf_tier2'], 'nssf_employee' => $t['nssf_employee'], 'nssf_employer' => $t['nssf_employer'],
                'shif' => $t['shif'], 'ahl_employee' => $t['ahl_employee'], 'ahl_employer' => $t['ahl_employer'], 'nita' => $t['nita'],
                'pension' => $pension, 'allowable_deductions' => $t['allowable'], 'taxable_pay' => $t['taxable_pay'], 'chargeable_pay' => $t['chargeable_pay'],
                'tax_before_relief' => $t['tax_before_relief'], 'personal_relief' => $t['personal_relief'], 'insurance_relief' => $t['insurance_relief'],
                'paye' => $t['paye'], 'other_deductions' => $otherDeducted, 'advance_recovery' => $recovery, 'net_pay' => $net,
                'employer_cost' => round($gross + $reimbursement + $t['nssf_employer'] + $t['ahl_employer'] + $t['nita'], 2),
            ]
        );

        $slip->lines()->where('source', '!=', 'adjustment')->delete();

        foreach ($lines as $line) {
            if ($line['source'] !== 'adjustment') {
                $slip->lines()->create($line);
            }
        }

        return $slip;
    }

    public static function totals(PayrollRun $run): void
    {
        $t = $run->payslips()->selectRaw('count(*) as n, sum(gross_pay) as gross, sum(reimbursements) as reimb, sum(paye) as paye,
            sum(nssf_employee) as nssf_ee, sum(nssf_employer) as nssf_er, sum(shif) as shif, sum(ahl_employee) as ahl_ee, sum(ahl_employer) as ahl_er,
            sum(nita) as nita, sum(pension) as pension, sum(other_deductions) as other, sum(advance_recovery) as adv, sum(net_pay) as net, sum(employer_cost) as cost')->first();

        $run->update([
            'employees' => (int) $t->n, 'gross' => (float) $t->gross, 'reimbursements' => (float) $t->reimb, 'paye' => (float) $t->paye,
            'nssf_employee' => (float) $t->nssf_ee, 'nssf_employer' => (float) $t->nssf_er, 'shif' => (float) $t->shif,
            'ahl_employee' => (float) $t->ahl_ee, 'ahl_employer' => (float) $t->ahl_er, 'nita' => (float) $t->nita,
            'pension' => (float) $t->pension, 'other_deductions' => (float) $t->other, 'advance_recovery' => (float) $t->adv,
            'net_pay' => (float) $t->net, 'employer_cost' => (float) $t->cost,
        ]);
    }

    /* ================================================================
     |  Checks before submitting
     * ================================================================ */

    /**
     * @return array<int, array{level: string, text: string}>
     */
    public static function checks(PayrollRun $run): array
    {
        $slips = $run->payslips()->with('employee')->get();
        $out   = [];
        $names = fn ($list) => $list->pluck('employee_name')->take(8)->implode(', ') . ($list->count() > 8 ? ' and ' . ($list->count() - 8) . ' more' : '');

        $negative = $slips->filter(fn ($s) => $s->net_pay < 0);

        if ($negative->isNotEmpty()) {
            $out[] = ['level' => 'fail', 'text' => 'Net pay is below zero for: ' . $names($negative) . '. Reduce their deductions before submitting.'];
        }

        foreach ([
            'kra_pin' => 'have no KRA PIN (needed for the PAYE return)',
            'nssf_no' => 'have no NSSF number',
            'sha_no'  => 'have no SHA number',
        ] as $field => $text) {
            $missing = $slips->filter(fn ($s) => blank($s->employee?->{$field}));

            if ($missing->isNotEmpty()) {
                $out[] = ['level' => 'warn', 'text' => $missing->count() . ' ' . ($missing->count() === 1 ? 'employee has' : 'employees') . ' ' . $text . ': ' . $names($missing)];
            }
        }

        $noPay = $slips->filter(fn ($s) => $s->employee && (
            ($s->employee->pay_method === 'bank' && blank($s->employee->bank_account)) || ($s->employee->pay_method === 'mpesa' && blank($s->employee->mpesa_phone))));

        if ($noPay->isNotEmpty()) {
            $out[] = ['level' => 'warn', 'text' => 'Payment details are missing for: ' . $names($noPay)];
        }

        $partial = $slips->filter(fn ($s) => $s->days_worked < $s->days_in_month);

        if ($partial->isNotEmpty()) {
            $out[] = ['level' => 'info', 'text' => 'Part-month pay (pro-rated by days) for: ' . $names($partial)];
        }

        if (blank(config('payroll.employer_pin'))) {
            $out[] = ['level' => 'info', 'text' => 'The school\'s own KRA PIN is not set (PAYROLL_EMPLOYER_PIN), so it will be missing from payslips and schedules.'];
        }

        return $out;
    }

    /* ================================================================
     |  Approval and payment
     * ================================================================ */

    public static function submit(PayrollRun $run, User $by): void
    {
        if ($run->status !== 'draft') {
            throw new RuntimeException('This payroll has already been submitted.');
        }

        if ($run->payslips()->count() === 0) {
            throw new RuntimeException('There are no payslips to submit.');
        }

        if (collect(self::checks($run))->contains('level', 'fail')) {
            throw new RuntimeException('Fix the problems marked in red before submitting.');
        }

        $run->update(['status' => 'submitted', 'submitted_at' => now(), 'review_note' => null]);

        ExpenseNotices::email(Finance::approvers(), 'Payroll awaiting your approval: ' . $run->label(),
            "{$by->name} has submitted the {$run->label()} payroll for approval ({$run->employees} employees, net pay KES " . number_format((float) $run->net_pay, 2)
            . ", total cost KES " . number_format((float) $run->employer_cost, 2) . ").\n\nReview it here:\n" . route('payroll.show', $run));
    }

    public static function approve(PayrollRun $run, User $by, ?string $note): void
    {
        DB::transaction(function () use ($run, $by, $note) {
            $run = PayrollRun::lockForUpdate()->findOrFail($run->id);

            if ($run->status !== 'submitted') {
                throw new RuntimeException('This payroll is not waiting for approval. Someone else may have decided it.');
            }

            $run->update(['status' => 'approved', 'approved_by' => $by->id, 'approved_at' => now(), 'review_note' => $note ?: null]);
            $run->load('rateSet');

            self::postExpenses($run, $by->id);
        });

        $run->refresh();

        ExpenseNotices::email(Finance::bursars()->push($run->preparer)->filter()->unique('id'), 'Payroll approved: ' . $run->label(),
            "{$by->name} approved the {$run->label()} payroll. The salary and statutory payments are now in Expenses.\n\nPay the salaries from:\n" . route('payroll.show', $run));
    }

    public static function reject(PayrollRun $run, User $by, string $note): void
    {
        if ($run->status !== 'submitted') {
            throw new RuntimeException('This payroll is not waiting for approval.');
        }

        $run->update(['status' => 'draft', 'review_note' => $note, 'submitted_at' => null]);

        ExpenseNotices::email(ExpenseNotices::to($run->preparer), 'Payroll returned: ' . $run->label(),
            "{$by->name} returned the {$run->label()} payroll with this comment:\n\n{$note}\n\nCorrect it and submit again:\n" . route('payroll.show', $run));
    }

    /**
     * Put a payroll back to a draft. An approved one can only be reopened while nothing has been paid.
     */
    public static function reopen(PayrollRun $run, User $by, string $reason): void
    {
        DB::transaction(function () use ($run, $by, $reason) {
            $run = PayrollRun::lockForUpdate()->findOrFail($run->id);

            if (! in_array($run->status, ['submitted', 'approved'], true)) {
                throw new RuntimeException('Only a submitted or approved payroll can be reopened.');
            }

            if ($run->status === 'approved') {
                $expenses = self::expenses($run);

                if ($expenses->contains(fn ($e) => $e->status === 'paid')) {
                    throw new RuntimeException('Some of this payroll has already been paid, so it cannot be reopened. Correct it in next month\'s payroll with an adjustment.');
                }

                foreach ($expenses as $expense) {
                    $expense->update(['status' => 'void', 'void_reason' => 'Payroll reopened: ' . $reason, 'voided_by' => $by->id, 'voided_at' => now()]);
                }
            }

            $run->update(['status' => 'draft', 'submitted_at' => null, 'approved_by' => null, 'approved_at' => null, 'review_note' => null]);
        });
    }

    /**
     * Pay the net salaries: marks the salary expense paid, recovers advances, and releases the payslips to staff.
     */
    public static function pay(PayrollRun $run, array $d, User $by): void
    {
        DB::transaction(function () use ($run, $d, $by) {
            $run = PayrollRun::lockForUpdate()->findOrFail($run->id);

            if ($run->status !== 'approved') {
                throw new RuntimeException('This payroll is not waiting for payment.');
            }

            $net = Expense::where('source', 'payroll')->where('source_key', "run{$run->id}:net")->where('status', 'approved')->first();

            $net?->update([
                'status' => 'paid', 'method' => $d['method'], 'reference' => filled($d['reference'] ?? null) ? strtoupper(trim($d['reference'])) : null,
                'paid_on' => $d['paid_on'], 'paid_by' => $by->id,
            ]);

            foreach ($run->payslips()->where('advance_recovery', '>', 0)->get() as $slip) {
                self::recover($slip);
            }

            $run->update(['status' => 'paid', 'paid_on' => $d['paid_on'], 'pay_method' => $d['method'],
                'pay_reference' => filled($d['reference'] ?? null) ? strtoupper(trim($d['reference'])) : null, 'paid_by' => $by->id]);
        });

        $run->refresh();

        // Tell staff with a login that their payslip is ready (no figures in the email)
        $users = User::whereIn('id', Employee::whereIn('id', $run->payslips()->select('employee_id'))->whereNotNull('user_id')->pluck('user_id'))->get();

        ExpenseNotices::email($users, 'Your payslip for ' . $run->label() . ' is ready',
            'Your payslip for ' . $run->label() . " is ready. Sign in to view it:\n" . route('payslips.mine'));
    }

    private static function recover(Payslip $slip): void
    {
        $left = (float) $slip->advance_recovery;

        foreach (EmployeeAdvance::where('employee_id', $slip->employee_id)->where('status', 'active')->orderBy('id')->lockForUpdate()->get() as $advance) {
            if ($left <= 0) {
                break;
            }

            $take = min($left, (float) $advance->balance, (float) $advance->installment);
            $balance = round((float) $advance->balance - $take, 2);

            $advance->update(['balance' => $balance, 'status' => $balance <= 0 ? 'cleared' : 'active']);
            $left = round($left - $take, 2);
        }
    }

    /* ================================================================
     |  Posting to Expenses
     * ================================================================ */

    /** The expenses a payroll run created */
    public static function expenses(PayrollRun $run): Collection
    {
        return Expense::with('category')->where('source', 'payroll')->where('source_key', 'like', "run{$run->id}:%")->orderBy('id')->get();
    }

    public static function dueDate(PayrollRun $run, int $day): Carbon
    {
        $next = Carbon::create($run->year, $run->month, 1)->addMonth();

        return $next->copy()->day(max(1, min($day, $next->daysInMonth)));
    }

    private static function postExpenses(PayrollRun $run, int $userId): void
    {
        $label = $run->label();
        $days  = $run->rateSet->params['due_days'] ?? [];
        $due   = fn (string $key) => self::dueDate($run, (int) ($days[$key] ?? 9))->format('j M Y');
        $date  = Carbon::create($run->year, $run->month, 1)->endOfMonth()->startOfDay();

        if ($date->isFuture()) {
            $date = today();
        }

        $make = function (string $key, string $category, string $payee, string $text, float $amount, ?string $notes = null) use ($run, $userId, $date, $label) {
            if ($amount <= 0 || Expense::where('source', 'payroll')->where('source_key', "run{$run->id}:{$key}")->exists()) {
                return;
            }

            $cat = ExpenseCategory::firstOrCreate(['name' => $category], ['group' => 'Staff', 'kind' => 'operating', 'sort_order' => 80, 'active' => true]);

            $expense = Expense::create([
                'expense_date' => $date, 'term' => LessonKit::term($date), 'year' => $date->year, 'expense_category_id' => $cat->id,
                'payee' => $payee, 'description' => $text, 'notes' => $notes, 'amount' => round($amount, 2), 'status' => 'approved',
                'created_by' => $run->prepared_by, 'approved_by' => $userId, 'approved_at' => now(),
                'review_note' => "Approved with the {$label} payroll", 'source' => 'payroll', 'source_key' => "run{$run->id}:{$key}",
            ]);

            $expense->update(['number' => Finance::number($expense)]);
        };

        $make('net', 'Salaries and wages', 'Staff (net salaries)', "Net salaries for {$label}", (float) $run->net_pay,
            "{$run->employees} employees. Pay them from Payroll, Mark Salaries Paid.");
        $make('paye', 'Statutory deductions and levies', 'Kenya Revenue Authority (PAYE)', "PAYE for {$label}", (float) $run->paye, 'Due ' . $due('paye'));
        $make('ahl', 'Statutory deductions and levies', 'Kenya Revenue Authority (Housing Levy)', "Affordable Housing Levy for {$label}",
            (float) $run->ahl_employee + (float) $run->ahl_employer, 'Employees KES ' . number_format((float) $run->ahl_employee, 2) . ', employer KES ' . number_format((float) $run->ahl_employer, 2) . '. Due ' . $due('ahl'));
        $make('nssf', 'Statutory deductions and levies', 'NSSF', "NSSF for {$label}",
            (float) $run->nssf_employee + (float) $run->nssf_employer, 'Employees KES ' . number_format((float) $run->nssf_employee, 2) . ', employer KES ' . number_format((float) $run->nssf_employer, 2) . '. Due ' . $due('nssf'));
        $make('shif', 'Statutory deductions and levies', 'Social Health Authority (SHIF)', "SHIF for {$label}", (float) $run->shif, 'Due ' . $due('shif'));
        $make('nita', 'Statutory deductions and levies', 'NITA', "NITA training levy for {$label}", (float) $run->nita, 'Due ' . $due('nita'));

        $remit = PayslipLine::whereIn('payslip_id', $run->payslips()->select('id'))->where('kind', 'deduction')->whereNotNull('remit_to')
            ->selectRaw('remit_to, sum(amount) as total')->groupBy('remit_to')->get();

        foreach ($remit as $r) {
            $make('rem' . substr(md5($r->remit_to), 0, 8), 'Remittances of staff deductions', $r->remit_to, "{$r->remit_to} deductions for {$label}", (float) $r->total);
        }
    }
}
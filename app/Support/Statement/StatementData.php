<?php

namespace App\Support\Statement;

use App\Models\AccountTransfer;
use App\Models\Expense;
use App\Models\Income;
use App\Models\IncomeReceipt;
use App\Models\Invoice;
use App\Models\PayrollRun;
use App\Models\Student;
use App\Support\Finance;
use App\Support\FinanceReport;
use App\Support\OtherIncome;
use App\Support\ReportCard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StatementData
{
    /**
     * Everything the statement shows for a term. Plain arrays and numbers only.
     */
    public static function build(int $term, int $year): array
    {
        [$from, $to] = ReportCard::termDates($term, $year);

        $from  = $from->copy()->startOfDay();
        $to    = $to->copy()->startOfDay();
        $asAt  = $to->isFuture() ? today() : $to;
        $f     = $from->toDateString();
        $t     = $asAt->toDateString();

        $r = FinanceReport::overview($term, $year);

        /* ---- Cash and bank by account ---- */
        $accounts = [];
        $tot      = ['opening' => 0.0, 'receipts' => 0.0, 'payments' => 0.0, 'transfers' => 0.0, 'closing' => 0.0];

        foreach (Finance::ACCOUNTS as $key => $name) {
            $ledger = Finance::ledger($key, $from, $asAt);
            $tin    = (float) AccountTransfer::where('to_method', $key)->whereBetween('transfer_date', [$f, $t])->sum('amount');
            $tout   = (float) AccountTransfer::where('from_method', $key)->whereBetween('transfer_date', [$f, $t])->sum('amount');

            $row = [
                'name'      => $name,
                'opening'   => round($ledger['opening'], 2),
                'receipts'  => round($ledger['in'] - $tin, 2),
                'payments'  => round($ledger['out'] - $tout, 2),
                'transfers' => round($tin - $tout, 2),
                'closing'   => round($ledger['closing'], 2),
            ];

            foreach ($tot as $k => $v) {
                $tot[$k] = round($v + $row[$k], 2);
            }

            if (abs($row['opening']) + abs($row['receipts']) + abs($row['payments']) + abs($row['transfers']) + abs($row['closing']) > 0.004) {
                $accounts[] = $row;
            }
        }

        $reconcile = round($tot['closing'] - ($tot['opening'] + $r['income_total'] - $r['paid_out']), 2);

        /* ---- Payments by category group (cash basis) ---- */
        $paidRows = DB::table('expenses as e')->join('expense_categories as c', 'c.id', '=', 'e.expense_category_id')
            ->where('e.status', 'paid')->whereBetween('e.paid_on', [$f, $t])
            ->selectRaw('c.group as grp, c.name as category, c.sort_order as so, sum(e.amount) as total')
            ->groupBy('c.id', 'c.group', 'c.name', 'c.sort_order')->orderBy('c.sort_order')->get();

        $payments = $paidRows->groupBy('grp')->map(fn ($rows, $group) => [
            'group' => $group, 'total' => round((float) $rows->sum('total'), 2),
            'items' => $rows->map(fn ($x) => ['name' => $x->category, 'total' => round((float) $x->total, 2)])->values()->all(),
        ])->values()->all();

        /* ---- Fees: billed, collected, outstanding ---- */
        $termInvoices = Invoice::where('term', $term)->where('year', $year)->where('status', '!=', 'void');
        $billed       = round((float) (clone $termInvoices)->sum('total'), 2);
        $collected    = round((float) (clone $termInvoices)->selectRaw('sum(least(paid, total)) as c')->value('c'), 2);
        $outstanding  = round($billed - $collected, 2);

        $owedAll     = round((float) Invoice::where('status', '!=', 'void')->selectRaw('sum(greatest(total - paid, 0)) as o')->value('o'), 2);
        $owedEarlier = round((float) Invoice::where('status', '!=', 'void')->whereRaw('(year * 10 + term) < ?', [$year * 10 + $term])
            ->selectRaw('sum(greatest(total - paid, 0)) as o')->value('o'), 2);

        $byItem = DB::table('invoice_items as ii')->join('invoices as i', 'i.id', '=', 'ii.invoice_id')->leftJoin('fee_items as fi', 'fi.id', '=', 'ii.fee_item_id')
            ->where('i.term', $term)->where('i.year', $year)->where('i.status', '!=', 'void')
            ->selectRaw("coalesce(fi.name, 'Other charges') as name, sum(ii.amount) as total")
            ->groupBy('fi.id', 'fi.name')->orderByDesc('total')->get()
            ->map(fn ($x) => ['name' => $x->name, 'total' => round((float) $x->total, 2)])->all();

        $byClass = DB::table('invoices as i')->join('students as s', 's.id', '=', 'i.student_id')->join('sections as sec', 'sec.id', '=', 's.section_id')
            ->join('school_classes as c', 'c.id', '=', 'sec.school_class_id')
            ->where('i.term', $term)->where('i.year', $year)->where('i.status', '!=', 'void')
            ->selectRaw('c.name as name, count(distinct s.id) as learners, sum(i.total) as billed, sum(least(i.paid, i.total)) as collected')
            ->groupBy('c.id', 'c.name')->get()
            ->map(fn ($x) => [
                'name' => $x->name, 'learners' => (int) $x->learners, 'billed' => round((float) $x->billed, 2), 'collected' => round((float) $x->collected, 2),
                'outstanding' => round((float) $x->billed - (float) $x->collected, 2),
                'rate' => (float) $x->billed > 0 ? round((float) $x->collected / (float) $x->billed * 100, 1) : null,
            ])->sortBy('name', SORT_NATURAL)->values()->all();

        /* ---- Restricted funds ---- */
        $funds = [];

        foreach (Income::with('payer')->where('restricted', true)->where('in_kind', false)->where('status', '!=', 'cancelled')->get() as $inc) {
            $received = fn ($q) => IncomeReceipt::where('income_id', $inc->id)->where('status', 'valid')->tap($q)->sum('amount');
            $spent    = fn ($q) => Expense::where('income_id', $inc->id)->whereIn('status', ['approved', 'paid'])->tap($q)->sum('amount');

            $recBefore = (float) $received(fn ($q) => $q->whereDate('received_on', '<', $f));
            $recTerm   = (float) $received(fn ($q) => $q->whereBetween('received_on', [$f, $t]));
            $spBefore  = (float) $spent(fn ($q) => $q->whereDate('expense_date', '<', $f));
            $spTerm    = (float) $spent(fn ($q) => $q->whereBetween('expense_date', [$f, $t]));

            $opening = round($recBefore - $spBefore, 2);
            $closing = round($opening + $recTerm - $spTerm, 2);

            if (abs($opening) + abs($recTerm) + abs($spTerm) + abs($closing) > 0.004) {
                $funds[] = ['title' => $inc->title, 'from' => $inc->payerName(), 'purpose' => $inc->purpose, 'opening' => $opening, 'received' => round($recTerm, 2), 'spent' => round($spTerm, 2), 'closing' => $closing];
            }
        }

        /* ---- Owed and expected ---- */
        $unpaid = Expense::with('vendor')->where('status', 'approved')->orderByDesc('amount')->get();
        $due    = OtherIncome::dueSummary();

        /* ---- Staff costs from payroll ---- */
        $runs = PayrollRun::where('year', $year)->whereBetween('month', [$from->month, $to->month])->whereIn('status', ['approved', 'paid'])->orderBy('month')->get();

        $payroll = $runs->isEmpty() ? null : [
            'months' => $runs->map(fn ($x) => ['label' => $x->label(), 'employees' => $x->employees, 'gross' => (float) $x->gross, 'net' => (float) $x->net_pay,
                'statutory' => round((float) $x->paye + (float) $x->nssf_employee + (float) $x->nssf_employer + (float) $x->shif + (float) $x->ahl_employee + (float) $x->ahl_employer + (float) $x->nita, 2),
                'cost' => (float) $x->employer_cost])->all(),
            'gross' => round((float) $runs->sum('gross'), 2), 'net' => round((float) $runs->sum('net_pay'), 2), 'cost' => round((float) $runs->sum('employer_cost'), 2),
        ];

        /* ---- Ratios and comparison ---- */
        $learners = Student::where('status', 'active')->count();
        $prevTerm = $term > 1 ? $term - 1 : 3;
        $prevYear = $term > 1 ? $year : $year - 1;
        $prev     = FinanceReport::overview($prevTerm, $prevYear);

        $ratios = [
            'fee_rate'     => $billed > 0 ? round($collected / $billed * 100, 1) : null,
            'fees_share'   => $r['income_total'] > 0 ? round($r['fees'] / $r['income_total'] * 100, 1) : null,
            'budget_used'  => $r['total_budget'] > 0 ? round($r['total_used'] / $r['total_budget'] * 100, 1) : null,
            'staff_share'  => $payroll && $r['income_total'] > 0 ? round($payroll['cost'] / $r['income_total'] * 100, 1) : null,
            'per_learner'  => $learners > 0 ? round($r['total_used'] / $learners, 2) : null,
            'learners'     => $learners,
        ];

        $pending = Expense::where('status', 'pending');

        $extra = StatementExtras::build($from, $asAt, $term, $year, $r['categories']);

        $checks = [];

        if ($r['total_budget'] <= 0) {
            $checks[] = ['level' => 'warn', 'text' => 'No budget is set for this term, so the budget comparison will be empty. Set it under Budgets.'];
        }

        if ((clone $pending)->count() > 0) {
            $checks[] = ['level' => 'info', 'text' => (clone $pending)->count() . ' expense(s) are still awaiting approval (KES ' . number_format((float) (clone $pending)->sum('amount'), 2) . '). They are listed but not counted as spending.'];
        }

        if (abs($reconcile) > 1) {
            $checks[] = ['level' => 'warn', 'text' => 'Cash does not reconcile by KES ' . number_format(abs($reconcile), 2) . '. This usually means an opening balance was set part-way through the term. Check the Cash Book.'];
        }

        if (collect($accounts)->sum('opening') == 0 && $tot['closing'] != 0) {
            $checks[] = ['level' => 'info', 'text' => 'Opening balances are not set for the cash accounts, so balances show only what the system has recorded.'];
        }

        if ($to->isFuture()) {
            $checks[] = ['level' => 'info', 'text' => 'The term has not ended. The statement will be marked interim, to ' . $asAt->format('j F Y') . '.'];
        }

        return [
            'meta' => ['term' => $term, 'year' => $year, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'as_at' => $asAt->toDateString(),
                'interim' => $to->isFuture(), 'built_at' => now()->toDateTimeString()],
            'summary' => [
                'opening' => $tot['opening'], 'closing' => $tot['closing'], 'fees' => $r['fees'], 'other' => $r['other'], 'income_total' => $r['income_total'],
                'paid_out' => $r['paid_out'], 'net' => $r['net'], 'reconcile' => $reconcile,
            ],
            'receipts' => ['fees' => $r['fees'], 'sources' => $r['by_source']->values()->all(), 'total' => $r['income_total']],
            'payments' => ['groups' => $payments, 'total' => $r['paid_out']],
            'methods'  => $r['cash']->values()->all(),
            'fees'     => ['billed' => $billed, 'collected' => $collected, 'outstanding' => $outstanding, 'rate' => $ratios['fee_rate'], 'owed_all' => $owedAll,
                'owed_earlier' => $owedEarlier, 'by_item' => $byItem, 'by_class' => $byClass],
            'income_other' => ['in_kind' => $r['in_kind'], 'capitation' => $r['capitation']['rate'] ? [
                'expected' => $r['capitation']['expected'], 'booked' => $r['capitation']['booked'], 'received' => $r['capitation']['received'], 'learners' => $r['capitation']['learners'],
            ] : null, 'expected' => $due],
            'spending' => ['categories' => $r['categories']->values()->all(), 'total_used' => $r['total_used'], 'total_budget' => $r['total_budget'],
                'total_paid' => round((float) $r['categories']->sum('paid'), 2), 'total_committed' => round((float) $r['categories']->sum('committed'), 2)],
            'funds'    => $funds,
            'cash'     => ['accounts' => $accounts, 'totals' => $tot],
            'owed'     => [
                'unpaid_total' => round((float) $unpaid->sum('amount'), 2),
                'statutory'    => round((float) $unpaid->where('source', 'payroll')->sum('amount'), 2),
                'items'        => $unpaid->take(10)->map(fn ($e) => ['number' => $e->number, 'payee' => $e->payeeName(), 'description' => Str::limit((string) $e->description, 60), 'amount' => (float) $e->amount, 'note' => Str::limit((string) $e->notes, 40)])->all(),
                'pending_count' => (clone $pending)->count(), 'pending_amount' => round((float) (clone $pending)->sum('amount'), 2),
            ],
            'payroll'  => $payroll,
            'stores'      => $extra['stores'],
            'assets'      => $extra['assets'],
            'maintenance' => $extra['maintenance'],
            'ratios'   => $ratios,
            'previous' => ['label' => "Term {$prevTerm}, {$prevYear}", 'income' => $prev['income_total'], 'paid' => $prev['paid_out'], 'net' => $prev['net']],
            'checks'   => array_merge($checks, $extra['checks']),
        ];
    }
}
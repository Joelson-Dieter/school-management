<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\ExpenseBudget;
use App\Models\ExpenseCategory;
use App\Models\Income;
use App\Models\IncomeReceipt;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class FinanceReport
{
    /**
     * Everything the Finance Overview shows for one term.
     */
    public static function overview(int $term, int $year): array
    {
        [$from, $to] = ReportCard::termDates($term, $year);

        $f = $from->toDateString();
        $t = $to->toDateString();

        /* ---- Money in (fees and other income) and out, by the day it moved ---- */
        $feesIn  = Payment::where('status', 'valid')->whereBetween('paid_on', [$f, $t])->selectRaw('method, sum(amount) as total')->groupBy('method')->pluck('total', 'method');
        $otherIn = IncomeReceipt::where('status', 'valid')->whereBetween('received_on', [$f, $t])->selectRaw('method, sum(amount) as total')->groupBy('method')->pluck('total', 'method');
        $out     = Expense::where('status', 'paid')->whereBetween('paid_on', [$f, $t])->selectRaw('method, sum(amount) as total')->groupBy('method')->pluck('total', 'method');

        $cash = collect(Finance::METHODS)->map(fn ($label, $key) => [
            'label' => $label,
            'in'    => round((float) ($feesIn[$key] ?? 0) + (float) ($otherIn[$key] ?? 0), 2),
            'out'   => round((float) ($out[$key] ?? 0), 2),
        ])->filter(fn ($r) => $r['in'] > 0 || $r['out'] > 0);

        $fees        = round((float) $feesIn->sum(), 2);
        $other       = round((float) $otherIn->sum(), 2);
        $incomeTotal = round($fees + $other, 2);
        $paidOut     = round((float) $out->sum(), 2);

        /* ---- Income by source ---- */
        $bySource = DB::table('income_receipts as r')
            ->join('incomes as i', 'i.id', '=', 'r.income_id')
            ->join('income_sources as s', 's.id', '=', 'i.income_source_id')
            ->where('r.status', 'valid')->whereBetween('r.received_on', [$f, $t])
            ->selectRaw('s.name, s.group, s.kind, sum(r.amount) as total, count(*) as n')
            ->groupBy('s.id', 's.name', 's.group', 's.kind')
            ->orderByDesc('total')->get()
            ->map(fn ($r) => ['name' => $r->name, 'group' => $r->group, 'kind' => $r->kind, 'total' => round((float) $r->total, 2), 'count' => (int) $r->n]);

        $inKind = Income::where('in_kind', true)->where('status', '!=', 'cancelled')->whereBetween('income_date', [$f, $t]);
        $due    = OtherIncome::dueSummary();

        /* ---- Spending by category (by expense date) against the budget ---- */
        $spend   = Expense::whereIn('status', ['approved', 'paid'])->where('term', $term)->where('year', $year)
            ->selectRaw('expense_category_id as cat, status, sum(amount) as total')->groupBy('expense_category_id', 'status')->get()->groupBy('cat');
        $budgets = ExpenseBudget::where('term', $term)->where('year', $year)->pluck('amount', 'expense_category_id');

        $categories = ExpenseCategory::orderBy('sort_order')->get()
            ->map(function ($c) use ($spend, $budgets) {
                $rows      = $spend->get($c->id, collect());
                $paid      = round((float) $rows->where('status', 'paid')->sum('total'), 2);
                $committed = round((float) $rows->where('status', 'approved')->sum('total'), 2);
                $budget    = round((float) ($budgets[$c->id] ?? 0), 2);
                $used      = $paid + $committed;

                return [
                    'name' => $c->name, 'group' => $c->group, 'kind' => $c->kind, 'active' => $c->active,
                    'budget' => $budget, 'paid' => $paid, 'committed' => $committed, 'used' => $used,
                    'percent' => $budget > 0 ? (int) round($used / $budget * 100) : null,
                ];
            })
            ->filter(fn ($c) => $c['used'] > 0 || $c['budget'] > 0)->values();

        $groups = $categories->groupBy('group')->map(fn ($rows, $group) => [
            'group' => $group, 'budget' => round($rows->sum('budget'), 2), 'used' => round($rows->sum('used'), 2),
        ])->values();

        /* ---- By grade, with cost per learner ---- */
        $learners = DB::table('students as s')->join('sections as sec', 'sec.id', '=', 's.section_id')
            ->where('s.status', 'active')->selectRaw('sec.school_class_id as class_id, count(*) as total')->groupBy('sec.school_class_id')->pluck('total', 'class_id');

        $byClass = Expense::with('schoolClass')->whereIn('status', ['approved', 'paid'])->where('term', $term)->where('year', $year)
            ->whereNotNull('school_class_id')->selectRaw('school_class_id, sum(amount) as total')->groupBy('school_class_id')->get()
            ->map(fn ($r) => [
                'name'     => $r->schoolClass?->name ?? 'Unknown', 'total' => round((float) $r->total, 2),
                'learners' => (int) ($learners[$r->school_class_id] ?? 0),
                'per'      => ($learners[$r->school_class_id] ?? 0) > 0 ? round((float) $r->total / $learners[$r->school_class_id], 2) : null,
            ])->sortBy('name', SORT_NATURAL)->values();

        /* ---- By learning area ---- */
        $bySubject = Expense::with('subject')->whereIn('status', ['approved', 'paid'])->where('term', $term)->where('year', $year)
            ->whereNotNull('subject_id')->selectRaw('subject_id, sum(amount) as total')->groupBy('subject_id')->orderByDesc('total')->get()
            ->map(fn ($r) => ['name' => $r->subject?->name ?? 'Unknown', 'total' => round((float) $r->total, 2)]);

        /* ---- Fee items: billed this term against spent ---- */
        $billed = DB::table('invoice_items as ii')->join('invoices as i', 'i.id', '=', 'ii.invoice_id')
            ->where('i.term', $term)->where('i.year', $year)->where('i.status', '!=', 'void')->whereNotNull('ii.fee_item_id')
            ->selectRaw('ii.fee_item_id, sum(ii.amount) as total')
            ->groupBy('ii.fee_item_id')->pluck('total', 'fee_item_id');

        $spentOnFee = Expense::whereIn('status', ['approved', 'paid'])->where('term', $term)->where('year', $year)->whereNotNull('fee_item_id')
            ->selectRaw('fee_item_id, sum(amount) as total')->groupBy('fee_item_id')->pluck('total', 'fee_item_id');

        $names = DB::table('fee_items')->whereIn('id', $billed->keys()->merge($spentOnFee->keys())->unique())->pluck('name', 'id');

        $feeItems = $names->map(fn ($name, $id) => [
            'name' => $name, 'billed' => round((float) ($billed[$id] ?? 0), 2), 'spent' => round((float) ($spentOnFee[$id] ?? 0), 2),
        ])->filter(fn ($r) => $r['spent'] > 0)->values();

        /* ---- Vendors ---- */
        $vendors = Expense::with('vendor')->whereIn('status', ['approved', 'paid'])->where('term', $term)->where('year', $year)
            ->selectRaw("coalesce(vendor_id, 0) as vid, coalesce(payee, '') as payee, sum(amount) as total, count(*) as n")
            ->groupBy('vendor_id', 'payee')->orderByDesc('total')->limit(8)->get()
            ->map(fn ($r) => ['name' => $r->vendor?->name ?: ($r->payee ?: 'No vendor named'), 'total' => round((float) $r->total, 2), 'count' => (int) $r->n]);

        /* ---- Month by month ---- */
        $inFees  = Payment::where('status', 'valid')->whereBetween('paid_on', [$f, $t])->selectRaw("date_format(paid_on, '%Y-%m') as m, sum(amount) as total")->groupBy('m')->pluck('total', 'm');
        $inOther = IncomeReceipt::where('status', 'valid')->whereBetween('received_on', [$f, $t])->selectRaw("date_format(received_on, '%Y-%m') as m, sum(amount) as total")->groupBy('m')->pluck('total', 'm');
        $spent   = Expense::where('status', 'paid')->whereBetween('paid_on', [$f, $t])->selectRaw("date_format(paid_on, '%Y-%m') as m, sum(amount) as total")->groupBy('m')->pluck('total', 'm');

        $months = collect();

        for ($d = $from->copy()->startOfMonth(); $d->lte($to); $d->addMonth()) {
            $key = $d->format('Y-m');
            $months->push([
                'label' => $d->format('F'),
                'fees'  => round((float) ($inFees[$key] ?? 0), 2),
                'other' => round((float) ($inOther[$key] ?? 0), 2),
                'out'   => round((float) ($spent[$key] ?? 0), 2),
            ]);
        }

        return [
            'term' => $term, 'year' => $year, 'from' => $from, 'to' => $to,
            'fees' => $fees, 'other' => $other, 'income_total' => $incomeTotal, 'paid_out' => $paidOut,
            'net' => round($incomeTotal - $paidOut, 2),
            'by_source' => $bySource,
            'in_kind' => ['amount' => round((float) (clone $inKind)->sum('amount'), 2), 'count' => (clone $inKind)->count()],
            'expected' => $due,
            'capitation' => OtherIncome::capitation($term, $year),
            'cash' => $cash, 'months' => $months,
            'categories' => $categories, 'groups' => $groups,
            'total_used' => round($categories->sum('used'), 2), 'total_budget' => round($categories->sum('budget'), 2),
            'by_class' => $byClass, 'by_subject' => $bySubject, 'fee_items' => $feeItems, 'vendors' => $vendors,
            'unpaid' => round((float) Expense::where('status', 'approved')->sum('amount'), 2),
            'pending' => ['count' => Expense::where('status', 'pending')->count(), 'amount' => round((float) Expense::where('status', 'pending')->sum('amount'), 2)],
            'balances' => Finance::balances(),
            'sms' => Finance::smsCost($from, $to),
        ];
    }
}
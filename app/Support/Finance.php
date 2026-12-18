<?php

namespace App\Support;

use App\Models\AccountTransfer;
use App\Models\Expense;
use App\Models\ExpenseBudget;
use App\Models\ExpenseCategory;
use App\Models\FinanceAccount;
use App\Models\NotificationMessage;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Finance
{
    public const METHODS = ['cash' => 'Cash', 'mpesa' => 'M-Pesa', 'bank' => 'Bank transfer', 'cheque' => 'Cheque', 'other' => 'Other'];

    public const ACCOUNTS = ['cash' => 'Cash box', 'mpesa' => 'M-Pesa', 'bank' => 'Bank account', 'other' => 'Other'];

    /** Methods that must carry a reference such as a transaction code or cheque number */
    public const NEEDS_REFERENCE = ['mpesa', 'bank', 'cheque'];

    /* ================================================================
     |  Rules
     * ================================================================ */

    /** Which money account a payment method belongs to */
    public static function accountOf(?string $method): string
    {
        return match ($method) {
            'mpesa'         => 'mpesa',
            'bank', 'cheque' => 'bank',
            'cash'          => 'cash',
            default         => 'other',
        };
    }

    public static function threshold(): float
    {
        return (float) config('finance.approval_over', 20000);
    }

    /**
     * Administrators and the headteacher do not need approval. Everyone else does above the limit.
     */
    public static function needsApproval(float $amount, User $user): bool
    {
        return $amount > self::threshold() && ! $user->hasAnyRole(['admin', 'headteacher']);
    }

    /**
     * Who is told when something needs approving: the headteacher(s), or administrators if there is none.
     */
    public static function approvers(): Collection
    {
        $heads = User::role('headteacher')->whereNull('disabled_at')->get();

        return $heads->isNotEmpty() ? $heads : User::role('admin')->whereNull('disabled_at')->get();
    }

    public static function bursars(): Collection
    {
        $bursars = User::role('bursar')->whereNull('disabled_at')->get();

        return $bursars->isNotEmpty() ? $bursars : User::role('admin')->whereNull('disabled_at')->get();
    }

    /* ================================================================
     |  Budgets
     * ================================================================ */

    /**
     * @return array{budget: float, used: float}
     */
    public static function budget(int $categoryId, int $term, int $year, ?int $ignoreExpense = null): array
    {
        return [
            'budget' => (float) DB::table('expense_budgets')
                ->where('expense_category_id', $categoryId)->where('term', $term)->where('year', $year)->value('amount'),
            'used'   => (float) Expense::whereIn('status', ['approved', 'paid'])
                ->where('expense_category_id', $categoryId)->where('term', $term)->where('year', $year)
                ->when($ignoreExpense, fn ($q, $id) => $q->where('id', '!=', $id))
                ->sum('amount'),
        ];
    }

    /**
     * Money paid and committed (approved, not yet paid) by category and term, for a year.
     *
     * @return array<int, array<int, array{paid: float, committed: float}>> [category][term]
     */
    public static function spendByCategory(int $year): array
    {
        $out = [];

        $rows = Expense::whereIn('status', ['approved', 'paid'])->where('year', $year)
            ->selectRaw('expense_category_id as cat, term, status, sum(amount) as total')
            ->groupBy('expense_category_id', 'term', 'status')->get();

        foreach ($rows as $r) {
            $out[$r->cat][$r->term] ??= ['paid' => 0.0, 'committed' => 0.0];
            $out[$r->cat][$r->term][$r->status === 'paid' ? 'paid' : 'committed'] += (float) $r->total;
        }

        return $out;
    }

    /**
     * Categories at or over the warning share of this term's budget.
     */
    public static function overBudget(int $term, int $year): Collection
    {
        $warn  = (int) config('finance.budget_warn', 90);
        $spent = Expense::whereIn('status', ['approved', 'paid'])->where('term', $term)->where('year', $year)
            ->selectRaw('expense_category_id as cat, sum(amount) as total')->groupBy('expense_category_id')->pluck('total', 'cat');

        return ExpenseBudget::with('category')->where('term', $term)->where('year', $year)->where('amount', '>', 0)->get()
            ->map(function ($b) use ($spent) {
                $used = (float) ($spent[$b->expense_category_id] ?? 0);

                return ['category' => $b->category?->name, 'budget' => (float) $b->amount, 'used' => $used, 'percent' => (int) round($used / (float) $b->amount * 100)];
            })
            ->filter(fn ($r) => $r['percent'] >= $warn)
            ->sortByDesc('percent')->values();
    }

    /* ================================================================
     |  Money position: the cash book
     * ================================================================ */

    public static function paymentsFor(string $account)
    {
        $query = Payment::query()->where('status', 'valid');

        return match ($account) {
            'bank'  => $query->whereIn('method', ['bank', 'cheque']),
            'cash'  => $query->where('method', 'cash'),
            'mpesa' => $query->where('method', 'mpesa'),
            default => $query->where(fn ($q) => $q->where('method', 'other')->orWhereNotIn('method', ['cash', 'mpesa', 'bank', 'cheque'])),
        };
    }

    public static function expensesFor(string $account)
    {
        $query = Expense::query()->where('status', 'paid');

        return match ($account) {
            'bank'  => $query->whereIn('method', ['bank', 'cheque']),
            'cash'  => $query->where('method', 'cash'),
            'mpesa' => $query->where('method', 'mpesa'),
            default => $query->where(fn ($q) => $q->where('method', 'other')->orWhereNull('method')),
        };
    }
    /**
     * Other income received into an account (capitation, grants, donations, hire and so on).
     */
    public static function incomeFor(string $account)
    {
        $query = \App\Models\IncomeReceipt::query()->where('status', 'valid');

        return match ($account) {
            'bank'  => $query->whereIn('method', ['bank', 'cheque']),
            'cash'  => $query->where('method', 'cash'),
            'mpesa' => $query->where('method', 'mpesa'),
            default => $query->where(fn ($q) => $q->where('method', 'other')->orWhereNotIn('method', ['cash', 'mpesa', 'bank', 'cheque'])),
        };
    }
    /**
     * Money in minus money out for an account between two days (inclusive). Null means no limit.
     */
    private static function net(string $account, ?Carbon $start, ?Carbon $end): float
    {
        if ($start && $end && $end->lt($start)) {
            return 0.0;
        }

        $range = fn ($q, string $column) => $q
            ->when($start, fn ($w) => $w->whereDate($column, '>=', $start->toDateString()))
            ->when($end, fn ($w) => $w->whereDate($column, '<=', $end->toDateString()));

        $in  = (float) $range(self::paymentsFor($account), 'paid_on')->sum('amount')
             + (float) $range(self::incomeFor($account), 'received_on')->sum('amount');
        $out = (float) $range(self::expensesFor($account), 'paid_on')->sum('amount');
        $tin = (float) $range(AccountTransfer::where('to_method', $account), 'transfer_date')->sum('amount');
        $tout = (float) $range(AccountTransfer::where('from_method', $account), 'transfer_date')->sum('amount');

        return round($in - $out + $tin - $tout, 2);
    }

    /**
     * What each account holds today.
     *
     * @return array<string, float>
     */
    public static function balances(): array
    {
        $accounts = FinanceAccount::all()->keyBy('method');
        $out      = [];

        foreach (array_keys(self::ACCOUNTS) as $key) {
            $acc       = $accounts->get($key);
            $out[$key] = round((float) ($acc?->opening_balance ?? 0) + self::net($key, $acc?->opening_date, null), 2);
        }

        return $out;
    }

    /**
     * The cash book for one account and period, with a running balance.
     *
     * @return array{opening: float, closing: float, in: float, out: float, rows: Collection, truncated: bool}
     */
    public static function ledger(string $account, Carbon $from, Carbon $to): array
    {
        $acc   = FinanceAccount::where('method', $account)->first();
        $start = $acc?->opening_date;

        $opening = round((float) ($acc?->opening_balance ?? 0) + self::net($account, $start, $from->copy()->subDay()), 2);
        $first   = $start && $start->gt($from) ? $start : $from;

        $rows = collect();

        if (! $first->gt($to)) {
            $between = fn ($q, string $column) => $q->whereDate($column, '>=', $first->toDateString())->whereDate($column, '<=', $to->toDateString());

            foreach ($between(self::paymentsFor($account)->with('student'), 'paid_on')->get() as $p) {
                $rows->push(['date' => $p->paid_on, 'kind' => 'Fee payment', 'ref' => $p->receipt_number,
                    'text' => $p->student?->full_name . ($p->reference ? ' (' . $p->reference . ')' : ''), 'in' => (float) $p->amount, 'out' => 0.0, 'sort' => $p->id]);
            }
            foreach ($between(self::incomeFor($account)->with(['income.payer']), 'received_on')->get() as $r) {
                $rows->push(['date' => $r->received_on, 'kind' => 'Other income', 'ref' => $r->number,
                    'text' => ($r->income?->payerName() ?? '') . ': ' . ($r->income?->title ?? ''), 'in' => (float) $r->amount, 'out' => 0.0, 'sort' => $r->id]);
            }
            foreach ($between(self::expensesFor($account)->with(['vendor', 'category']), 'paid_on')->get() as $e) {
                $rows->push(['date' => $e->paid_on, 'kind' => 'Expense', 'ref' => $e->number,
                    'text' => $e->payeeName() . ': ' . $e->description, 'in' => 0.0, 'out' => (float) $e->amount, 'sort' => $e->id]);
            }

            foreach ($between(AccountTransfer::where('to_method', $account), 'transfer_date')->get() as $t) {
                $rows->push(['date' => $t->transfer_date, 'kind' => 'Transfer in', 'ref' => $t->reference,
                    'text' => 'From ' . self::ACCOUNTS[$t->from_method] . ($t->note ? ': ' . $t->note : ''), 'in' => (float) $t->amount, 'out' => 0.0, 'sort' => $t->id]);
            }

            foreach ($between(AccountTransfer::where('from_method', $account), 'transfer_date')->get() as $t) {
                $rows->push(['date' => $t->transfer_date, 'kind' => 'Transfer out', 'ref' => $t->reference,
                    'text' => 'To ' . self::ACCOUNTS[$t->to_method] . ($t->note ? ': ' . $t->note : ''), 'in' => 0.0, 'out' => (float) $t->amount, 'sort' => $t->id]);
            }
        }

        $running = $opening;

        $rows = $rows->sortBy(fn ($r) => $r['date']->format('Y-m-d') . str_pad((string) $r['sort'], 9, '0', STR_PAD_LEFT))
            ->values()
            ->map(function ($r) use (&$running) {
                $running  = round($running + $r['in'] - $r['out'], 2);
                $r['bal'] = $running;

                return $r;
            });

        return [
            'opening'   => $opening,
            'closing'   => $running,
            'in'        => round($rows->sum('in'), 2),
            'out'       => round($rows->sum('out'), 2),
            'rows'      => $rows->take(600)->values(),
            'truncated' => $rows->count() > 600,
        ];
    }

    /* ================================================================
     |  Messaging cost, from the notification log
     * ================================================================ */

    /**
     * SMS spend between two days, from the cost the gateway reported for each message.
     *
     * @return array{cost: float, messages: int}
     */
    public static function smsCost(Carbon $from, Carbon $to): array
    {
        $costs = NotificationMessage::where('channel', 'sms')
            ->whereIn('status', ['sent', 'delivered'])
            ->whereNotNull('cost')
            ->whereBetween('sent_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->pluck('cost');

        return [
            'cost'     => round($costs->sum(fn ($c) => (float) preg_replace('/[^0-9.]/', '', (string) $c)), 2),
            'messages' => $costs->count(),
        ];
    }

    public static function smsCostFor(int $announcementId): float
    {
        return round(NotificationMessage::where('announcement_id', $announcementId)->where('channel', 'sms')
            ->whereIn('status', ['sent', 'delivered'])->whereNotNull('cost')->pluck('cost')
            ->sum(fn ($c) => (float) preg_replace('/[^0-9.]/', '', (string) $c)), 2);
    }

    /* ================================================================
     |  What the dashboards show
     * ================================================================ */

    public static function snapshot(): array
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $pending = Expense::where('status', 'pending');
        $unpaid  = Expense::where('status', 'approved');

        return [
            'term'                => $term,
            'year'                => $year,
            'pending_count'       => (clone $pending)->count(),
            'pending_amount'      => (float) (clone $pending)->sum('amount'),
            'unpaid_count'        => (clone $unpaid)->count(),
            'unpaid_amount'       => (float) (clone $unpaid)->sum('amount'),
            'requisitions_new'    => Requisition::where('status', 'pending')->count(),
            'requisitions_to_buy' => Requisition::where('status', 'approved')->count(),
            'over'                => self::overBudget($term, $year),
            'income_due'          => OtherIncome::dueSummary(),
            'payroll_submitted'   => \App\Models\PayrollRun::where('status', 'submitted')->count(),
            'payroll_to_pay'      => \App\Models\PayrollRun::where('status', 'approved')->count(),
            'recurring_due'       => Recurring::counts()['due'],
            'statements_pending'  => \App\Models\FinancialStatement::where('version', 0)->whereNotNull('requested_at')->count(),
            'stock'               => \App\Support\Stores\Stock::snapshot(),
            'assets'              => \App\Support\Assets\Assets::snapshot(),
            'sponsor'             => \App\Support\Donors\Sponsors::snapshot() + ['pledges_overdue' => \App\Models\Income::whereNotNull('pledge_id')->whereIn('status', ['expected', 'partial'])->whereDate('due_date', '<', today())->count()],
        ];
    }

    /**
     * What has been asked for and spent against one support group or lesson plan.
     *
     * @return array{expenses: Collection, requisitions: Collection, total: float}
     */
    public static function linked(string $column, int $id): array
    {
        $expenses = Expense::with('category')->where($column, $id)->whereIn('status', ['approved', 'paid'])->orderByDesc('expense_date')->get();

        return [
            'expenses'     => $expenses,
            'requisitions' => Requisition::where($column, $id)->whereIn('status', ['pending', 'approved'])->get(),
            'total'        => round((float) $expenses->sum('amount'), 2),
        ];
    }

    /* ================================================================
     |  Recording SMS spend as an expense
     * ================================================================ */

    /**
     * @return array{ok: bool, message: string}
     */
    public static function importSms(string $month, string $method, int $userId): array
    {
        try {
            $from = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Throwable) {
            return ['ok' => false, 'message' => 'Choose a month.'];
        }

        if ($from->isFuture()) {
            return ['ok' => false, 'message' => 'That month has not started.'];
        }

        if (Expense::where('source', 'sms')->where('source_key', $month)->exists()) {
            return ['ok' => false, 'message' => 'The SMS spend for ' . $from->format('F Y') . ' has already been recorded.'];
        }

        $sms = self::smsCost($from, $from->copy()->endOfMonth());

        if ($sms['cost'] <= 0) {
            return ['ok' => false, 'message' => 'No SMS cost is on record for ' . $from->format('F Y') . '. The gateway only reports a cost for messages it has sent.'];
        }

        $category = ExpenseCategory::firstOrCreate(
            ['name' => 'Communication (SMS and email)'],
            ['group' => 'Administration', 'kind' => 'operating', 'sort_order' => 90, 'active' => true]
        );

        $date    = $from->copy()->endOfMonth()->isFuture() ? today() : $from->copy()->endOfMonth();
        $expense = Expense::create([
            'expense_date' => $date, 'term' => LessonKit::term($date), 'year' => $date->year,
            'expense_category_id' => $category->id, 'payee' => 'SMS gateway',
            'description' => 'SMS spend for ' . $from->format('F Y') . ' (' . number_format($sms['messages']) . ' messages)',
            'notes' => 'Worked out from the cost the gateway reported in the notification log. Do not also record the gateway top-ups for this month.',
            'amount' => $sms['cost'], 'status' => 'paid', 'method' => $method, 'paid_on' => $date, 'paid_by' => $userId,
            'created_by' => $userId, 'approved_by' => $userId, 'approved_at' => now(), 'review_note' => 'Recorded from the notification log',
            'source' => 'sms', 'source_key' => $month,
        ]);

        $expense->update(['number' => self::number($expense)]);

        return ['ok' => true, 'message' => 'Recorded KES ' . number_format($sms['cost'], 2) . ' of SMS spend for ' . $from->format('F Y') . '.'];
    }

    public static function number(Expense $expense): string
    {
        return 'EXP-' . $expense->expense_date->year . '-' . str_pad((string) $expense->id, 5, '0', STR_PAD_LEFT);
    }
}
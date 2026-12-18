<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\ExpenseBudget;
use App\Models\Income;
use App\Models\RecurringOccurrence;
use App\Models\RecurringTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Recurring
{
    public const FREQUENCIES = [
        'weekly'      => 'Every week',
        'fortnightly' => 'Every two weeks',
        'monthly'     => 'Every month',
        'bimonthly'   => 'Every two months',
        'quarterly'   => 'Every three months',
        'termly'      => 'Every term',
        'yearly'      => 'Every year',
    ];

    public const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    private const STEP = ['monthly' => 1, 'bimonthly' => 2, 'quarterly' => 3];

    /** Most items one template creates in a single run, if the scheduler has been off for a while */
    private const CATCH_UP = 24;

    /* ================================================================
     |  The calendar
     * ================================================================ */

    /**
     * The first due date on or after a day.
     */
    public static function firstDue(RecurringTemplate $t, Carbon $from): Carbon
    {
        $from = $from->copy()->startOfDay();

        switch ($t->frequency) {
            case 'weekly':
            case 'fortnightly':
                return $from->copy()->addDays(((int) $t->weekday - $from->dayOfWeek + 7) % 7);

            case 'monthly':
            case 'bimonthly':
            case 'quarterly':
                $dom = (int) $t->day_of_month;
                $d   = self::onDay($from->copy()->startOfMonth(), $dom);

                return $d->lt($from)
                    ? self::onDay($from->copy()->startOfMonth()->addMonthsNoOverflow(self::STEP[$t->frequency]), $dom)
                    : $d;

            case 'termly':
                $best = null;

                foreach (range($from->year - 1, $from->year + 1) as $year) {
                    foreach (self::termStarts($year, (int) $t->term_offset) as $start) {
                        if ($start->gte($from) && (! $best || $start->lt($best))) {
                            $best = $start;
                        }
                    }
                }

                return $best;

            default: // yearly
                $month = (int) $t->start_date->month;
                $d     = self::onDay(Carbon::create($from->year, $month, 1), (int) ($t->day_of_month ?: $t->start_date->day));

                return $d->lt($from) ? self::onDay(Carbon::create($from->year + 1, $month, 1), (int) ($t->day_of_month ?: $t->start_date->day)) : $d;
        }
    }

    /**
     * The next due date strictly after a due date.
     */
    public static function after(RecurringTemplate $t, Carbon $prev): Carbon
    {
        $prev = $prev->copy()->startOfDay();

        return match ($t->frequency) {
            'weekly'      => $prev->copy()->addWeek(),
            'fortnightly' => $prev->copy()->addWeeks(2),
            'monthly', 'bimonthly', 'quarterly' => self::onDay($prev->copy()->startOfMonth()->addMonthsNoOverflow(self::STEP[$t->frequency]), (int) $t->day_of_month),
            'termly'      => self::firstDue($t, $prev->copy()->addDay()),
            default       => self::onDay(Carbon::create($prev->year + 1, (int) $t->start_date->month, 1), (int) ($t->day_of_month ?: $t->start_date->day)),
        };
    }

    /**
     * Due dates between two days (inclusive).
     *
     * @return array<int, Carbon>
     */
    public static function dates(RecurringTemplate $t, Carbon $from, Carbon $to, int $cap = 400): array
    {
        $start = $t->start_date->gt($from) ? $t->start_date : $from;
        $stop  = $t->end_date && $t->end_date->lt($to) ? $t->end_date : $to;
        $out   = [];
        $d     = self::firstDue($t, $start);

        while ($d->lte($stop) && count($out) < $cap) {
            $out[] = $d;
            $d     = self::after($t, $d);
        }

        return $out;
    }

    private static function onDay(Carbon $monthStart, int $day): Carbon
    {
        return $monthStart->copy()->day(max(1, min($day, $monthStart->daysInMonth)));
    }

    /** @return array<int, Carbon> */
    private static function termStarts(int $year, int $offset): array
    {
        return collect([1, 2, 3])->map(fn ($term) => ReportCard::termDates($term, $year)[0]->copy()->startOfDay()->addDays($offset))->all();
    }

    /* ================================================================
     |  Words
     * ================================================================ */

    public static function describe(RecurringTemplate $t): string
    {
        $ordinal = function (int $n): string {
            $suffix = in_array($n % 100, [11, 12, 13], true) ? 'th' : [1 => 'st', 2 => 'nd', 3 => 'rd'][$n % 10] ?? 'th';

            return $n . $suffix;
        };

        $day = (int) $t->day_of_month === 31 ? 'the last day' : 'the ' . $ordinal((int) $t->day_of_month);

        return match ($t->frequency) {
            'weekly'      => 'Every ' . self::DAYS[(int) $t->weekday],
            'fortnightly' => 'Every second ' . self::DAYS[(int) $t->weekday],
            'monthly'     => "Every month on {$day}",
            'bimonthly'   => "Every two months on {$day}",
            'quarterly'   => "Every three months on {$day}",
            'termly'      => 'Every term' . ((int) $t->term_offset > 0 ? ", {$t->term_offset} days after it starts" : ', on the first day'),
            default       => 'Every year on ' . ($t->start_date?->format('j F') ?? '-'),
        };
    }

    public static function label(RecurringTemplate $t, Carbon $due): string
    {
        return match ($t->frequency) {
            'weekly', 'fortnightly' => 'week of ' . $due->format('j M Y'),
            'monthly', 'bimonthly'  => $due->format('F Y'),
            'quarterly'             => 'Q' . (int) ceil($due->month / 3) . ' ' . $due->year,
            'termly'                => 'Term ' . LessonKit::term($due) . ' ' . $due->year,
            default                 => (string) $due->year,
        };
    }

    /** The description for an item: the template's wording with {period}, {month}, {year}, {term} filled in */
    public static function title(RecurringTemplate $t, RecurringOccurrence $o): string
    {
        return strtr($t->description_template ?: $t->name, [
            '{period}' => $o->period_label, '{month}' => $o->due_date->format('F'),
            '{year}' => (string) $o->due_date->year, '{term}' => (string) LessonKit::term($o->due_date),
        ]);
    }

    /* ================================================================
     |  Creating the items that fall due
     * ================================================================ */

    /**
     * Create items for everything due within each template's lead time. Safe to run as often as you like.
     *
     * @return Collection<int, RecurringOccurrence> the items created now
     */
    public static function generate(?RecurringTemplate $only = null, bool $notify = true): Collection
    {
        $created = collect();

        $templates = RecurringTemplate::where('active', true)->when($only, fn ($q) => $q->where('id', $only->id))->get();

        foreach ($templates as $t) {
            $horizon = today()->addDays((int) $t->lead_days);
            $next    = $t->next_due ? $t->next_due->copy() : self::firstDue($t, $t->start_date->gt(today()) ? $t->start_date : today());
            $made    = 0;

            while ($next && $next->lte($horizon) && (! $t->end_date || $next->lte($t->end_date)) && $made < self::CATCH_UP) {
                $item = RecurringOccurrence::firstOrCreate(
                    ['recurring_template_id' => $t->id, 'due_date' => $next->toDateString()],
                    ['period_label' => self::label($t, $next), 'amount' => self::estimate($t), 'status' => 'pending']
                );

                if ($item->wasRecentlyCreated) {
                    $created->push($item);
                }

                $made++;
                $next = self::after($t, $next);
            }

            $t->update([
                'next_due'          => $next && (! $t->end_date || $next->lte($t->end_date)) ? $next->toDateString() : null,
                'last_generated_at' => now(),
            ]);
        }

        if ($notify && $created->isNotEmpty()) {
            self::notify($created);
        }

        return $created;
    }

    /** A variable template is estimated at the last amount actually confirmed, otherwise at the amount typed in */
    private static function estimate(RecurringTemplate $t): float
    {
        if ($t->amount_mode === 'variable') {
            $last = RecurringOccurrence::where('recurring_template_id', $t->id)->where('status', 'confirmed')->orderByDesc('due_date')->value('amount');

            if ($last && $last > 0) {
                return (float) $last;
            }
        }

        return (float) $t->amount;
    }

    /**
     * One digest email to the bursar listing what is new.
     */
    private static function notify(Collection $items): void
    {
        $items->each->load('template');

        $lines = $items->sortBy('due_date')->take(15)->map(fn ($o) => '- ' . $o->due_date->format('D j M') . ': ' . $o->template->name . ' (' . $o->period_label . '), '
            . ($o->template->amount_mode === 'variable' ? 'about ' : '') . 'KES ' . number_format($o->amount, 2) . ($o->template->isExpense() ? ' to pay' : ' to receive'))->implode("\n");

        ExpenseNotices::email(
            Finance::bursars(),
            $items->count() . ($items->count() === 1 ? ' recurring item' : ' recurring items') . ' to confirm',
            "These recurring bills and income are due soon. Check each one and confirm it with the actual amount:\n\n{$lines}"
            . ($items->count() > 15 ? "\n...and " . ($items->count() - 15) . ' more.' : '') . "\n\n" . route('recurring.index')
        );

        RecurringOccurrence::whereIn('id', $items->pluck('id'))->update(['notified_at' => now()]);
    }

    /* ================================================================
     |  Confirming an item
     * ================================================================ */

    /**
     * Turn an expense item into a real expense, with the same rules as recording one by hand.
     * "DUPLICATE:" in an error message means a similar expense exists and needs a second confirmation.
     */
    public static function confirmExpense(RecurringOccurrence $occurrence, array $d, User $user, array $files = []): Expense
    {
        $expense = DB::transaction(function () use ($occurrence, $d, $user, $files) {
            $o = RecurringOccurrence::lockForUpdate()->with('template')->findOrFail($occurrence->id);

            if ($o->status !== 'pending') {
                throw new RuntimeException('This item has already been confirmed or skipped.');
            }

            $t = $o->template;

            if (! $t || ! $t->isExpense()) {
                throw new RuntimeException('This is not an expense item.');
            }

            $amount = round((float) ($d['amount'] ?? 0), 2);

            if ($amount <= 0) {
                throw new RuntimeException('Enter the amount of the bill.');
            }

            $date = Carbon::parse($d['expense_date'] ?? today());

            if ($date->isFuture()) {
                throw new RuntimeException('The expense date cannot be in the future. Use today, or confirm it when the date arrives.');
            }

            $needs  = Finance::needsApproval($amount, $user);
            $payNow = ! empty($d['pay_now']);

            if ($needs && $payNow) {
                throw new RuntimeException('This is above KES ' . number_format(Finance::threshold()) . ', so it needs approval before it can be paid. Confirm it without paying, and pay it once it is approved.');
            }

            $method    = null;
            $reference = null;

            if ($payNow) {
                $method = $d['method'] ?? null;

                if (! $method || ! array_key_exists($method, Finance::METHODS)) {
                    throw new RuntimeException('Choose how it was paid.');
                }

                $reference = strtoupper(trim((string) ($d['reference'] ?? '')));

                if (in_array($method, Finance::NEEDS_REFERENCE, true)) {
                    if ($reference === '') {
                        throw new RuntimeException('Enter the transaction code or cheque number.');
                    }

                    if ($used = Expense::where('status', 'paid')->where('method', $method)->whereRaw('upper(reference) = ?', [$reference])->first()) {
                        throw new RuntimeException("That reference was already used for {$used->number}.");
                    }
                }
            }

            if (empty($d['confirm_duplicate']) && ($same = self::similarExpense($t, $date))) {
                throw new RuntimeException("DUPLICATE: {$same->number} ({$same->description}) was already recorded for this vendor and category this month. Tick the box to record it anyway.");
            }

            $isLead = $user->hasAnyRole(['admin', 'headteacher']);

            $expense = Expense::create([
                'expense_date' => $date, 'term' => LessonKit::term($date), 'year' => $date->year,
                'expense_category_id' => $t->expense_category_id, 'vendor_id' => $t->vendor_id, 'payee' => $t->payee,
                'description' => trim((string) ($d['description'] ?? '')) ?: self::title($t, $o),
                'notes' => filled($d['notes'] ?? null) ? trim($d['notes']) : null,
                'amount' => $amount,
                'status' => $needs ? 'pending' : ($payNow ? 'paid' : 'approved'),
                'method' => $method, 'reference' => $reference ?: null,
                'paid_on' => $payNow ? ($d['paid_on'] ?? today()->toDateString()) : null, 'paid_by' => $payNow ? $user->id : null,
                'created_by' => $user->id,
                'approved_by' => $needs ? null : ($isLead ? $user->id : null), 'approved_at' => $needs ? null : now(),
                'review_note' => $needs ? null : 'Recurring item: ' . $o->period_label,
                'school_class_id' => $t->school_class_id, 'subject_id' => $t->subject_id, 'fee_item_id' => $t->fee_item_id,
                'source' => 'recurring', 'source_key' => 'rec' . $o->id,
            ]);

            $expense->update(['number' => Finance::number($expense)]);

            foreach ($files as $upload) {
                $expense->files()->create(EvidenceImages::store($upload, 'expenses/' . $expense->year . '/' . $expense->id));
            }

            $o->update(['status' => 'confirmed', 'amount' => $amount, 'expense_id' => $expense->id, 'confirmed_by' => $user->id, 'confirmed_at' => now()]);

            return $expense;
        });

        if ($expense->status === 'pending') {
            ExpenseNotices::email(Finance::approvers(), "Expense awaiting your approval: {$expense->number}",
                "{$user->name} confirmed a recurring bill of KES " . number_format((float) $expense->amount, 2) . " for \"{$expense->description}\".\n\n"
                . 'It is above the approval limit of KES ' . number_format(Finance::threshold()) . ".\n\nReview it here:\n" . route('expenses.show', $expense));
        }

        return $expense;
    }

    /**
     * Turn an income item into a real income record, with the same rules as recording one by hand.
     * "CONFLICT:" or "DUPLICATE:" in an error message needs a second confirmation.
     */
    public static function confirmIncome(RecurringOccurrence $occurrence, array $d, User $user, array $files = []): Income
    {
        return DB::transaction(function () use ($occurrence, $d, $user, $files) {
            $o = RecurringOccurrence::lockForUpdate()->with('template')->findOrFail($occurrence->id);

            if ($o->status !== 'pending') {
                throw new RuntimeException('This item has already been confirmed or skipped.');
            }

            $t = $o->template;

            if (! $t || $t->isExpense()) {
                throw new RuntimeException('This is not an income item.');
            }

            $amount = round((float) ($d['amount'] ?? 0), 2);

            if ($amount <= 0) {
                throw new RuntimeException('Enter the amount.');
            }

            $date = Carbon::parse($d['income_date'] ?? $o->due_date);
            $from = $date->copy();
            $to   = (int) $t->hire_days > 1 ? $date->copy()->addDays((int) $t->hire_days - 1) : null;

            if ($t->facility && empty($d['confirm_conflict'])) {
                $clash = OtherIncome::conflicts($t->facility, $from, $to);

                if ($clash->isNotEmpty()) {
                    throw new RuntimeException("CONFLICT: {$t->facility} is already booked on {$from->format('d M')} by "
                        . $clash->map(fn ($b) => $b->payerName())->implode(', ') . '. Tick the box to book it anyway.');
                }
            }

            $receiveNow = ! empty($d['receive_now']);
            $reference  = strtoupper(trim((string) ($d['reference'] ?? '')));

            if ($receiveNow) {
                if (empty($d['method']) || ! array_key_exists($d['method'], Finance::METHODS)) {
                    throw new RuntimeException('Choose how the money was received.');
                }

                if (in_array($d['method'], Finance::NEEDS_REFERENCE, true) && $reference === '') {
                    throw new RuntimeException('Enter the transaction code or cheque number.');
                }

                OtherIncome::checkReference($d['method'], $reference);
            }

            $income = Income::create([
                'income_source_id' => $t->income_source_id, 'income_payer_id' => $t->income_payer_id, 'payer_name' => $t->payer_name,
                'title' => trim((string) ($d['description'] ?? '')) ?: self::title($t, $o),
                'income_date' => $date, 'due_date' => $date, 'term' => LessonKit::term($date), 'year' => $date->year,
                'amount' => $amount, 'in_kind' => false, 'status' => 'expected',
                'facility' => $t->facility, 'hire_from' => $t->facility ? $from : null, 'hire_to' => $t->facility ? $to : null,
                'school_class_id' => $t->school_class_id, 'subject_id' => $t->subject_id,
                'notes' => filled($d['notes'] ?? null) ? trim($d['notes']) : null, 'created_by' => $user->id,
            ]);

            $income->update(['number' => OtherIncome::number($income)]);

            foreach ($files as $upload) {
                $income->files()->create(EvidenceImages::store($upload, 'income/' . $income->year . '/' . $income->id));
            }

            if ($receiveNow) {
                OtherIncome::receive($income, [
                    'amount' => $amount, 'method' => $d['method'], 'reference' => $reference ?: null,
                    'received_on' => $d['received_on'] ?? today()->toDateString(),
                ], $user->id);
            }

            $o->update(['status' => 'confirmed', 'amount' => $amount, 'income_id' => $income->id, 'confirmed_by' => $user->id, 'confirmed_at' => now()]);

            return $income;
        });
    }

    public static function skip(RecurringOccurrence $o, string $reason, User $user): void
    {
        if ($o->status !== 'pending') {
            throw new RuntimeException('This item has already been confirmed or skipped.');
        }

        $o->update(['status' => 'skipped', 'skip_reason' => $reason, 'confirmed_by' => $user->id, 'confirmed_at' => now()]);
    }

    /**
     * Confirm every due item with a fixed amount, leaving them unpaid or unreceived.
     *
     * @return array{done: int, failed: array<int, array{0: string, 1: string}>}
     */
    public static function confirmAllFixed(User $user): array
    {
        $done   = 0;
        $failed = [];

        $items = RecurringOccurrence::with('template')->where('status', 'pending')->whereDate('due_date', '<=', today())->orderBy('due_date')->get()
            ->filter(fn ($o) => $o->template && $o->template->active && $o->template->amount_mode === 'fixed');

        foreach ($items as $o) {
            try {
                if ($o->template->isExpense()) {
                    self::confirmExpense($o, ['amount' => $o->amount, 'expense_date' => min($o->due_date, today())->toDateString()], $user);
                } else {
                    self::confirmIncome($o, ['amount' => $o->amount, 'income_date' => $o->due_date->toDateString()], $user);
                }

                $done++;
            } catch (RuntimeException $e) {
                $failed[] = [$o->template->name . ' (' . $o->period_label . ')', preg_replace('/^(DUPLICATE|CONFLICT): /', '', $e->getMessage())];
            }
        }

        return ['done' => $done, 'failed' => $failed];
    }

    /**
     * A monthly (or longer) bill for the same vendor and category already recorded this month.
     */
    private static function similarExpense(RecurringTemplate $t, Carbon $date): ?Expense
    {
        if (in_array($t->frequency, ['weekly', 'fortnightly'], true)) {
            return null;
        }

        return Expense::whereNotIn('status', ['void', 'rejected'])
            ->where('expense_category_id', $t->expense_category_id)
            ->when($t->vendor_id, fn ($q) => $q->where('vendor_id', $t->vendor_id), fn ($q) => $q->where('payee', $t->payee))
            ->whereYear('expense_date', $date->year)->whereMonth('expense_date', $date->month)
            ->first();
    }

    /* ================================================================
     |  Planning
     * ================================================================ */

    /**
     * What the active templates add up to in a year, per term.
     *
     * @return array{expense: Collection, income: Collection}
     */
    public static function planned(int $year): array
    {
        $rows = RecurringTemplate::with(['category', 'vendor', 'source', 'payer'])->where('active', true)->orderBy('name')->get()->map(function ($t) use ($year) {
            $dates  = self::dates($t, Carbon::create($year, 1, 1), Carbon::create($year, 12, 31));
            $amount = self::estimate($t);
            $terms  = [1 => 0.0, 2 => 0.0, 3 => 0.0];

            foreach ($dates as $d) {
                $terms[LessonKit::term($d)] += $amount;
            }

            return ['template' => $t, 'count' => count($dates), 'amount' => $amount, 'total' => round($amount * count($dates), 2), 'terms' => array_map(fn ($v) => round($v, 2), $terms)];
        })->filter(fn ($r) => $r['count'] > 0)->values();

        return [
            'expense' => $rows->filter(fn ($r) => $r['template']->isExpense())->values(),
            'income'  => $rows->reject(fn ($r) => $r['template']->isExpense())->values(),
        ];
    }

    /**
     * Fill empty budget cells from the planned recurring bills. Figures already entered are never changed.
     */
    public static function fillBudgets(int $year): int
    {
        $sums = [];

        foreach (self::planned($year)['expense'] as $r) {
            $category = $r['template']->expense_category_id;

            foreach ($r['terms'] as $term => $amount) {
                $sums[$category][$term] = ($sums[$category][$term] ?? 0) + $amount;
            }
        }

        $filled = 0;

        foreach ($sums as $category => $terms) {
            foreach ($terms as $term => $amount) {
                if ($amount <= 0) {
                    continue;
                }

                $row = ExpenseBudget::firstOrNew(['year' => $year, 'term' => $term, 'expense_category_id' => $category]);

                if (! $row->exists || (float) $row->amount <= 0) {
                    $row->amount = round($amount, 2);
                    $row->save();
                    $filled++;
                }
            }
        }

        return $filled;
    }

    /* ================================================================
     |  Numbers for the pages
     * ================================================================ */

    public static function counts(): array
    {
        return [
            'due'      => RecurringOccurrence::where('status', 'pending')->whereDate('due_date', '<=', today())->count(),
            'upcoming' => RecurringOccurrence::where('status', 'pending')->whereDate('due_date', '>', today())->count(),
        ];
    }
}
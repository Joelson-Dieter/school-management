<?php

namespace App\Support\Donors;

use App\Models\Income;
use App\Models\IncomePayer;
use App\Models\Pledge;
use App\Models\User;
use App\Support\LessonKit;
use App\Support\OtherIncome;
use App\Support\ReportCard;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Pledges
{
    /** The due dates of each instalment */
    public static function dates(string $frequency, Carbon $first, int $n): array
    {
        $out = [];

        for ($i = 0; $i < $n; $i++) {
            $out[] = match ($frequency) {
                'monthly' => $first->copy()->addMonthsNoOverflow($i),
                'yearly'  => $first->copy()->addYearsNoOverflow($i),
                'termly'  => self::termStart($first, $i),
                default   => $first->copy(),
            };
        }

        return $out;
    }

    private static function termStart(Carbon $first, int $i): Carbon
    {
        $starts = [];

        foreach (range($first->year - 1, $first->year + 5) as $year) {
            foreach ([1, 2, 3] as $term) {
                $starts[] = ReportCard::termDates($term, $year)[0]->copy()->startOfDay();
            }
        }

        usort($starts, fn ($a, $b) => $a->timestamp <=> $b->timestamp);

        $after = array_values(array_filter($starts, fn ($d) => $d->gte($first->copy()->startOfDay())));

        return $after[$i] ?? $first->copy()->addMonthsNoOverflow(4 * $i);
    }

    /**
     * Record a pledge and create one expected income for each instalment.
     */
    public static function create(IncomePayer $payer, array $d, User $by): Pledge
    {
        return DB::transaction(function () use ($payer, $d, $by) {
            $n     = max(1, (int) $d['instalments']);
            $total = round((float) $d['total'], 2);
            $freq  = $n === 1 ? 'once' : $d['frequency'];

            $pledge = Pledge::create([
                'income_payer_id' => $payer->id, 'campaign_id' => $d['campaign_id'] ?? null, 'income_source_id' => $d['income_source_id'],
                'title' => trim($d['title']), 'total' => $total, 'instalments' => $n, 'frequency' => $freq, 'first_due' => $d['first_due'],
                'restricted' => ! empty($d['restricted']), 'purpose' => ! empty($d['restricted']) ? ($d['purpose'] ?? null) : null,
                'notes' => $d['notes'] ?? null, 'status' => 'active', 'created_by' => $by->id,
            ]);

            $pledge->update(['number' => 'PLG-' . now()->year . '-' . str_pad((string) $pledge->id, 5, '0', STR_PAD_LEFT)]);

            $each  = round($total / $n, 2);
            $dates = self::dates($freq, Carbon::parse($d['first_due']), $n);
            $today = today();

            foreach ($dates as $i => $due) {
                $amount = $i === $n - 1 ? round($total - $each * ($n - 1), 2) : $each;

                $income = Income::create([
                    'income_source_id' => $d['income_source_id'], 'income_payer_id' => $payer->id,
                    'title' => $pledge->title . ($n > 1 ? ' (instalment ' . ($i + 1) . ' of ' . $n . ')' : ''),
                    'description' => "From pledge {$pledge->number}.", 'income_date' => $today, 'due_date' => $due,
                    'term' => LessonKit::term($today), 'year' => $today->year, 'amount' => $amount, 'in_kind' => false, 'status' => 'expected',
                    'restricted' => $pledge->restricted, 'purpose' => $pledge->purpose, 'pledge_id' => $pledge->id,
                    'campaign_id' => $pledge->campaign_id, 'instalment_no' => $i + 1, 'created_by' => $by->id,
                ]);

                $income->update(['number' => OtherIncome::number($income)]);
            }

            return $pledge;
        });
    }

    public static function cancel(Pledge $pledge, string $reason): int
    {
        if ($pledge->status === 'cancelled') {
            throw new RuntimeException('This pledge is already cancelled.');
        }

        return DB::transaction(function () use ($pledge, $reason) {
            $n = 0;

            foreach ($pledge->incomes()->whereIn('status', ['expected'])->get() as $income) {
                $income->update(['status' => 'cancelled', 'cancel_reason' => 'Pledge cancelled: ' . $reason, 'cancelled_at' => now()]);
                $n++;
            }

            $pledge->update(['status' => 'cancelled', 'cancel_reason' => $reason]);

            return $n;
        });
    }

    /**
     * Where a pledge stands, worked out from the incomes it created.
     */
    public static function summary(Pledge $pledge): array
    {
        $incomes = $pledge->incomes()->withSum(['receipts as received' => fn ($q) => $q->where('status', 'valid')], 'amount')->get();

        $live     = $incomes->where('status', '!=', 'cancelled');
        $received = round((float) $live->sum(fn ($i) => (float) ($i->received ?? 0)), 2);
        $promised = round((float) $live->sum('amount'), 2);

        if ($pledge->status === 'active' && $live->isNotEmpty() && $live->every(fn ($i) => $i->status === 'received')) {
            $pledge->update(['status' => 'fulfilled']);
        }

        return [
            'incomes' => $incomes, 'received' => $received, 'promised' => $promised, 'outstanding' => max(0, round($promised - $received, 2)),
            'overdue' => $live->filter(fn ($i) => $i->due_date && $i->due_date->lt(today()) && in_array($i->status, ['expected', 'partial'], true))->count(),
        ];
    }
}
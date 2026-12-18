<?php

namespace App\Support\Statement;

use App\Models\Asset;
use App\Models\Expense;
use App\Models\MaintenanceJob;
use App\Models\MaintenancePlan;
use App\Models\StockTake;
use App\Support\Assets\Assets;
use App\Support\Stores\Feeding;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Stock, assets and maintenance for the term statement, worked out as at a date.
 * Everything returned is plain arrays and numbers, so it can be frozen with an approved statement.
 */
class StatementExtras
{
    public static function build(Carbon $from, Carbon $asAt, int $term, int $year, $categories): array
    {
        $open = $from->copy()->subDay()->startOfDay();

        $stores      = self::stores($from, $asAt, $open, $term, $year);
        $assets      = self::assets($from, $asAt, $open);
        $maintenance = self::maintenance($from, $asAt, collect($categories));

        $checks = [];

        if ($assets['capital']['unregistered_count'] > 0) {
            $checks[] = ['level' => 'warn', 'text' => $assets['capital']['unregistered_count'] . ' capital purchase(s) made this term (KES ' . number_format($assets['capital']['unregistered_amount'], 2)
                . ') are not registered as assets, so the asset figures are incomplete. Register them under Assets.'];
        }

        if ($assets['no_date'] > 0) {
            $checks[] = ['level' => 'info', 'text' => $assets['no_date'] . ' asset(s) have no purchase date, so they are counted from before the term and are not depreciated.'];
        }

        if (abs($assets['cost_check']) > 1) {
            $checks[] = ['level' => 'warn', 'text' => 'The asset cost roll-forward is out by KES ' . number_format(abs($assets['cost_check']), 2) . '. Check for assets whose quantity or cost was changed after they were registered.'];
        }

        if ($stores['closing'] > 0 && ! $stores['last_take']) {
            $checks[] = ['level' => 'info', 'text' => 'No stock take has been recorded. Stock is shown from the records only. Count the stores and apply a stock take to confirm it.'];
        }

        if (abs($stores['check']) > 1) {
            $checks[] = ['level' => 'warn', 'text' => 'The stock roll-forward is out by KES ' . number_format(abs($stores['check']), 2) . '. Check the stock records.'];
        }

        return ['stores' => $stores, 'assets' => $assets, 'maintenance' => $maintenance, 'checks' => $checks];
    }

    /* ================================================================
     |  Stock
     * ================================================================ */

    private static function stores(Carbon $from, Carbon $asAt, Carbon $open, int $term, int $year): array
    {
        $f = $from->toDateString();
        $t = $asAt->toDateString();

        $valueAt = fn (Carbon $d) => round((float) DB::table('stock_movements')->whereDate('moved_on', '<=', $d->toDateString())->sum('value'), 2);

        $opening = $valueAt($open);
        $closing = $valueAt($asAt);

        $by = DB::table('stock_movements')->whereBetween('moved_on', [$f, $t])->selectRaw('type, sum(value) as v')->groupBy('type')->pluck('v', 'type');

        $lines = [
            ['label' => 'Received (deliveries)', 'value' => round((float) ($by['receipt'] ?? 0), 2)],
            ['label' => 'Used in meals', 'value' => round((float) ($by['meal'] ?? 0), 2)],
            ['label' => 'Issued to teachers and departments', 'value' => round((float) ($by['issue'] ?? 0), 2)],
            ['label' => 'Written off (spoiled or expired)', 'value' => round((float) ($by['wastage'] ?? 0), 2)],
            ['label' => 'Stock-take adjustments', 'value' => round((float) ($by['adjustment'] ?? 0), 2)],
            ['label' => 'Reversals and corrections', 'value' => round((float) ($by['reversal'] ?? 0), 2)],
        ];

        $byCategory = DB::table('stock_movements as m')->join('stock_items as i', 'i.id', '=', 'm.stock_item_id')->join('stock_categories as c', 'c.id', '=', 'i.stock_category_id')
            ->whereDate('m.moved_on', '<=', $t)->selectRaw('c.name, c.is_food, sum(m.value) as v')->groupBy('c.id', 'c.name', 'c.is_food')
            ->havingRaw('abs(sum(m.value)) > 0.004')->orderByDesc('v')->get()
            ->map(fn ($r) => ['name' => $r->name, 'food' => (bool) $r->is_food, 'value' => round((float) $r->v, 2)])->all();

        $items = DB::table('stock_movements')->whereDate('moved_on', '<=', $t)->select('stock_item_id')->groupBy('stock_item_id')->havingRaw('sum(quantity) > 0.0005')->get()->count();

        $report = Feeding::report($term, $year);

        return [
            'opening' => $opening, 'closing' => $closing, 'lines' => $lines, 'check' => round($closing - ($opening + array_sum(array_column($lines, 'value'))), 2),
            'by_category' => $byCategory, 'food' => round((float) collect($byCategory)->where('food', true)->sum('value'), 2), 'other' => round((float) collect($byCategory)->where('food', false)->sum('value'), 2),
            'items' => $items, 'last_take' => StockTake::where('taken_on', '<=', $t)->max('taken_on'),
            'feeding' => ['servings' => (int) $report['servings'], 'days' => (int) $report['days'], 'cost' => (float) $report['cost'], 'per_serving' => $report['per_serving'],
                'fees_billed' => $report['fees_billed'], 'fee_item' => $report['fee_item']],
        ];
    }

    /* ================================================================
     |  Assets
     * ================================================================ */

    private static function assets(Carbon $from, Carbon $asAt, Carbon $open): array
    {
        $epoch = Carbon::create(1970, 1, 1)->startOfDay();
        $all   = Asset::with('category')->get();

        // An asset with no purchase date is treated as owned from before the term, and is not depreciated
        $acq  = fn (Asset $a) => $a->purchase_date ? $a->purchase_date->copy()->startOfDay() : $epoch;
        $gone = fn (Asset $a) => $a->status === 'disposed' ? ($a->disposal_on ?? $a->disposal_approved_at ?? $asAt)->copy()->startOfDay() : null;
        $held = function (Asset $a, Carbon $d) use ($acq, $gone) {
            $g = $gone($a);

            return $acq($a)->lte($d) && (! $g || $g->gt($d));
        };

        $at = function (Carbon $d) use ($all, $held) {
            $cost = $accum = 0.0;

            foreach ($all as $a) {
                if ($held($a, $d)) {
                    $v = Assets::value($a, $d);
                    $cost += $v['cost'];
                    $accum += $v['accum'];
                }
            }

            return ['cost' => round($cost, 2), 'accum' => round($accum, 2), 'nbv' => round($cost - $accum, 2)];
        };

        $o = $at($open);
        $c = $at($asAt);

        $addCost = $addQty = $dispCost = $dispAccum = $dispQty = $proceeds = 0.0;

        foreach ($all as $a) {
            if ($a->purchase_date && $acq($a)->between($from, $asAt)) {
                $addCost += $a->totalCost();
                $addQty  += $a->quantity;
            }

            $g = $gone($a);

            if ($g && $g->between($from, $asAt)) {
                $dispCost  += $a->totalCost();
                $dispAccum += Assets::value($a, $g)['accum'];
                $dispQty   += $a->quantity;
                $proceeds  += (float) $a->disposal_proceeds;
            }
        }

        $charge = round($c['accum'] - $o['accum'] + $dispAccum, 2);

        $heldNow = $all->filter(fn ($a) => $held($a, $asAt));

        $byCategory = $heldNow->groupBy(fn ($a) => $a->category?->name ?? 'Other')->map(function ($g, $name) use ($asAt) {
            $vals = $g->map(fn ($a) => Assets::value($a, $asAt));

            return ['name' => $name, 'count' => (int) $g->sum('quantity'), 'cost' => round($vals->sum('cost'), 2), 'accum' => round($vals->sum('accum'), 2), 'nbv' => round($vals->sum('nbv'), 2)];
        })->sortBy('name')->values()->all();

        $cap = Expense::whereIn('status', ['approved', 'paid'])->whereBetween('expense_date', [$from->toDateString(), $asAt->toDateString()])->whereHas('category', fn ($q) => $q->where('kind', 'capital'))->get();
        $registered = Asset::whereIn('expense_id', $cap->pluck('id'))->pluck('expense_id')->unique();
        $unreg = $cap->whereNotIn('id', $registered);

        return [
            'opening' => $o, 'closing' => $c,
            'additions' => ['qty' => (int) $addQty, 'cost' => round($addCost, 2)],
            'disposals' => ['qty' => (int) $dispQty, 'cost' => round($dispCost, 2), 'nbv' => round($dispCost - $dispAccum, 2), 'proceeds' => round($proceeds, 2)],
            'depreciation' => $charge,
            'cost_check' => round($c['cost'] - ($o['cost'] + $addCost - $dispCost), 2),
            'by_category' => $byCategory,
            'condition' => $heldNow->groupBy('condition_rating')->map(fn ($g) => (int) $g->sum('quantity'))->all(),
            'count' => (int) $heldNow->sum('quantity'),
            'no_date' => (int) $heldNow->filter(fn ($a) => ! $a->purchase_date)->sum('quantity'),
            'capital' => ['total' => round((float) $cap->sum('amount'), 2), 'registered_count' => $registered->count(), 'unregistered_count' => $unreg->count(), 'unregistered_amount' => round((float) $unreg->sum('amount'), 2)],
        ];
    }

    /* ================================================================
     |  Repairs and maintenance
     * ================================================================ */

    private static function maintenance(Carbon $from, Carbon $asAt, Collection $categories): array
    {
        $f = $from->toDateString();
        $t = $asAt->toDateString();

        $row = $categories->firstWhere('name', 'Repairs and maintenance');

        $paid      = round((float) ($row['paid'] ?? 0), 2);
        $committed = round((float) ($row['committed'] ?? 0), 2);

        $done = MaintenanceJob::where('status', 'done')->whereBetween('completed_on', [$f, $t]);

        $open = MaintenanceJob::where('status', '!=', 'cancelled')->whereDate('reported_on', '<=', $t)->where(fn ($q) => $q->whereNull('completed_on')->orWhereDate('completed_on', '>', $t));

        return [
            'paid' => $paid, 'committed' => $committed, 'total' => round($paid + $committed, 2),
            'budget' => round((float) ($row['budget'] ?? 0), 2), 'percent' => $row['percent'] ?? null,
            'from_jobs' => round((float) Expense::where('source', 'maintenance')->whereIn('status', ['approved', 'paid'])->whereBetween('expense_date', [$f, $t])->sum('amount'), 2),
            'reported' => MaintenanceJob::whereBetween('reported_on', [$f, $t])->count(),
            'completed' => (clone $done)->count(), 'completed_cost' => round((float) (clone $done)->sum('actual_cost'), 2),
            'open' => (clone $open)->count(), 'open_urgent' => (clone $open)->where('priority', 'urgent')->count(),
            'open_overdue' => (clone $open)->whereNotNull('due_on')->whereDate('due_on', '<', $t)->count(),
            'plans_overdue' => MaintenancePlan::where('active', true)->whereDate('next_due_on', '<', $t)->count(),
            'top' => (clone $done)->with(['asset', 'location'])->whereNotNull('actual_cost')->orderByDesc('actual_cost')->limit(5)->get()
                ->map(fn ($j) => ['number' => $j->number, 'title' => Str::limit((string) $j->title, 50), 'where' => $j->asset?->tag ?? ($j->location?->name ?? '-'),
                    'date' => $j->completed_on->format('j M Y'), 'cost' => (float) $j->actual_cost])->all(),
        ];
    }
}
<?php

namespace App\Support\Stores;

use App\Models\FeedingEnrolment;
use App\Models\FeeItem;
use App\Models\LearnerWelfareProfile;
use App\Models\MealService;
use App\Models\MealServiceItem;
use App\Models\MealType;
use App\Models\MenuPlan;
use App\Models\Recipe;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\ReportCard;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Feeding
{
    /* ================================================================
     |  Who eats
     * ================================================================ */

    public static function enrolledCount(): int
    {
        return FeedingEnrolment::whereHas('student', fn ($q) => $q->where('status', 'active'))->count();
    }

    /**
     * A sensible number of servings for a day: learners enrolled, less those marked absent that day.
     *
     * @return array{enrolled: int, absent: int, servings: int}
     */
    public static function defaultServings(Carbon $date): array
    {
        $ids = FeedingEnrolment::whereHas('student', fn ($q) => $q->where('status', 'active'))->pluck('student_id');

        $absent = DB::table('attendance_records as ar')->join('attendances as a', 'a.id', '=', 'ar.attendance_id')
            ->whereDate('a.date', $date->toDateString())->where('ar.status', 'absent')->whereIn('ar.student_id', $ids)->distinct()->count('ar.student_id');

        return ['enrolled' => $ids->count(), 'absent' => $absent, 'servings' => max(0, $ids->count() - $absent)];
    }

    /** Enrolled learners with a diet note or a food allergy, for the kitchen */
    public static function dietAlerts(): Collection
    {
        $profiles = LearnerWelfareProfile::whereNotNull('allergies')->pluck('allergies', 'student_id');

        return FeedingEnrolment::with('student.section.schoolClass')->whereHas('student', fn ($q) => $q->where('status', 'active'))->get()
            ->map(fn ($e) => [
                'student' => $e->student, 'diet' => $e->diet_note, 'allergy' => filled($profiles[$e->student_id] ?? null) ? $profiles[$e->student_id] : null,
            ])
            ->filter(fn ($r) => $r['diet'] || $r['allergy'])->sortBy(fn ($r) => $r['student']->first_name)->values();
    }

    /* ================================================================
     |  Recording a meal
     * ================================================================ */

    /**
     * Record a meal and use up the stock. Nothing is saved if any ingredient is short.
     *
     * @param array $d served_on, meal_type_id, recipe_id, servings, notes, qty[stock_item_id => used quantity]
     */
    public static function record(array $d, User $by): MealService
    {
        $date     = Carbon::parse($d['served_on']);
        $servings = (int) $d['servings'];

        if (MealService::where('served_on', $date->toDateString())->where('meal_type_id', $d['meal_type_id'])->where('status', 'posted')->exists()) {
            throw new RuntimeException('This meal has already been recorded for that day. Void it first if you need to record it again.');
        }

        $recipe = ! empty($d['recipe_id']) ? Recipe::with('items.item')->find($d['recipe_id']) : null;

        return DB::transaction(function () use ($d, $by, $date, $servings, $recipe) {
            $service = MealService::create([
                'served_on' => $date, 'meal_type_id' => $d['meal_type_id'], 'recipe_id' => $recipe?->id, 'servings' => $servings,
                'enrolled' => self::defaultServings($date)['enrolled'], 'notes' => $d['notes'] ?? null, 'status' => 'posted', 'recorded_by' => $by->id,
            ]);

            $cost  = 0.0;
            $short = [];

            foreach ($recipe?->items ?? [] as $ri) {
                $expected = round($ri->qty_per_100 * $servings / 100, 3);
                $given    = $d['qty'][$ri->stock_item_id] ?? null;
                $used     = $given === null || $given === '' ? $expected : round((float) $given, 3);

                if ($used <= 0) {
                    MealServiceItem::create(['meal_service_id' => $service->id, 'stock_item_id' => $ri->stock_item_id, 'expected_qty' => $expected, 'used_qty' => 0, 'cost' => 0]);

                    continue;
                }

                try {
                    $movement = Stock::consume($ri->item, $used, 'meal', ['moved_on' => $date, 'meal_service_id' => $service->id], $by);
                } catch (InsufficientStock $e) {
                    $short[] = $e->getMessage();

                    continue;
                }

                $c     = abs((float) $movement->value);
                $cost += $c;

                MealServiceItem::create(['meal_service_id' => $service->id, 'stock_item_id' => $ri->stock_item_id, 'expected_qty' => $expected, 'used_qty' => $used, 'cost' => $c]);
            }

            if ($short) {
                throw new RuntimeException(implode(' ', $short) . ' Receive stock first, or reduce the servings.');
            }

            $service->update(['cost' => round($cost, 2), 'cost_per_serving' => $servings > 0 ? round($cost / $servings, 2) : 0]);

            return $service;
        });
    }

    public static function void(MealService $service, string $reason, User $by): void
    {
        DB::transaction(function () use ($service, $reason, $by) {
            $service = MealService::lockForUpdate()->findOrFail($service->id);

            if ($service->isVoid()) {
                throw new RuntimeException('This meal is already void.');
            }

            foreach (StockMovement::where('meal_service_id', $service->id)->where('type', 'meal')->get() as $m) {
                Stock::reverse($m, $by, 'meal voided');
            }

            $service->update(['status' => 'void', 'void_reason' => $reason, 'voided_by' => $by->id, 'voided_at' => now()]);
        });
    }

    /* ================================================================
     |  Looking ahead
     * ================================================================ */

    /**
     * What the weekly menu needs over the next school days, against what is in stock.
     *
     * @return array{dates: array, rows: Collection, enrolled: int}
     */
    public static function forecast(int $days): array
    {
        $plan     = MenuPlan::with('recipe.items.item')->get()->groupBy('weekday');
        $enrolled = self::enrolledCount();
        $buffer   = 1 + (float) config('stores.servings_buffer', 5) / 100;
        $need     = [];
        $dates    = [];
        $d        = today()->copy();

        while (count($dates) < $days) {
            $d = $d->copy()->addDay();

            if (! \App\Support\Calendar\SchoolCalendar::isSchoolDay($d)) {
                continue;
            }

            $dates[] = $d;

            foreach ($plan->get($d->dayOfWeekIso, []) as $entry) {
                foreach ($entry->recipe?->items ?? [] as $ri) {
                    $need[$ri->stock_item_id] = ($need[$ri->stock_item_id] ?? 0) + $ri->qty_per_100 * $enrolled * $buffer / 100;
                }
            }
        }

        $usage = self::dailyUsage();

        $rows = StockItem::with('category')->whereIn('id', array_keys($need))->get()->map(function ($item) use ($need, $usage) {
            $needed = round($need[$item->id], 3);
            $daily  = $usage[$item->id] ?? null;

            return [
                'item' => $item, 'needed' => $needed, 'stock' => $item->qty, 'short' => round(max(0, $needed - $item->qty), 3),
                'cover' => $daily && $daily > 0 ? round($item->qty / $daily, 1) : null,
            ];
        })->sortByDesc('short')->values();

        return ['dates' => $dates, 'rows' => $rows, 'enrolled' => $enrolled];
    }

    /** Average used per day on days meals were served, over the last 14 days: item id => quantity */
    public static function dailyUsage(): array
    {
        $days = (int) DB::table('stock_movements')->where('type', 'meal')->whereDate('moved_on', '>=', today()->subDays(14))->distinct()->count('moved_on');

        if ($days === 0) {
            return [];
        }

        return DB::table('stock_movements')->where('type', 'meal')->whereDate('moved_on', '>=', today()->subDays(14))
            ->selectRaw('stock_item_id, -sum(quantity) as used')->groupBy('stock_item_id')->get()
            ->mapWithKeys(fn ($r) => [$r->stock_item_id => (float) $r->used / $days])->all();
    }

    /* ================================================================
     |  Reporting
     * ================================================================ */

    public static function report(int $term, int $year): array
    {
        [$from, $to] = ReportCard::termDates($term, $year);

        $f = $from->toDateString();
        $t = $to->toDateString();

        $services = MealService::with('mealType')->where('status', 'posted')->whereBetween('served_on', [$f, $t])->get();

        $totalServings = (int) $services->sum('servings');
        $totalCost     = round((float) $services->sum('cost'), 2);
        $days          = $services->pluck('served_on')->map(fn ($d) => $d->toDateString())->unique()->count();

        $items = DB::table('meal_service_items as mi')->join('meal_services as s', 's.id', '=', 'mi.meal_service_id')->join('stock_items as i', 'i.id', '=', 'mi.stock_item_id')
            ->where('s.status', 'posted')->whereBetween('s.served_on', [$f, $t])
            ->selectRaw('i.name, i.unit, sum(mi.expected_qty) as expected, sum(mi.used_qty) as used, sum(mi.cost) as cost')->groupBy('i.id', 'i.name', 'i.unit')->orderByDesc('cost')->get();

        $wastage = DB::table('stock_movements as m')->join('stock_items as i', 'i.id', '=', 'm.stock_item_id')->where('m.type', 'wastage')->whereBetween('m.moved_on', [$f, $t])
            ->selectRaw('i.name, i.unit, -sum(m.quantity) as qty, -sum(m.value) as value')->groupBy('i.id', 'i.name', 'i.unit')->orderByDesc('value')->get();

        $feeId = config('stores.feeding_fee_item') ?: FeeItem::where('name', 'like', '%feeding%')->orWhere('name', 'like', '%lunch%')->orWhere('name', 'like', '%meal%')->value('id');

        $feesBilled = $feeId ? round((float) DB::table('invoice_items as ii')->join('invoices as i', 'i.id', '=', 'ii.invoice_id')
            ->where('i.term', $term)->where('i.year', $year)->where('i.status', '!=', 'void')->where('ii.fee_item_id', $feeId)
            ->selectRaw('sum(ii.amount) as t')->value('t'), 2) : null;

        return [
            'from' => $from, 'to' => $to, 'term' => $term, 'year' => $year,
            'servings' => $totalServings, 'cost' => $totalCost, 'days' => $days,
            'per_serving' => $totalServings > 0 ? round($totalCost / $totalServings, 2) : null,
            'avg_fed' => $days > 0 ? (int) round($totalServings / max(1, $services->groupBy(fn ($s) => $s->served_on->toDateString() . $s->meal_type_id)->count()) ) : null,
            'by_month' => $services->groupBy(fn ($s) => $s->served_on->format('Y-m'))->map(fn ($g, $m) => [
                'label' => Carbon::createFromFormat('Y-m', $m)->format('F Y'), 'servings' => (int) $g->sum('servings'), 'cost' => round((float) $g->sum('cost'), 2),
            ])->sortKeys()->values()->all(),
            'by_meal' => $services->groupBy('meal_type_id')->map(fn ($g) => [
                'name' => $g->first()->mealType?->name, 'servings' => (int) $g->sum('servings'), 'cost' => round((float) $g->sum('cost'), 2),
            ])->values()->all(),
            'items' => $items, 'wastage' => $wastage, 'wastage_value' => round((float) $wastage->sum('value'), 2),
            'fees_billed' => $feesBilled, 'fee_item' => $feeId ? FeeItem::find($feeId)?->name : null,
            'stock_value' => Stock::value(), 'enrolled' => self::enrolledCount(),
        ];
    }
}
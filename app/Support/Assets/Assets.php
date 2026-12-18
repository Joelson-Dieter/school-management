<?php

namespace App\Support\Assets;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetEvent;
use App\Models\AssetVerification;
use App\Models\Expense;
use App\Models\Income;
use App\Models\IncomeSource;
use App\Models\MaintenanceJob;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Support\EvidenceImages;
use App\Support\ExpenseNotices;
use App\Support\LessonKit;
use App\Support\OtherIncome;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Assets
{
    public static function event(Asset $a, string $type, string $summary, ?User $by, ?string $detail = null): AssetEvent
    {
        return AssetEvent::create(['asset_id' => $a->id, 'type' => $type, 'summary' => mb_substr($summary, 0, 255), 'detail' => $detail, 'user_id' => $by?->id, 'event_on' => today()]);
    }

    private static function cond(?string $c): string { return config('assets.conditions.' . $c . '.0', (string) $c); }

    public static function nextTag(AssetCategory $c): string
    {
        $last = Asset::where('tag', 'like', $c->prefix . '-%')->orderByDesc('id')->value('tag');

        return $c->prefix . '-' . str_pad((string) ($last ? (int) substr($last, strlen($c->prefix) + 1) + 1 : 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Register one record for a group, or a separate tagged record for each item.
     *
     * @return Collection<int, Asset>
     */
    public static function create(array $d, User $by): Collection
    {
        return DB::transaction(function () use ($d, $by) {
            $category = AssetCategory::lockForUpdate()->findOrFail($d['asset_category_id']);
            $each     = ($d['tagging'] ?? 'group') === 'each' && (int) $d['quantity'] > 1;
            $copies   = $each ? min(200, (int) $d['quantity']) : 1;
            $qty      = $each ? 1 : max(1, (int) $d['quantity']);
            $made     = collect();

            $data = collect($d)->only(['name', 'asset_category_id', 'location_id', 'custodian_id', 'custodian_note', 'make', 'model', 'serial', 'description', 'unit_cost', 'purchase_date', 'funding',
                'vendor_id', 'expense_id', 'income_id', 'warranty_until', 'useful_life_years', 'residual_percent', 'condition_rating', 'status', 'notes'])->all();

            for ($i = 0; $i < $copies; $i++) {
                $asset = Asset::create($data + ['tag' => self::nextTag($category), 'quantity' => $qty, 'condition_checked_on' => today(), 'created_by' => $by->id]);

                if ($each) {
                    $asset->update(['serial' => null]);
                }

                self::event($asset, 'created', 'Registered' . ($asset->location_id ? ' in ' . $asset->location?->name : ''), $by);
                $made->push($asset);
            }

            return $made;
        });
    }

    public static function attach(Asset $asset, array $files, string $kind, User $by): void
    {
        foreach ($files as $upload) {
            $asset->files()->create(EvidenceImages::store($upload, 'assets/' . $asset->id) + ['kind' => $kind, 'uploaded_by' => $by->id]);
        }
    }

    /* ================================================================
     |  Moving, splitting, condition
     * ================================================================ */

    /** Part of a group becomes its own record, with its own tag */
    public static function split(Asset $asset, int $qty, User $by): Asset
    {
        $copy           = $asset->replicate();
        $copy->tag      = self::nextTag($asset->category);
        $copy->quantity = $qty;
        $copy->parent_id = $asset->id;
        $copy->save();

        $asset->update(['quantity' => $asset->quantity - $qty]);

        self::event($asset, 'split', "{$qty} split off as {$copy->tag}", $by);
        self::event($copy, 'split', "Split from {$asset->tag} ({$qty} of " . ($asset->quantity + $qty) . ')', $by);

        return $copy;
    }

    public static function move(Asset $asset, array $d, User $by): Asset
    {
        return DB::transaction(function () use ($asset, $d, $by) {
            $asset = Asset::lockForUpdate()->findOrFail($asset->id);

            if ($asset->status === 'disposed') {
                throw new RuntimeException('A disposed asset cannot be moved.');
            }

            $qty = (int) ($d['quantity'] ?? $asset->quantity);

            if ($qty < 1 || $qty > $asset->quantity) {
                throw new RuntimeException("Enter a quantity from 1 to {$asset->quantity}.");
            }

            $from   = $asset->location?->name ?? 'nowhere';
            $target = $qty < $asset->quantity ? self::split($asset, $qty, $by) : $asset;

            $target->update(['location_id' => $d['location_id'] ?? null, 'custodian_id' => $d['custodian_id'] ?? null, 'custodian_note' => $d['custodian_note'] ?? null]);
            $target->refresh();

            self::event($target, 'moved', "Moved from {$from} to " . ($target->location?->name ?? 'nowhere') . ($target->custodian ? ', held by ' . $target->custodian->name : ''), $by, $d['note'] ?? null);

            return $target;
        });
    }

    public static function setCondition(Asset $a, string $rating, ?string $note, User $by): void
    {
        $old = $a->condition_rating;

        $a->update(['condition_rating' => $rating, 'condition_checked_on' => today()]);

        if ($old !== $rating) {
            self::event($a, 'condition', 'Condition: ' . self::cond($old) . ' to ' . self::cond($rating), $by, $note);
        }
    }

    /* ================================================================
     |  Disposal: requested by one person, approved by another
     * ================================================================ */

    public static function requestDisposal(Asset $asset, array $d, User $by): Asset
    {
        $target = DB::transaction(function () use ($asset, $d, $by) {
            $asset = Asset::lockForUpdate()->findOrFail($asset->id);

            if (in_array($asset->status, ['disposed', 'disposal_requested'], true)) {
                throw new RuntimeException('This asset already has a disposal ' . ($asset->status === 'disposed' ? 'recorded.' : 'waiting for approval.'));
            }

            $qty = (int) ($d['quantity'] ?? $asset->quantity);

            if ($qty < 1 || $qty > $asset->quantity) {
                throw new RuntimeException("Enter a quantity from 1 to {$asset->quantity}.");
            }

            $target = $qty < $asset->quantity ? self::split($asset, $qty, $by) : $asset;

            $target->update([
                'status_before' => $target->status, 'status' => 'disposal_requested', 'disposal_reason' => $d['reason'], 'disposal_on' => $d['disposal_on'],
                'disposal_proceeds' => $d['proceeds'] ?? null, 'disposal_note' => $d['note'] ?? null, 'disposal_requested_by' => $by->id, 'disposal_requested_at' => now(),
            ]);

            self::event($target, 'disposal', 'Disposal requested: ' . config('assets.disposal_reasons.' . $d['reason'], $d['reason']), $by, $d['note'] ?? null);

            return $target;
        });

        ExpenseNotices::email(User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'headteacher']))->get(),
            'An asset disposal is waiting for approval', "A disposal needs your approval:\n" . route('assets.show', $target));

        return $target;
    }

    public static function approveDisposal(Asset $a, User $by): Asset
    {
        if ($a->status !== 'disposal_requested') {
            throw new RuntimeException('This asset has no disposal waiting.');
        }

        if ((int) $a->disposal_requested_by === (int) $by->id && ! $by->hasRole('admin')) {
            throw new RuntimeException('Someone else must approve a disposal you requested.');
        }

        return DB::transaction(function () use ($a, $by) {
            $a->update(['status' => 'disposed', 'disposal_approved_by' => $by->id, 'disposal_approved_at' => now()]);
            self::event($a, 'disposal', 'Disposal approved: ' . config('assets.disposal_reasons.' . $a->disposal_reason, $a->disposal_reason), $by);

            if ($a->disposal_reason === 'sold' && (float) $a->disposal_proceeds > 0) {
                $source = IncomeSource::where('active', true)->whereIn('kind', ['sales', 'other'])->orderByRaw("kind = 'sales' desc")->first();

                if ($source) {
                    $on     = today();
                    $income = Income::create([
                        'income_source_id' => $source->id, 'title' => "Sale of {$a->name} ({$a->tag})", 'description' => 'Asset disposal approved on ' . $on->format('j M Y') . '.',
                        'income_date' => $on, 'due_date' => $on, 'term' => LessonKit::term($on), 'year' => $on->year, 'amount' => $a->disposal_proceeds,
                        'in_kind' => false, 'status' => 'expected', 'created_by' => $by->id,
                    ]);

                    $income->update(['number' => OtherIncome::number($income)]);
                    $a->update(['disposal_income_id' => $income->id]);
                }
            }

            return $a->refresh();
        });
    }

    public static function rejectDisposal(Asset $a, User $by, string $reason): void
    {
        if ($a->status !== 'disposal_requested') {
            throw new RuntimeException('This asset has no disposal waiting.');
        }

        $a->update(['status' => $a->status_before ?: 'in_use', 'status_before' => null, 'disposal_reason' => null, 'disposal_on' => null, 'disposal_proceeds' => null,
            'disposal_note' => null, 'disposal_requested_by' => null, 'disposal_requested_at' => null]);

        self::event($a, 'disposal', 'Disposal not approved', $by, $reason);
    }

    /* ================================================================
     |  Value
     * ================================================================ */

    /** Straight-line depreciation by whole months since purchase */
    public static function value(Asset $a, ?Carbon $asOf = null): array
    {
        $asOf = $asOf ?? today();
        $cost = $a->totalCost();
        $life = (float) ($a->useful_life_years ?: ($a->category?->useful_life_years ?? 0));
        $res  = (float) ($a->residual_percent ?? ($a->category?->residual_percent ?? 0));

        if ($life <= 0 || ! $a->purchase_date || $cost <= 0) {
            return ['cost' => $cost, 'accum' => 0.0, 'nbv' => $cost, 'annual' => 0.0, 'life' => $life];
        }

        $months      = (int) floor(max(0, $a->purchase_date->diffInMonths($asOf)));
        $depreciable = $cost * (1 - $res / 100);
        $accum       = round(min($depreciable, $depreciable * $months / ($life * 12)), 2);

        return ['cost' => $cost, 'accum' => $accum, 'nbv' => round($cost - $accum, 2), 'annual' => round($depreciable / $life, 2), 'life' => $life];
    }

    public static function summary(): array
    {
        $rows = Asset::with(['category', 'location'])->where('status', '!=', 'disposed')->get()->map(fn ($a) => ['a' => $a] + self::value($a));

        $group = function (callable $key) use ($rows) {
            return $rows->groupBy($key)->map(fn ($g, $name) => [
                'name' => $name, 'count' => (int) $g->sum(fn ($r) => $r['a']->quantity), 'cost' => round($g->sum('cost'), 2), 'accum' => round($g->sum('accum'), 2), 'nbv' => round($g->sum('nbv'), 2),
            ])->sortBy('name')->values()->all();
        };

        return [
            'count' => (int) $rows->sum(fn ($r) => $r['a']->quantity), 'cost' => round($rows->sum('cost'), 2), 'accum' => round($rows->sum('accum'), 2), 'nbv' => round($rows->sum('nbv'), 2),
            'by_category' => $group(fn ($r) => $r['a']->category?->name ?? 'None'), 'by_location' => $group(fn ($r) => $r['a']->location?->name ?? 'No location'),
            'by_condition' => $rows->groupBy(fn ($r) => $r['a']->condition_rating)->map(fn ($g) => (int) $g->sum(fn ($r) => $r['a']->quantity))->all(),
        ];
    }

    /** Capital expenses with nothing registered against them yet */
    public static function unregistered(): Collection
    {
        return Expense::with(['vendor', 'category'])->whereIn('status', ['approved', 'paid'])->where('amount', '>=', (float) config('assets.capital_min', 5000))
            ->whereHas('category', fn ($q) => $q->where('kind', 'capital'))->whereNotIn('id', Asset::whereNotNull('expense_id')->select('expense_id'))
            ->orderByDesc('expense_date')->limit(15)->get();
    }

    public static function warrantyEnding(): Collection
    {
        return Asset::with('location')->where('status', '!=', 'disposed')->whereNotNull('warranty_until')
            ->whereBetween('warranty_until', [today()->toDateString(), today()->addDays((int) config('assets.warranty_warn_days', 60))->toDateString()])->orderBy('warranty_until')->get();
    }

    public static function snapshot(): array
    {
        $live = Asset::where('status', '!=', 'disposed');

        return [
            'assets'   => (int) (clone $live)->sum('quantity'),
            'poor'     => (clone $live)->whereIn('condition_rating', ['poor', 'broken'])->count(),
            'warranty' => self::warrantyEnding()->count(),
            'disposals' => Asset::where('status', 'disposal_requested')->count(),
            'jobs_open' => MaintenanceJob::whereNotIn('status', ['done', 'cancelled'])->count(),
            'jobs_new' => MaintenanceJob::where('status', 'reported')->count(),
            'jobs_urgent' => MaintenanceJob::whereNotIn('status', ['done', 'cancelled'])->where(fn ($q) => $q->where('priority', 'urgent')->orWhere(fn ($w) => $w->whereNotNull('due_on')->whereDate('due_on', '<', today())))->count(),
            'plans_due' => MaintenancePlan::where('active', true)->whereDate('next_due_on', '<=', today()->addDays(7))->count(),
        ];
    }

    /* ================================================================
     |  Verifying a room
     * ================================================================ */

    /** @param array $d taken_on, location_id, note, lines[asset_id => [found, condition, note]] */
    public static function verify(array $d, User $by): AssetVerification
    {
        return DB::transaction(function () use ($d, $by) {
            $v = AssetVerification::create(['taken_on' => $d['taken_on'], 'location_id' => $d['location_id'] ?? null, 'note' => $d['note'] ?? null, 'created_by' => $by->id]);

            $expected = $found = 0;

            foreach ($d['lines'] ?? [] as $assetId => $l) {
                $a = Asset::lockForUpdate()->find($assetId);

                if (! $a || $a->status === 'disposed') {
                    continue;
                }

                $exp = (int) $a->quantity;
                $got = max(0, min($exp, (int) ($l['found'] ?? 0)));
                $expected += $exp;
                $found    += $got;

                $v->lines()->create(['asset_id' => $a->id, 'expected_qty' => $exp, 'found_qty' => $got, 'condition_seen' => $l['condition'] ?: null, 'note' => $l['note'] ?: null]);

                $a->update(['verified_on' => $d['taken_on']]);

                if ($got < $exp) {
                    self::event($a, 'verified', ($got === 0 ? 'Not found' : "Only {$got} of {$exp} found") . ' during verification' . ($v->location ? " in {$v->location->name}" : ''), $by, $l['note'] ?? null);
                } else {
                    self::event($a, 'verified', 'Verified' . ($v->location ? " in {$v->location->name}" : ''), $by);
                }

                if ($got > 0 && ! empty($l['condition']) && $l['condition'] !== $a->condition_rating) {
                    self::setCondition($a, $l['condition'], 'Seen during verification', $by);
                }
            }

            $v->update(['expected' => $expected, 'found' => $found, 'missing' => $expected - $found]);

            return $v;
        });
    }
}
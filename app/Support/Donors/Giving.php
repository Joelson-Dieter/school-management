<?php

namespace App\Support\Donors;

use App\Models\DonorCampaign;
use App\Models\Income;
use App\Models\IncomePayer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Giving
{
    /** Receipts from donations and grants (not hire, sales or capitation) */
    public static function receipts()
    {
        return DB::table('income_receipts as r')->join('incomes as i', 'i.id', '=', 'r.income_id')->join('income_sources as s', 's.id', '=', 'i.income_source_id')
            ->where('r.status', 'valid')->whereIn('s.kind', ['donation', 'grant']);
    }

    public static function display(IncomePayer $p, bool $public = false): string
    {
        return $public && $p->isAnonymous() ? 'Anonymous donor' : $p->name;
    }

    public static function totals(int $payerId): array
    {
        $base = self::receipts()->where('i.income_payer_id', $payerId);
        $all  = (clone $base)->selectRaw('coalesce(sum(r.amount), 0) as total, count(*) as n, min(r.received_on) as first_gift, max(r.received_on) as last_gift')->first();

        $open = Income::where('income_payer_id', $payerId)->whereNotNull('pledge_id')->whereIn('status', ['expected', 'partial'])
            ->withSum(['receipts as received' => fn ($q) => $q->where('status', 'valid')], 'amount')->get();

        return [
            'total'      => round((float) $all->total, 2),
            'gifts'      => (int) $all->n,
            'first'      => $all->first_gift,
            'last'       => $all->last_gift,
            'this_year'  => round((float) (clone $base)->whereYear('r.received_on', now()->year)->sum('r.amount'), 2),
            'in_kind'    => round((float) Income::where('income_payer_id', $payerId)->where('in_kind', true)->where('status', '!=', 'cancelled')->sum('amount'), 2),
            'pledged'    => round((float) $open->sum(fn ($i) => max(0, (float) $i->amount - (float) ($i->received ?? 0))), 2),
            'overdue'    => $open->filter(fn ($i) => $i->due_date && $i->due_date->lt(today()))->count(),
        ];
    }

    /** Donors who gave once but not in the last twelve months */
    public static function lapsedIds(): Collection
    {
        return self::receipts()->whereNotNull('i.income_payer_id')->groupBy('i.income_payer_id')
            ->havingRaw('max(r.received_on) < ?', [now()->subMonths(12)->toDateString()])->pluck('i.income_payer_id');
    }

    public static function stats(): array
    {
        $year  = now()->year;
        $sum   = fn (int $y) => round((float) self::receipts()->whereYear('r.received_on', $y)->sum('r.amount'), 2);
        $first = self::receipts()->whereNotNull('i.income_payer_id')->groupBy('i.income_payer_id')->selectRaw('i.income_payer_id as pid, min(r.received_on) as f, count(*) as n')->get();

        $open = Income::whereNotNull('pledge_id')->whereIn('status', ['expected', 'partial'])
            ->withSum(['receipts as received' => fn ($q) => $q->where('status', 'valid')], 'amount')->get();

        return [
            'raised'      => $sum($year),
            'last_year'   => $sum($year - 1),
            'donors'      => IncomePayer::where('is_donor', true)->where('active', true)->count(),
            'new'         => $first->filter(fn ($r) => (int) substr($r->f, 0, 4) === $year)->count(),
            'repeat'      => $first->filter(fn ($r) => $r->n >= 2)->count(),
            'lapsed'      => self::lapsedIds()->count(),
            'pledged'     => round((float) $open->sum(fn ($i) => max(0, (float) $i->amount - (float) ($i->received ?? 0))), 2),
            'overdue'     => $open->filter(fn ($i) => $i->due_date && $i->due_date->lt(today()))->count(),
        ];
    }

    /** What a campaign has raised, and what is still promised */
    public static function campaign(DonorCampaign $c): array
    {
        $raised = (float) DB::table('income_receipts as r')->join('incomes as i', 'i.id', '=', 'r.income_id')->where('i.campaign_id', $c->id)->where('r.status', 'valid')->sum('r.amount');

        $open = Income::where('campaign_id', $c->id)->whereIn('status', ['expected', 'partial'])
            ->withSum(['receipts as received' => fn ($q) => $q->where('status', 'valid')], 'amount')->get();

        $pledged = round((float) $open->sum(fn ($i) => max(0, (float) $i->amount - (float) ($i->received ?? 0))), 2);

        return [
            'raised' => round($raised, 2), 'pledged' => $pledged,
            'to_find' => max(0, round($c->goal - $raised - $pledged, 2)),
            'percent' => $c->goal > 0 ? (int) min(100, round($raised / $c->goal * 100)) : null,
            'percent_pledged' => $c->goal > 0 ? (int) min(100, round(($raised + $pledged) / $c->goal * 100)) : null,
        ];
    }
}
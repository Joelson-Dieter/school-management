<?php

namespace App\Support\Transport;

use App\Models\TransportStaff;
use App\Models\TransportTrip;
use App\Models\TransportVehicle;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class Compliance
{
    /** @return array{0: string, 1: ?int} state (valid, expiring, expired) and days left */
    public static function state(?Carbon $expires): array
    {
        if (! $expires) {
            return ['valid', null];
        }

        $days = (int) today()->diffInDays($expires->copy()->startOfDay(), false);

        return [$days < 0 ? 'expired' : ($days <= (int) config('transport.alert_days', 30) ? 'expiring' : 'valid'), $days];
    }

    private static function rows(array $types, Collection $docs): Collection
    {
        return collect($types)->map(function ($def, $key) use ($docs) {
            [$label, $required] = $def;

            // The document that lasts longest counts: a renewed certificate replaces an old one
            $doc = $docs->where('type', $key)->sortByDesc(fn ($d) => $d->expires_on?->timestamp ?? PHP_INT_MAX)->first();

            [$state, $days] = $doc ? self::state($doc->expires_on) : [$required ? 'missing' : 'none', null];

            return ['key' => $key, 'label' => $label, 'required' => $required, 'doc' => $doc, 'state' => $state, 'days' => $days];
        });
    }

    public static function vehicleRows(TransportVehicle $v): Collection { return self::rows(config('transport.vehicle_docs'), $v->documents); }
    public static function staffRows(TransportStaff $s): Collection { return self::rows(config('transport.staff_docs'), $s->documents); }

    /** What stops a vehicle or person being used. Expired always counts; missing only if the school chose that. */
    private static function blocking(Collection $rows): array
    {
        $missing = (bool) Transport::setting('block_missing');

        return $rows->filter(fn ($r) => $r['required'] && ($r['state'] === 'expired' || ($missing && $r['state'] === 'missing')))
            ->map(fn ($r) => $r['label'] . ($r['state'] === 'expired' ? ' has expired' : ' is not recorded'))->values()->all();
    }

    public static function tripProblems(TransportTrip $t): array
    {
        $out = [];

        if (! $t->vehicle) {
            return ['No vehicle is assigned to this trip.'];
        }

        if ($t->vehicle->status !== 'active') {
            $out[] = $t->vehicle->name . ' is marked as ' . $t->vehicle->status . '.';
        }

        if ($t->vehicle->isBlocked()) {
            $out[] = $t->vehicle->name . ' is blocked: ' . $t->vehicle->blocked_reason;
        }

        if (Transport::on('block_expired')) {
            foreach (self::blocking(self::vehicleRows($t->vehicle->loadMissing('documents'))) as $p) {
                $out[] = $t->vehicle->name . ': ' . $p . '.';
            }

            foreach ([$t->driver, $t->conductor] as $staff) {
                if ($staff) {
                    foreach (self::blocking(self::staffRows($staff->loadMissing('documents'))) as $p) {
                        $out[] = $staff->name . ': ' . $p . '.';
                    }
                }
            }
        }

        return $out;
    }

    /** Everything that needs attention, for the dashboard */
    public static function overview(): array
    {
        $items = collect();

        $push = function (string $who, Collection $rows, string $url) use ($items) {
            foreach ($rows as $r) {
                if (in_array($r['state'], ['expired', 'expiring', 'missing'], true)) {
                    $items->push(['who' => $who, 'label' => $r['label'], 'state' => $r['state'], 'days' => $r['days'], 'url' => $url]);
                }
            }
        };

        foreach (TransportVehicle::with('documents')->where('status', '!=', 'retired')->get() as $v) {
            $push($v->label(), self::vehicleRows($v), route('transport.vehicles.show', $v));
        }

        foreach (TransportStaff::with('documents')->where('active', true)->get() as $s) {
            $push($s->name, self::staffRows($s), route('transport.staff.edit', $s));
        }

        $order = ['expired' => 0, 'missing' => 1, 'expiring' => 2];

        return [
            'items' => $items->sortBy(fn ($i) => $order[$i['state']])->values(),
            'expired' => $items->where('state', 'expired')->count(), 'expiring' => $items->where('state', 'expiring')->count(), 'missing' => $items->where('state', 'missing')->count(),
        ];
    }
}
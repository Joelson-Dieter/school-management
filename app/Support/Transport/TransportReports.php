<?php

namespace App\Support\Transport;

use App\Models\MaintenanceJob;
use App\Models\TransportBilling;
use App\Models\TransportEnrolment;
use App\Models\TransportFuelLog;
use App\Models\TransportIncident;
use App\Models\TransportRoute;
use App\Models\TransportTrip;
use App\Models\TransportVehicle;
use App\Support\ReportCard;

class TransportReports
{
    public static function term(int $term, int $year): array
    {
        [$from, $to] = ReportCard::termDates($term, $year);

        $f = $from->toDateString();
        $t = $to->toDateString();

        $trips = TransportTrip::where('status', 'completed')->whereBetween('trip_date', [$f, $t])->get();
        $min   = (int) Transport::setting('delay_minutes');

        $routes = TransportRoute::with(['vehicle'])->where('active', true)->orderBy('name')->get()->map(function ($r) use ($trips, $term, $year, $min) {
            $learners = TransportEnrolment::where('route_id', $r->id)->where('status', 'active')->count();
            $mine     = $trips->where('route_id', $r->id);

            return ['route' => $r, 'learners' => $learners, 'seats' => $r->vehicle?->seats, 'use' => $r->vehicle?->seats ? (int) round($learners / $r->vehicle->seats * 100) : null,
                'billed' => round((float) TransportBilling::where('term', $term)->where('year', $year)->whereIn('enrolment_id', TransportEnrolment::where('route_id', $r->id)->select('id'))->sum('amount'), 2),
                'trips' => $mine->count(), 'late' => $mine->where('delay_minutes', '>=', max(1, $min))->count()];
        });

        $vehicles = TransportVehicle::where('status', '!=', 'retired')->orderBy('name')->get()->map(function ($v) use ($f, $t, $trips) {
            $km = (int) $trips->where('vehicle_id', $v->id)->filter(fn ($x) => $x->end_odometer && $x->start_odometer && $x->end_odometer >= $x->start_odometer)->sum(fn ($x) => $x->end_odometer - $x->start_odometer);

            $fuel    = TransportFuelLog::where('vehicle_id', $v->id)->whereBetween('fuel_date', [$f, $t]);
            $litres  = round((float) (clone $fuel)->sum('litres'), 2);
            $fuelCost = round((float) (clone $fuel)->sum('cost'), 2);
            $repairs = $v->asset_id ? round((float) MaintenanceJob::where('asset_id', $v->asset_id)->where('status', 'done')->whereBetween('completed_on', [$f, $t])->sum('actual_cost'), 2) : 0.0;

            return ['v' => $v, 'km' => $km, 'litres' => $litres, 'fuel' => $fuelCost, 'repairs' => $repairs,
                'per100' => $km > 0 && $litres > 0 ? round($litres / $km * 100, 1) : null, 'per_km' => $km > 0 ? round(($fuelCost + $repairs) / $km, 2) : null];
        });

        $billed = round((float) TransportBilling::where('term', $term)->where('year', $year)->sum('amount'), 2);
        $cost   = round((float) $vehicles->sum('fuel') + (float) $vehicles->sum('repairs'), 2);

        return [
            'from' => $from, 'to' => $to, 'routes' => $routes, 'vehicles' => $vehicles, 'billed' => $billed, 'cost' => $cost, 'margin' => round($billed - $cost, 2),
            'learners' => TransportEnrolment::where('status', 'active')->count(), 'trips' => $trips->count(), 'late' => $trips->where('delay_minutes', '>=', max(1, $min))->count(),
            'incidents' => TransportIncident::whereBetween('occurred_at', [$from->startOfDay(), $to->copy()->endOfDay()])->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type'),
        ];
    }
}
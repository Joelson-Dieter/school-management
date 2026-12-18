<?php

namespace App\Http\Controllers;

use App\Models\FeeItem;
use App\Models\TransportEnrolment;
use App\Models\TransportRoute;
use App\Models\TransportStaff;
use App\Models\TransportTrip;
use App\Models\TransportVehicle;
use App\Support\FeeBilling;
use App\Support\Transport\Compliance;
use App\Support\Transport\Transport;
use App\Support\Transport\TransportReports;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransportController extends Controller
{
    public function index(Request $request): View
    {
        $snap = Transport::snapshot();

        $steps = [
            ['Add a vehicle', TransportVehicle::exists(), route('transport.vehicles.create'), 'Register the bus with its seats and documents.'],
            ['Add a driver', TransportStaff::where('kind', 'driver')->exists(), route('transport.staff.create'), 'Add the driver, and a conductor if you have one.'],
            ['Build a route', TransportRoute::whereHas('routeStops')->exists(), route('transport.routes.create'), 'Name the route, then add its stops in order.'],
            ['Enrol learners', TransportEnrolment::where('status', 'active')->exists(), route('transport.enrolments.create'), 'Pick a route and a stop and tick the learners.'],
            ['Link the transport fee', (bool) Transport::setting('fee_item_id'), route('transport.settings'), 'Choose the fee item so transport can be billed.'],
        ];

        return view('transport.index', [
            's' => $snap, 'steps' => $steps, 'done' => collect($steps)->where(1, true)->count(),
            'trips' => TransportTrip::with(['route', 'vehicle', 'driver'])->withCount(['boardings as expected_n' => fn ($q) => $q->whereIn('status', ['expected', 'boarded', 'alighted']), 'boardings as boarded_n' => fn ($q) => $q->where('status', 'boarded'),
                'boardings as off_n' => fn ($q) => $q->where('status', 'alighted')])->whereDate('trip_date', today())->orderBy('direction')->orderBy('route_id')->get(),
            'alerts' => Compliance::overview(), 'canManage' => $request->user()->hasAnyRole(['admin', 'transport']),
        ]);
    }

    public function settings(): View
    {
        return view('transport.settings', ['fees' => FeeItem::orderBy('name')->get()]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $d = $request->validate(['delay_minutes' => ['required', 'integer', 'min:1', 'max:120'], 'fee_item_id' => ['nullable', 'exists:fee_items,id'], 'contact_phone' => ['nullable', 'string', 'max:30']]);

        foreach (['block_expired', 'block_missing', 'require_check', 'notify_boarded', 'notify_dropped', 'notify_delay', 'notify_cancelled', 'notify_decision', 'share_driver_phone', 'accept_applications'] as $k) {
            Transport::put($k, $request->boolean($k) ? 1 : 0);
        }

        Transport::put('delay_minutes', $d['delay_minutes']);
        Transport::put('fee_item_id', $d['fee_item_id'] ?? '');
        Transport::put('contact_phone', $d['contact_phone'] ?? '');

        return back()->with('success', 'Settings saved.');
    }

    public function reports(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $term = max(1, min(3, (int) $request->input('term', $term)));
        $year = max(2020, min(2100, (int) $request->input('year', $year)));

        return view('transport.reports', ['r' => TransportReports::term($term, $year), 'term' => $term, 'year' => $year]);
    }

    /** A printable list for the driver and conductor: stops in order, learners at each, and who may collect them */
    public function manifest(Request $request): View
    {
        $d = $request->validate(['route' => ['required', 'exists:transport_routes,id'], 'direction' => ['required', 'in:am,pm'], 'date' => ['nullable', 'date']]);

        $date  = isset($d['date']) ? Carbon::parse($d['date']) : today();
        $route = TransportRoute::with(['vehicle', 'driver', 'conductor', 'routeStops'])->findOrFail($d['route']);
        $am    = $d['direction'] === 'am';

        $enrols = TransportEnrolment::with(['student.section.schoolClass', 'student.guardians'])->where('route_id', $route->id)->where('status', 'active')->whereIn('mode', ['both', $d['direction']])
            ->where('days', 'like', '%' . $date->dayOfWeekIso . '%')->get();

        $pickers = \App\Models\TransportPicker::where('active', true)->whereIn('student_id', $enrols->pluck('student_id'))->get()->groupBy('student_id');
        $skips   = \App\Models\TransportSkip::whereDate('skip_date', $date)->whereIn('direction', [$d['direction'], 'both'])->pluck('student_id')->all();

        $stops = $am ? $route->routeStops : $route->routeStops->reverse()->values();

        return view('transport.manifest', ['route' => $route, 'date' => $date, 'am' => $am, 'stops' => $stops, 'enrols' => $enrols, 'pickers' => $pickers, 'skips' => $skips]);
    }

    public function roll()
    {
        $rows = TransportEnrolment::with(['student.section.schoolClass', 'route', 'pickup', 'drop'])->whereIn('status', ['active', 'paused'])->get()->sortBy(fn ($e) => $e->route?->name . $e->student->first_name);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Learner', 'Admission no', 'Class', 'Route', 'Pickup stop', 'Drop-off stop', 'Runs', 'Days', 'Fee per term', 'Status']);

            foreach ($rows as $e) {
                fputcsv($out, [$e->student->full_name, $e->student->admission_no, trim(($e->student->section?->schoolClass?->name ?? '') . ' ' . ($e->student->section?->name ?? '')), $e->route?->name, $e->pickup?->name, $e->drop?->name,
                    $e->modeLabel(), $e->daysLabel(), $e->fee, $e->statusMeta()[0]]);
            }

            fclose($out);
        }, 'Transport-roll-' . today()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
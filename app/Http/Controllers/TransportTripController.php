<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\TransportBoarding;
use App\Models\TransportIncident;
use App\Models\TransportStaff;
use App\Models\TransportTrip;
use App\Models\TransportVehicle;
use App\Support\Transport\Compliance;
use App\Support\Transport\Transport;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class TransportTripController extends Controller
{
    private function isManager(Request $r): bool { return $r->user()->hasAnyRole(['admin', 'transport']); }

    private function mine(Request $r): ?TransportStaff { return TransportStaff::where('user_id', $r->user()->id)->first(); }

    /** Managers, or the driver and conductor named on the trip */
    private function mayRun(Request $r, TransportTrip $t): bool
    {
        if ($this->isManager($r)) {
            return true;
        }

        $s = $this->mine($r);

        return $s && ((int) $t->driver_id === $s->id || (int) $t->conductor_id === $s->id);
    }

    /* ================================================================
     |  The list and the driver's home
     * ================================================================ */

    public function index(Request $request): View
    {
        $date = $request->filled('date') ? Carbon::parse($request->input('date')) : today();

        $trips = TransportTrip::with(['route', 'vehicle', 'driver', 'conductor'])->withCount(['boardings as people' => fn ($q) => $q->whereIn('status', ['expected', 'boarded', 'alighted']), 'boardings as on_n' => fn ($q) => $q->where('status', 'boarded')])
            ->whereDate('trip_date', $date)->orderBy('direction')->orderBy('route_id')->get();

        return view('transport.trips', ['trips' => $trips, 'date' => $date, 'canManage' => $this->isManager($request)]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $d = $request->validate(['date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:' . today()->addDays(14)->toDateString()]], ['date.after_or_equal' => 'Choose today or a later day.']);

        $r = Transport::createTrips(Carbon::parse($d['date']));
        if (! empty($r['closed'])) {
            return redirect()->route('transport.trips', ['date' => $d['date']])->with('error', 'There is no school on that day (' . $r['closed'] . '), so no trips were created.');
        }

        return redirect()->route('transport.trips', ['date' => $d['date']])->with('success', $r['made'] ? "{$r['made']} " . ($r['made'] === 1 ? 'trip was' : 'trips were') . ' created.' : ($r['existing'] ? 'The trips for that day already exist.' : 'No trips were created. Check that learners are enrolled and the routes are running on that weekday.'));
    }

    public function driver(Request $request): View
    {
        $staff = $this->mine($request);

        $trips = $staff
            ? TransportTrip::with(['route', 'vehicle'])->withCount(['boardings as people' => fn ($q) => $q->whereIn('status', ['expected', 'boarded', 'alighted'])])->whereDate('trip_date', today())
                ->where(fn ($q) => $q->where('driver_id', $staff->id)->orWhere('conductor_id', $staff->id))->orderBy('direction')->get()
            : collect();

        return view('transport.driver', ['staff' => $staff, 'trips' => $trips]);
    }

    /* ================================================================
     |  One trip
     * ================================================================ */

    public function show(Request $request, TransportTrip $trip): View
    {
        $manager = $this->isManager($request);

        abort_unless($manager || $this->mayRun($request, $trip) || $request->user()->hasAnyRole(['headteacher', 'bursar']), 403);

        $trip->load(['route.routeStops', 'vehicle', 'driver', 'conductor']);

        $boardings = $trip->boardings()->with(['student.section.schoolClass', 'stop'])->get();

        $order = $trip->route->routeStops->pluck('stop_id')->all();
        $order = $trip->direction === 'am' ? $order : array_reverse($order);

        $groups = $boardings->groupBy(fn ($b) => $b->stop_id ?? 0)->sortBy(fn ($g, $stopId) => ($pos = array_search($stopId, $order, true)) === false ? 999 : $pos);

        return view('transport.trip', [
            'trip' => $trip, 'groups' => $groups, 'counts' => Transport::counts($trip), 'can' => $this->mayRun($request, $trip), 'manager' => $manager,
            'problems' => $trip->status === 'scheduled' ? Compliance::tripProblems($trip) : [], 'check' => $trip->vehicle ? Transport::checkedToday($trip->vehicle) : null,
            'stopsById' => $trip->route->routeStops->keyBy('stop_id'), 'staff' => TransportStaff::where('active', true)->orderBy('name')->get(), 'vehicles' => TransportVehicle::where('status', 'active')->orderBy('name')->get(),
            'incidents' => TransportIncident::where('trip_id', $trip->id)->latest('id')->get(),
        ]);
    }

    public function manage(Request $request, TransportTrip $trip): RedirectResponse
    {
        abort_unless($this->isManager($request), 403);

        $d = $request->validate(['vehicle_id' => ['nullable', 'exists:transport_vehicles,id'], 'driver_id' => ['nullable', 'exists:transport_staff,id'], 'conductor_id' => ['nullable', 'exists:transport_staff,id']]);

        if (! $trip->isOpen()) {
            return back()->with('error', 'This trip is over.');
        }

        $trip->update($d + ['vehicle_id' => null, 'driver_id' => null, 'conductor_id' => null]);

        $v = $trip->refresh()->vehicle;
        $n = $trip->boardings()->whereIn('status', ['expected', 'skipped', 'boarded'])->count();

        return back()->with($v && $n > $v->seats ? 'error' : 'success', $v && $n > $v->seats ? "Saved, but {$n} learners are expected and {$v->name} has only {$v->seats} seats." : 'Saved.');
    }

    public function refresh(Request $request, TransportTrip $trip): RedirectResponse
    {
        abort_unless($this->isManager($request), 403);

        Transport::syncBoardings($trip);

        return back()->with('success', 'The learner list was brought up to date.');
    }

    public function start(Request $request, TransportTrip $trip): RedirectResponse
    {
        abort_unless($this->mayRun($request, $trip), 403);

        $d = $request->validate(['odometer' => ['nullable', 'integer', 'min:0']]);

        try {
            Transport::start($trip->load(['vehicle.documents', 'driver.documents', 'conductor.documents']), $d['odometer'] ?? null, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'The trip has started. Tap each learner as they board.');
    }

    public function mark(Request $request, TransportTrip $trip, TransportBoarding $boarding)
    {
        abort_unless($boarding->trip_id === $trip->id && $this->mayRun($request, $trip), 403);

        $d = $request->validate(['action' => ['required', 'in:board,alight,absent,undo']]);

        try {
            $b = Transport::mark($trip, $boarding, $d['action'], $request->user());
        } catch (RuntimeException $e) {
            return $request->expectsJson() ? response()->json(['message' => $e->getMessage()], 422) : back()->with('error', $e->getMessage());
        }

        if (! $request->expectsJson()) {
            return back();
        }

        $b->load(['student.section.schoolClass', 'stop']);

        return response()->json(['id' => $b->id, 'row' => view('transport._boarding_row', ['b' => $b, 'trip' => $trip->refresh(), 'can' => true])->render(), 'counts' => Transport::counts($trip)]);
    }

    public function alightAll(Request $request, TransportTrip $trip): RedirectResponse
    {
        abort_unless($this->mayRun($request, $trip), 403);

        try {
            $n = Transport::alightAll($trip, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$n} " . ($n === 1 ? 'learner is' : 'learners are') . ' marked off the bus.');
    }

    public function complete(Request $request, TransportTrip $trip): RedirectResponse
    {
        abort_unless($this->mayRun($request, $trip), 403);

        $d = $request->validate(['odometer' => ['nullable', 'integer', 'min:0'], 'confirmed' => ['nullable', 'boolean']]);

        try {
            Transport::complete($trip->load('vehicle'), $d['odometer'] ?? null, $request->boolean('confirmed'), $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route($this->isManager($request) ? 'transport.trips' : 'transport.driver')->with('success', 'Trip finished. Thank you.');
    }

    public function delay(Request $request, TransportTrip $trip): RedirectResponse
    {
        abort_unless($this->mayRun($request, $trip), 403);

        $d = $request->validate(['minutes' => ['required', 'integer', 'min:1', 'max:240'], 'reason' => ['nullable', 'string', 'max:150']]);

        try {
            Transport::delay($trip, (int) $d['minutes'], $d['reason'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Delay of {$d['minutes']} minutes recorded." . ((int) $d['minutes'] >= (int) Transport::setting('delay_minutes') ? ' Parents have been told.' : ''));
    }

    public function cancel(Request $request, TransportTrip $trip): RedirectResponse
    {
        abort_unless($this->isManager($request), 403);

        $d = $request->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Say why, so parents can plan.']);

        try {
            Transport::cancel($trip, $d['reason']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Trip cancelled. Parents have been told.');
    }

    /* ================================================================
     |  Incidents
     * ================================================================ */

    public function incidents(Request $request): View
    {
        $list = TransportIncident::with(['vehicle', 'trip.route', 'student', 'reporter', 'job'])->when($request->input('status') ?? 'open', fn ($q, $s) => $q->where('status', $s))->latest('id')->paginate(20)->withQueryString();

        return view('transport.incidents', ['list' => $list, 'canManage' => $this->isManager($request)]);
    }

    public function incidentCreate(Request $request): View
    {
        return view('transport.incident_form', ['trip' => $request->filled('trip') ? TransportTrip::with(['route', 'vehicle'])->find($request->input('trip')) : null, 'vehicles' => TransportVehicle::orderBy('name')->get()]);
    }

    public function incidentStore(Request $request): RedirectResponse
    {
        $d = $request->validate(['trip_id' => ['nullable', 'exists:transport_trips,id'], 'vehicle_id' => ['nullable', 'exists:transport_vehicles,id'], 'student_id' => ['nullable', 'exists:students,id'],
            'type' => ['required', Rule::in(array_keys(config('transport.incident_types')))], 'severity' => ['required', Rule::in(array_keys(config('transport.severity')))],
            'description' => ['required', 'string', 'min:5', 'max:3000'], 'action_taken' => ['nullable', 'string', 'max:2000']], ['description.required' => 'Say what happened.']);

        if (! empty($d['trip_id'])) {
            $t = TransportTrip::findOrFail($d['trip_id']);

            abort_unless($this->mayRun($request, $t), 403);

            $d['vehicle_id'] ??= $t->vehicle_id;
        }

        $i = Transport::incident($d + ['maintenance' => in_array($d['type'], ['breakdown', 'defect'], true)], $request->user());

        return redirect()->route(! empty($d['trip_id']) ? 'transport.trips.show' : 'transport.incidents', ! empty($d['trip_id']) ? [$d['trip_id']] : [])->with('success', "Reported as {$i->number}. The transport coordinator has been told." . ($i->job_id ? ' A maintenance job was opened.' : ''));
    }

    public function incidentResolve(Request $request, TransportIncident $incident): RedirectResponse
    {
        abort_unless($this->isManager($request), 403);

        $d = $request->validate(['resolution' => ['required', 'string', 'max:2000']], ['resolution.required' => 'Say how it was dealt with.']);

        $incident->update(['status' => 'resolved', 'resolved_by' => $request->user()->id, 'resolved_at' => now(), 'resolution' => trim($d['resolution'])]);

        return back()->with('success', 'Marked as resolved.');
    }
}
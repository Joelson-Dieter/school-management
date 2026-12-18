<?php

namespace App\Http\Controllers;

use App\Models\TransportEnrolment;
use App\Models\TransportRoute;
use App\Models\TransportRouteStop;
use App\Models\TransportStaff;
use App\Models\TransportStop;
use App\Models\TransportVehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransportRouteController extends Controller
{
    public function index(): View
    {
        $routes = TransportRoute::with(['vehicle', 'driver', 'conductor', 'routeStops'])->withCount(['enrolments as learners' => fn ($q) => $q->where('status', 'active')])->orderByDesc('active')->orderBy('name')->get();

        return view('transport.routes', ['routes' => $routes]);
    }

    public function form(?TransportRoute $route = null): View
    {
        return view('transport.route_form', $this->lists() + ['r' => $route ?? new TransportRoute(['active' => true]), 'editing' => (bool) $route]);
    }

    public function store(Request $request): RedirectResponse
    {
        $r = TransportRoute::create($this->data($request) + ['active' => true]);

        return redirect()->route('transport.routes.show', $r)->with('success', "Route created. Now add its stops, in the order the bus visits them in the morning.");
    }

    public function update(Request $request, TransportRoute $route): RedirectResponse
    {
        $route->update($this->data($request, $route));

        return redirect()->route('transport.routes.show', $route)->with('success', 'Route updated.');
    }

    public function toggle(TransportRoute $route): RedirectResponse
    {
        $route->update(['active' => ! $route->active]);

        return back()->with('success', $route->active ? 'Route is running again.' : 'Route paused. No new trips are created for it.');
    }

    public function show(Request $request, TransportRoute $route): View
    {
        $route->load(['vehicle', 'driver', 'conductor', 'routeStops']);

        $enrols = TransportEnrolment::with(['student.section.schoolClass', 'pickup', 'drop'])->where('route_id', $route->id)->whereIn('status', ['active', 'paused'])->get();

        return view('transport.route', [
            'r' => $route, 'enrols' => $enrols->sortBy(fn ($e) => $e->student->first_name)->values(), 'pickups' => $enrols->groupBy('pickup_stop_id')->map->count(), 'drops' => $enrols->groupBy('drop_stop_id')->map->count(),
            'known' => TransportStop::where('active', true)->whereNotIn('id', $route->routeStops->pluck('stop_id'))->orderBy('name')->get(), 'canManage' => $request->user()->hasAnyRole(['admin', 'transport']),
        ]);
    }

    /* ================================================================
     |  Stops
     * ================================================================ */

    public function addStop(Request $request, TransportRoute $route): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:100'], 'area' => ['nullable', 'string', 'max:100'], 'am_time' => ['nullable', 'date_format:H:i'], 'pm_time' => ['nullable', 'date_format:H:i']],
            ['name.required' => 'Type the name of the stop.']);

        $stop = TransportStop::firstOrCreate(['name' => trim($d['name'])], ['area' => $d['area'] ?? null, 'active' => true]);

        if (TransportRouteStop::where('route_id', $route->id)->where('stop_id', $stop->id)->exists()) {
            return back()->with('error', "{$stop->name} is already on this route.");
        }

        TransportRouteStop::create(['route_id' => $route->id, 'stop_id' => $stop->id, 'seq' => (int) TransportRouteStop::where('route_id', $route->id)->max('seq') + 1, 'am_time' => $d['am_time'] ?? null, 'pm_time' => $d['pm_time'] ?? null]);

        return back()->with('success', "{$stop->name} added at the end of the route.");
    }

    public function removeStop(TransportRoute $route, TransportRouteStop $routeStop): RedirectResponse
    {
        abort_unless($routeStop->route_id === $route->id, 404);

        if (TransportEnrolment::where('route_id', $route->id)->whereIn('status', ['active', 'paused', 'pending'])->where(fn ($q) => $q->where('pickup_stop_id', $routeStop->stop_id)->orWhere('drop_stop_id', $routeStop->stop_id))->exists()) {
            return back()->with('error', 'Learners use that stop. Move them to another stop first.');
        }

        $routeStop->delete();

        return back()->with('success', 'Stop removed from the route.');
    }

    public function moveStop(Request $request, TransportRoute $route, TransportRouteStop $routeStop): RedirectResponse
    {
        abort_unless($routeStop->route_id === $route->id, 404);

        $dir   = $request->input('dir') === 'up' ? -1 : 1;
        $stops = TransportRouteStop::where('route_id', $route->id)->orderBy('seq')->get()->values();
        $i     = $stops->search(fn ($s) => $s->id === $routeStop->id);
        $j     = $i + $dir;

        if ($j >= 0 && $j < $stops->count()) {
            DB::transaction(function () use ($stops, $i, $j) {
                [$a, $b] = [$stops[$i]->seq, $stops[$j]->seq];
                $stops[$i]->update(['seq' => 100000]);
                $stops[$j]->update(['seq' => $a]);
                $stops[$i]->update(['seq' => $b]);
            });
        }

        return back();
    }

    public function stopTimes(Request $request, TransportRoute $route): RedirectResponse
    {
        $d = $request->validate(['am' => ['nullable', 'array'], 'am.*' => ['nullable', 'date_format:H:i'], 'pm' => ['nullable', 'array'], 'pm.*' => ['nullable', 'date_format:H:i']]);

        foreach (TransportRouteStop::where('route_id', $route->id)->get() as $rs) {
            $rs->update(['am_time' => ($d['am'][$rs->id] ?? null) ?: null, 'pm_time' => ($d['pm'][$rs->id] ?? null) ?: null]);
        }

        return back()->with('success', 'Times saved. Parents see them on the portal.');
    }

    /* ---------------------------------------------------------------- */

    private function lists(): array
    {
        return ['vehicles' => TransportVehicle::where('status', '!=', 'retired')->orderBy('name')->get(), 'drivers' => TransportStaff::where('active', true)->where('kind', 'driver')->orderBy('name')->get(),
            'conductors' => TransportStaff::where('active', true)->orderBy('name')->get()];
    }

    private function data(Request $request, ?TransportRoute $r = null): array
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('transport_routes', 'name')->ignore($r?->id)], 'vehicle_id' => ['nullable', 'exists:transport_vehicles,id'],
            'driver_id' => ['nullable', 'exists:transport_staff,id'], 'conductor_id' => ['nullable', 'exists:transport_staff,id'], 'fee_per_term' => ['required', 'numeric', 'min:0', 'max:1000000'], 'notes' => ['nullable', 'string', 'max:300']],
            ['name.unique' => 'A route with that name already exists.']);

        return $d + ['vehicle_id' => $d['vehicle_id'] ?? null];
    }
}
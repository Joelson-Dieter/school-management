<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\TransportDocument;
use App\Models\TransportFuelLog;
use App\Models\TransportIncident;
use App\Models\TransportStaff;
use App\Models\TransportTrip;
use App\Models\TransportVehicle;
use App\Models\User;
use App\Support\EvidenceImages;
use App\Support\Transport\Compliance;
use App\Support\Transport\Transport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransportFleetController extends Controller
{
    /* ================================================================
     |  Vehicles
     * ================================================================ */

    public function vehicles(): View
    {
        $vehicles = TransportVehicle::with('documents')->withCount('routes')->orderByRaw("status = 'retired'")->orderBy('name')->get()
            ->map(fn ($v) => ['v' => $v, 'rows' => Compliance::vehicleRows($v), 'check' => Transport::checkedToday($v)]);

        return view('transport.vehicles', ['vehicles' => $vehicles]);
    }

    public function vehicleForm(?TransportVehicle $vehicle = null): View
    {
        return view('transport.vehicle_form', [
            'v' => $vehicle ?? new TransportVehicle(['fuel' => 'diesel', 'seats' => 30, 'status' => 'active']), 'editing' => (bool) $vehicle,
            'assets' => Asset::with('category')->where('status', '!=', 'disposed')->whereHas('category', fn ($q) => $q->where('name', 'Vehicles'))->orderBy('tag')->get(),
        ]);
    }

    public function vehicleStore(Request $request): RedirectResponse
    {
        $v = TransportVehicle::create($this->vehicleData($request));

        return redirect()->route('transport.vehicles.show', $v)->with('success', "{$v->label()} added. Now record its documents below.");
    }

    public function vehicleUpdate(Request $request, TransportVehicle $vehicle): RedirectResponse
    {
        $vehicle->update($this->vehicleData($request, $vehicle));

        return redirect()->route('transport.vehicles.show', $vehicle)->with('success', 'Vehicle updated.');
    }

    public function vehicleShow(Request $request, TransportVehicle $vehicle): View
    {
        $vehicle->load(['asset', 'documents']);

        return view('transport.vehicle', [
            'v' => $vehicle, 'rows' => Compliance::vehicleRows($vehicle), 'checks' => $vehicle->checks()->with('staff')->limit(6)->get(), 'fuel' => $vehicle->fuelLogs()->limit(8)->get(),
            'incidents' => TransportIncident::where('vehicle_id', $vehicle->id)->latest('id')->limit(5)->get(), 'staff' => TransportStaff::where('active', true)->orderBy('name')->get(),
            'km' => (int) TransportTrip::where('vehicle_id', $vehicle->id)->where('status', 'completed')->whereNotNull('end_odometer')->whereNotNull('start_odometer')->whereMonth('trip_date', now()->month)->selectRaw('sum(end_odometer - start_odometer) as k')->value('k'),
            'canManage' => $request->user()->hasAnyRole(['admin', 'transport']),
        ]);
    }

    public function unblock(Request $request, TransportVehicle $vehicle): RedirectResponse
    {
        $request->validate(['note' => ['required', 'string', 'max:200']], ['note.required' => 'Say what was done to put it right.']);

        $vehicle->update(['blocked_reason' => null, 'blocked_source' => null, 'notes' => trim(($vehicle->notes ? $vehicle->notes . ' | ' : '') . 'Cleared ' . today()->format('j M') . ': ' . $request->input('note'))]);

        return back()->with('success', 'The vehicle can be used again.');
    }

    private function vehicleData(Request $request, ?TransportVehicle $v = null): array
    {
        $d = $request->validate([
            'reg_no' => ['required', 'string', 'max:20', Rule::unique('transport_vehicles', 'reg_no')->ignore($v?->id)], 'name' => ['required', 'string', 'max:60'], 'make' => ['nullable', 'string', 'max:60'],
            'model' => ['nullable', 'string', 'max:60'], 'year' => ['nullable', 'integer', 'between:1980,2100'], 'seats' => ['required', 'integer', 'min:4', 'max:100'], 'fuel' => ['required', Rule::in(array_keys(config('transport.fuels')))],
            'odometer' => ['nullable', 'integer', 'min:0'], 'asset_id' => ['nullable', 'exists:assets,id'], 'status' => ['required', 'in:active,repair,retired'], 'notes' => ['nullable', 'string', 'max:300'],
        ], ['reg_no.unique' => 'A vehicle with that registration already exists.']);

        $d['reg_no'] = strtoupper(preg_replace('/\s+/', ' ', trim($d['reg_no'])));
        $d['odometer'] = (int) ($d['odometer'] ?? 0);

        return $d;
    }

    /* ================================================================
     |  Drivers and conductors
     * ================================================================ */

    public function staff(): View
    {
        $staff = TransportStaff::with(['documents', 'user'])->orderByDesc('active')->orderBy('name')->get()->map(fn ($s) => ['s' => $s, 'rows' => Compliance::staffRows($s)]);

        return view('transport.staff', ['staff' => $staff]);
    }

    public function staffForm(?TransportStaff $staff = null): View
    {
        $staff?->load('documents');

        return view('transport.staff_form', [
            's' => $staff ?? new TransportStaff(['kind' => 'driver', 'active' => true]), 'editing' => (bool) $staff, 'rows' => $staff ? Compliance::staffRows($staff) : collect(),
            'users' => User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->where('name', 'driver'))->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function staffStore(Request $request): RedirectResponse
    {
        $s = TransportStaff::create($this->staffData($request) + ['active' => true]);

        return redirect()->route('transport.staff.edit', $s)->with('success', "{$s->name} added. Now record their documents below.");
    }

    public function staffUpdate(Request $request, TransportStaff $staff): RedirectResponse
    {
        $staff->update($this->staffData($request, $staff));

        return back()->with('success', 'Details updated.');
    }

    public function staffToggle(TransportStaff $staff): RedirectResponse
    {
        $staff->update(['active' => ! $staff->active]);

        return back()->with('success', $staff->active ? 'Marked as working again.' : 'Marked as no longer working on the buses.');
    }

    private function staffData(Request $request, ?TransportStaff $s = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:30'], 'kind' => ['required', 'in:driver,conductor'], 'licence_no' => ['nullable', 'string', 'max:40'],
            'licence_class' => ['nullable', 'string', 'max:20'], 'emergency_name' => ['nullable', 'string', 'max:120'], 'emergency_phone' => ['nullable', 'string', 'max:30'], 'notes' => ['nullable', 'string', 'max:300'],
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('transport_staff', 'user_id')->ignore($s?->id)],
        ], ['user_id.unique' => 'That login is already linked to someone else.']);
    }

    /* ================================================================
     |  Documents, checks and fuel
     * ================================================================ */

    public function docStore(Request $request): RedirectResponse
    {
        $d = $request->validate(['owner' => ['required', 'in:vehicle,staff'], 'owner_id' => ['required', 'integer'], 'type' => ['required', 'string', 'max:20'], 'number' => ['nullable', 'string', 'max:60'],
            'issued_on' => ['nullable', 'date'], 'expires_on' => ['nullable', 'date'], 'notes' => ['nullable', 'string', 'max:200'], 'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120']]);

        $types = $d['owner'] === 'vehicle' ? config('transport.vehicle_docs') : config('transport.staff_docs');

        abort_unless(isset($types[$d['type']]), 422);

        $owner = $d['owner'] === 'vehicle' ? TransportVehicle::findOrFail($d['owner_id']) : TransportStaff::findOrFail($d['owner_id']);

        $doc = TransportDocument::create([($d['owner'] === 'vehicle' ? 'vehicle_id' : 'staff_id') => $owner->id, 'type' => $d['type'], 'number' => $d['number'] ?? null, 'issued_on' => $d['issued_on'] ?? null,
            'expires_on' => $d['expires_on'] ?? null, 'notes' => $d['notes'] ?? null, 'uploaded_by' => $request->user()->id]);

        if ($request->hasFile('file')) {
            $doc->update(EvidenceImages::store($request->file('file'), 'transport/' . $d['owner'] . '-' . $owner->id));
        }

        return back()->with('success', $types[$d['type']][0] . ' recorded.');
    }

    public function docDestroy(TransportDocument $document): RedirectResponse
    {
        if ($document->path) {
            Storage::disk('local')->delete(array_filter([$document->path, $document->thumb_path]));
        }

        $document->delete();

        return back()->with('success', 'Document removed.');
    }

    public function docFile(Request $request, TransportDocument $document)
    {
        abort_unless($document->path && Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->response($document->path, $document->original_name, ['Content-Type' => $document->mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function checkStore(Request $request): RedirectResponse
    {
        $d = $request->validate(['vehicle_id' => ['required', 'exists:transport_vehicles,id'], 'items' => ['nullable', 'array'], 'notes' => ['nullable', 'string', 'max:300']]);

        $v     = TransportVehicle::findOrFail($d['vehicle_id']);
        $staff = TransportStaff::where('user_id', $request->user()->id)->first();
        $check = Transport::recordCheck($v, collect($d['items'] ?? [])->map(fn ($x) => true)->all(), $d['notes'] ?? null, $staff, $request->user());

        return back()->with($check->critical_failed ? 'error' : 'success', $check->critical_failed
            ? 'Check saved, but an important item failed. The vehicle is blocked and the coordinator has been told.'
            : ($check->failed ? "Check saved. {$check->failed} minor " . ($check->failed === 1 ? 'item needs' : 'items need') . ' attention.' : 'Check passed. Safe travels.'));
    }

    public function fuelStore(Request $request): RedirectResponse
    {
        $d = $request->validate(['vehicle_id' => ['required', 'exists:transport_vehicles,id'], 'fuel_date' => ['required', 'date', 'before_or_equal:today'], 'litres' => ['required', 'numeric', 'min:1', 'max:1000'],
            'cost' => ['required', 'numeric', 'min:1', 'max:10000000'], 'odometer' => ['nullable', 'integer', 'min:0'], 'station' => ['nullable', 'string', 'max:80'], 'notes' => ['nullable', 'string', 'max:200']]);

        $log = Transport::logFuel($d, $request->user(), $request->boolean('expense'));

        return back()->with('success', 'Fuel recorded.' . ($log->expense_id ? ' An expense was created for it.' : ''));
    }
}
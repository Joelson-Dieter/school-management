<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetLocation;
use App\Models\AssetVerification;
use App\Support\Assets\Assets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $last = AssetVerification::selectRaw('location_id, max(taken_on) as last')->groupBy('location_id')->pluck('last', 'location_id');

        return view('assets.verifications', [
            'history' => AssetVerification::with(['location', 'creator', 'lines'])->orderByDesc('taken_on')->orderByDesc('id')->limit(12)->get(),
            'rooms' => AssetLocation::where('active', true)->withCount(['assets as live' => fn ($q) => $q->where('status', '!=', 'disposed')])->orderBy('name')->get()->map(fn ($l) => ['l' => $l, 'last' => $last[$l->id] ?? null]),
            'months' => (int) config('assets.verify_months'), 'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'storekeeper']),
        ]);
    }

    public function create(AssetLocation $location): View
    {
        return view('assets.verify_form', ['location' => $location, 'assets' => Asset::with('category')->where('location_id', $location->id)->where('status', '!=', 'disposed')->orderBy('tag')->get()]);
    }

    public function store(Request $request, AssetLocation $location): RedirectResponse
    {
        $d = $request->validate(['taken_on' => ['required', 'date', 'before_or_equal:today'], 'note' => ['nullable', 'string', 'max:255'], 'lines' => ['required', 'array'],
            'lines.*.found' => ['required', 'integer', 'min:0'], 'lines.*.condition' => ['nullable', Rule::in(array_keys(config('assets.conditions')))], 'lines.*.note' => ['nullable', 'string', 'max:200']]);

        $v = Assets::verify($d + ['location_id' => $location->id], $request->user());

        return redirect()->route('assets.verify')->with($v->missing > 0 ? 'error' : 'success',
            "{$location->name} verified: {$v->found} of {$v->expected} items found" . ($v->missing > 0 ? ", {$v->missing} missing. Request a disposal for anything that is lost." : '.'));
    }
}
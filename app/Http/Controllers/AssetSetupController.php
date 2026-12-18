<?php

namespace App\Http\Controllers;

use App\Models\AssetCategory;
use App\Models\AssetLocation;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetSetupController extends Controller
{
    public function index(): View
    {
        return view('assets.setup', [
            'categories' => AssetCategory::withCount('assets')->orderBy('sort_order')->get(),
            'locations' => AssetLocation::withCount(['assets as live' => fn ($q) => $q->where('status', '!=', 'disposed')])->orderBy('name')->get(),
        ]);
    }

    public function categoryStore(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:asset_categories,name'], 'prefix' => ['required', 'alpha', 'min:2', 'max:6', 'unique:asset_categories,prefix'],
            'useful_life_years' => ['required', 'numeric', 'min:0.5', 'max:100'], 'residual_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], ['prefix.unique' => 'That prefix is already used.', 'prefix.alpha' => 'The prefix must be letters only.']);

        AssetCategory::create(['name' => trim($d['name']), 'prefix' => strtoupper($d['prefix']), 'useful_life_years' => $d['useful_life_years'], 'residual_percent' => $d['residual_percent'] ?? 0,
            'sort_order' => (int) AssetCategory::max('sort_order') + 1, 'active' => true]);

        return back()->with('success', 'Category added.');
    }

    public function categoryUpdate(Request $request, AssetCategory $category): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('asset_categories', 'name')->ignore($category->id)],
            'useful_life_years' => ['required', 'numeric', 'min:0.5', 'max:100'], 'residual_percent' => ['nullable', 'numeric', 'min:0', 'max:100']]);

        $category->update(['name' => trim($d['name']), 'useful_life_years' => $d['useful_life_years'], 'residual_percent' => $d['residual_percent'] ?? 0]);

        return back()->with('success', 'Category updated. Depreciation figures use the new life straight away.');
    }

    public function categoryToggle(AssetCategory $category): RedirectResponse
    {
        $category->update(['active' => ! $category->active]);

        return back()->with('success', $category->active ? 'Category is active again.' : 'Category hidden from new assets.');
    }

    public function locationStore(Request $request): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:asset_locations,name'], 'kind' => ['required', Rule::in(array_keys(config('assets.location_kinds')))]]);

        AssetLocation::create(['name' => trim($d['name']), 'kind' => $d['kind'], 'active' => true]);

        return back()->with('success', 'Location added.');
    }

    public function locationUpdate(Request $request, AssetLocation $location): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('asset_locations', 'name')->ignore($location->id)], 'kind' => ['required', Rule::in(array_keys(config('assets.location_kinds')))]]);

        $location->update(['name' => trim($d['name']), 'kind' => $d['kind']]);

        return back()->with('success', 'Location updated.');
    }

    public function locationToggle(AssetLocation $location): RedirectResponse
    {
        $location->update(['active' => ! $location->active]);

        return back()->with('success', $location->active ? 'Location is active again.' : 'Location hidden.');
    }

    /** One location for each classroom, so furniture can be registered against it */
    public function fromClasses(): RedirectResponse
    {
        $n = 0;

        foreach (SchoolClass::all() as $class) {
            if (AssetLocation::where('school_class_id', $class->id)->orWhere('name', $class->name)->doesntExist()) {
                AssetLocation::create(['name' => $class->name, 'kind' => 'classroom', 'school_class_id' => $class->id, 'active' => true]);
                $n++;
            }
        }

        return back()->with('success', $n ? "{$n} classroom locations added." : 'Every class already has a location.');
    }
}
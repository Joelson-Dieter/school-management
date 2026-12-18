<?php

namespace App\Http\Controllers;

use App\Models\DonorCampaign;
use App\Models\Income;
use App\Support\Donors\Giving;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(Request $request): View
    {
        $campaigns = DonorCampaign::orderByRaw("field(status, 'active', 'planned', 'closed')")->orderBy('name')->get();

        return view('campaigns.index', [
            'campaigns' => $campaigns, 'progress' => $campaigns->mapWithKeys(fn ($c) => [$c->id => Giving::campaign($c)]),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'fundraiser']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $c = DonorCampaign::create($this->data($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('campaigns.show', $c)->with('success', "Campaign \"{$c->name}\" created. Tag gifts and pledges to it so progress is tracked.");
    }

    public function show(Request $request, DonorCampaign $campaign): View
    {
        return view('campaigns.show', [
            'campaign' => $campaign, 'p' => Giving::campaign($campaign),
            'gifts' => Income::with(['payer', 'receipts' => fn ($q) => $q->where('status', 'valid')])->where('campaign_id', $campaign->id)->where('status', '!=', 'cancelled')->orderByDesc('income_date')->limit(40)->get(),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'fundraiser']),
        ]);
    }

    public function update(Request $request, DonorCampaign $campaign): RedirectResponse
    {
        $campaign->update($this->data($request, $campaign));

        return back()->with('success', 'Campaign updated.');
    }

    private function data(Request $request, ?DonorCampaign $c = null): array
    {
        return $request->validate([
            'name'     => ['required', 'string', 'max:150', Rule::unique('donor_campaigns', 'name')->ignore($c?->id)],
            'purpose'  => ['nullable', 'string', 'max:3000'],
            'goal'     => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'starts_on' => ['nullable', 'date'],
            'ends_on'  => ['nullable', 'date', 'after_or_equal:starts_on'],
            'status'   => ['required', 'in:planned,active,closed'],
            'notes'    => ['nullable', 'string', 'max:2000'],
        ], ['name.unique' => 'A campaign with that name already exists.']);
    }
}
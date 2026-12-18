@php use App\Support\Money; [$l, $b] = $campaign->statusMeta(); @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $campaign->name }}</h1><p class="sm-subtitle"><span class="sm-badge {{ $b }}">{{ $l }}</span> &nbsp;{{ $campaign->purpose }}</p></div>
            <div class="sm-header-actions"><a href="{{ route('campaigns.index') }}" class="sm-btn sm-btn-outline">All Campaigns</a>@if ($canManage)<a href="{{ route('pledges.create', ['campaign' => $campaign->id]) }}" class="sm-btn">Record a Pledge</a>@endif</div></div>
        @include('donors._nav')
        @include('fees._alerts')

        <div class="sm-stats" style="grid-template-columns: repeat(4, 1fr);">
            <div class="sm-stat"><div><p class="sm-stat-label">Goal (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ $campaign->goal > 0 ? Money::format($campaign->goal, false) : '-' }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Raised (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($p['raised'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Pledged, to Arrive</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($p['pledged'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Still to Find</p><p class="sm-stat-value" style="font-size: 22px;">{{ $campaign->goal > 0 ? Money::format($p['to_find'], false) : '-' }}</p></div></div>
        </div>
        @if ($campaign->goal > 0)<div class="sm-panel"><div class="sm-panel-body"><div class="sm-cover" style="height: 14px;"><span style="width: {{ $p['percent'] }}%"></span></div><p class="sm-meta" style="margin: 8px 0 0;">{{ $p['percent'] }}% raised, {{ $p['percent_pledged'] }}% with what is promised.</p></div></div>@endif

        @if ($canManage)<details class="sm-panel"><summary class="sm-panel-summary">Edit campaign</summary><form method="POST" action="{{ route('campaigns.update', $campaign) }}" class="sm-inline-form" style="border-bottom: none;">@csrf @method('PUT') @include('campaigns._fields', ['campaign' => $campaign])<div class="sm-inline-actions"><button type="submit" class="sm-btn">Save</button></div></form></details>@endif

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Gifts and Pledged Payments</h2></div></div><div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;"><thead><tr><th>Date</th><th>From</th><th>What</th><th class="sm-num">Amount</th><th>Status</th></tr></thead>
            <tbody>@forelse ($gifts as $g)<tr><td>{{ $g->income_date->format('d M Y') }}</td><td>{{ $g->payer ? \App\Support\Donors\Giving::display($g->payer, true) : $g->payer_name }}</td><td><a href="{{ route('income.show', $g) }}" class="sm-name" style="text-decoration: none;">{{ \Illuminate\Support\Str::limit($g->title, 46) }}</a></td><td class="sm-num">{{ Money::format($g->amount, false) }}</td><td>{{ $g->statusMeta()[0] }}</td></tr>@empty<tr><td colspan="5"><div class="sm-empty" style="padding: 24px;"><p>No gifts are tagged to this campaign yet.</p></div></td></tr>@endforelse</tbody></table></div></div>
    </div></div>
</x-app-layout>
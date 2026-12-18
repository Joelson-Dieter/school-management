@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Fundraising Report</h1><p class="sm-subtitle">{{ $year }} · gifts and grants received. Anonymous donors are shown as "Anonymous donor" unless you ask for names.</p></div>
            <div class="sm-header-actions no-print"><a href="{{ route('donors.report', ['year' => $year - 1]) }}" class="sm-btn sm-btn-outline">&larr; {{ $year - 1 }}</a><a href="{{ route('donors.report', ['year' => $year + 1]) }}" class="sm-btn sm-btn-outline">{{ $year + 1 }} &rarr;</a>
                <a href="{{ route('donors.report', ['year' => $year] + ($showNames ? [] : ['names' => 1])) }}" class="sm-btn sm-btn-outline">{{ $showNames ? 'Board Version' : 'Show Names' }}</a><button type="button" class="sm-btn" onclick="window.print()">Print</button></div></div>

        @include('donors._nav')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Raised, {{ now()->year }} (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($stats['raised'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">New Donors</p><p class="sm-stat-value">{{ $stats['new'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Repeat Donors</p><p class="sm-stat-value">{{ $stats['repeat'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Lapsed</p><p class="sm-stat-value">{{ $stats['lapsed'] }}</p></div></div>
        </div>

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>By Year</h2></div></div><div class="sm-panel-body">@foreach ($byYear as $y)<div class="sm-kv"><span>{{ $y->y }}</span><span>{{ Money::format($y->total) }} · {{ $y->donors }} {{ $y->donors == 1 ? 'donor' : 'donors' }}</span></div>@endforeach</div></div>
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Largest Donors, {{ $year }}</h2></div></div><div class="sm-panel-body">@forelse ($top as $t)<div class="sm-kv"><span>{{ $t['name'] }}</span><span>{{ Money::format($t['total']) }}</span></div>@empty<p class="sm-meta" style="margin: 0;">No gifts this year.</p>@endforelse</div></div>
        </div>

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>By Source, {{ $year }}</h2></div></div><div class="sm-panel-body">@forelse ($bySource as $s)<div class="sm-kv"><span>{{ $s->name }}</span><span>{{ Money::format($s->total) }}</span></div>@empty<p class="sm-meta" style="margin: 0;">None.</p>@endforelse</div></div>
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>By Campaign, {{ $year }}</h2></div></div><div class="sm-panel-body">@forelse ($byCampaign as $c)<div class="sm-kv"><span>{{ $c->name }}</span><span>{{ Money::format($c->total) }}</span></div>@empty<p class="sm-meta" style="margin: 0;">No gifts are tagged to a campaign.</p>@endforelse</div></div>
        </div>
    </div></div>
</x-app-layout>
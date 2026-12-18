@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Feeding Programme</h1><p class="sm-subtitle">Who eats, what is on the menu, and whether the stores can cover it.</p></div>
            @if ($canManage)<a href="{{ route('feeding.service.create') }}" class="sm-btn">Record a Meal</a>@endif</div>
        @include('stores._nav')
        @include('fees._alerts')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Learners on Meals</p><p class="sm-stat-value">{{ number_format($today['enrolled']) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Absent Today (of those)</p><p class="sm-stat-value">{{ $today['absent'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Paying / Free / Sponsored</p><p class="sm-stat-value" style="font-size: 22px;">{{ $enrolment['paying'] ?? 0 }} / {{ $enrolment['free'] ?? 0 }} / {{ $enrolment['sponsored'] ?? 0 }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Meals Recorded Today</p><p class="sm-stat-value">{{ $services->count() }} of {{ $meals->count() }}</p></div></div>
        </div>

        @if ($today['enrolled'] === 0)<div class="sm-alert"><div>No learner is enrolled for meals yet. <a href="{{ route('feeding.enrolment') }}">Set who eats</a>, so servings and forecasts are worked out.</div></div>@endif

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>Next 5 School Days</h2><p>What the weekly menu needs against stock</p></div><a href="{{ route('feeding.forecast') }}" class="sm-btn sm-btn-sm sm-btn-light">Full Forecast</a></div></div>
                <div class="sm-panel-body">
                    @php $short = $forecast['rows']->where('short', '>', 0); @endphp
                    @forelse ($short->take(8) as $r)<div class="sm-kv"><span>{{ $r['item']->name }}</span><span class="sm-over">short {{ $r['item']->fmt($r['short']) }}</span></div>
                    @empty<p class="sm-meta" style="margin: 0;">{{ $forecast['rows']->isEmpty() ? 'No weekly menu is set up yet.' : 'The stores cover the next 5 school days.' }}</p>@endforelse
                </div></div>
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Recent Meals</h2></div></div><div class="sm-panel-body">
                @forelse ($recent as $s)<div class="sm-kv"><span>{{ $s->mealType?->name }}<br><small>{{ $s->served_on->format('D d M') }}</small></span><span>{{ number_format($s->servings) }} served<br><small>KES {{ number_format($s->cost_per_serving, 2) }} each</small></span></div>@empty<p class="sm-meta" style="margin: 0;">No meals recorded yet.</p>@endforelse</div></div>
        </div>
    </div></div>
</x-app-layout>
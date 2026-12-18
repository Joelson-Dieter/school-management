<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Asset Verification</h1><p class="sm-subtitle">Walk through a room with the list, and record what is there, in what condition, and what is missing.</p></div></div>
        @include('assets._nav')
        @include('fees._alerts')

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Rooms</h2><p>Start a verification for a room</p></div></div><div class="sm-panel-body">
            @foreach ($rooms as $r)@php $late = $r['l']->live > 0 && (! $r['last'] || \Carbon\Carbon::parse($r['last'])->lt(now()->subMonths($months))); @endphp
                <div class="sm-kv"><span>{{ $r['l']->name }} <small>({{ $r['l']->live }} records)</small></span><span class="{{ $late ? 'sm-over' : '' }}">{{ $r['last'] ? 'Last ' . \Carbon\Carbon::parse($r['last'])->format('d M Y') : ($r['l']->live ? 'Never verified' : '') }} @if ($canManage && $r['l']->live > 0)<a href="{{ route('assets.verify.create', $r['l']) }}" class="sm-btn sm-btn-sm {{ $late ? '' : 'sm-btn-outline' }}">Verify</a>@endif</span></div>@endforeach</div></div>

        @foreach ($history as $v)@php $missing = $v->lines->filter(fn ($l) => $l->found_qty < $l->expected_qty); @endphp
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>{{ $v->location?->name }}, {{ $v->taken_on->format('d M Y') }}</h2><p>{{ $v->found }} of {{ $v->expected }} found · by {{ $v->creator?->name }}</p></div></div>
                @if ($missing->isNotEmpty())<div class="sm-panel-body">@foreach ($missing as $l)<div class="sm-kv"><span><a href="{{ route('assets.show', $l->asset) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $l->asset->tag }}</a> {{ $l->asset->name }}<br><small>{{ $l->note }}</small></span><span class="sm-over">{{ $l->found_qty }} of {{ $l->expected_qty }} found</span></div>@endforeach</div>@endif</div>
        @endforeach
    </div></div>
</x-app-layout>
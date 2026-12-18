@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Campaigns</h1><p class="sm-subtitle">Appeals with a goal. Tag gifts and pledges to a campaign to track progress.</p></div></div>
        @include('donors._nav')
        @include('fees._alerts')

        @if ($canManage)
            <details class="sm-panel" {{ $errors->any() ? 'open' : '' }}><summary class="sm-panel-summary">Start a campaign</summary>
                <form method="POST" action="{{ route('campaigns.store') }}" class="sm-inline-form" style="border-bottom: none;">@csrf @include('campaigns._fields', ['campaign' => null])<div class="sm-inline-actions"><button type="submit" class="sm-btn">Create Campaign</button></div></form></details>
        @endif

        @forelse ($campaigns as $c)@php [$l, $b] = $c->statusMeta(); $p = $progress[$c->id]; @endphp
            <div class="sm-panel"><div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>{{ $c->name }}</h2><p>{{ $c->starts_on?->format('d M Y') }}{{ $c->ends_on ? ' to ' . $c->ends_on->format('d M Y') : '' }} · <span class="sm-badge {{ $b }}" style="margin: 0;">{{ $l }}</span></p></div><a href="{{ route('campaigns.show', $c) }}" class="sm-btn sm-btn-sm sm-btn-light">Open</a></div></div>
                <div class="sm-panel-body">
                    @if ($c->goal > 0)
                        <div class="sm-progress-label"><span>Raised KES {{ number_format($p['raised']) }} of {{ number_format($c->goal) }}</span><span>{{ $p['percent'] }}%</span></div>
                        <div class="sm-cover"><span style="width: {{ $p['percent'] }}%"></span></div>
                        <p class="sm-meta" style="margin: 8px 0 0;">Pledged and still to arrive KES {{ number_format($p['pledged']) }} · still to find KES {{ number_format($p['to_find']) }}</p>
                    @else<p class="sm-meta" style="margin: 0;">Raised KES {{ number_format($p['raised']) }}. No goal is set.</p>@endif
                </div></div>
        @empty<div class="sm-panel"><div class="sm-empty"><h3>No campaigns yet</h3><p>Start one for a library, a bursary fund or a building project.</p></div></div>@endforelse
    </div></div>
</x-app-layout>
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap" style="max-width: 640px;">
        <div class="sm-header"><div><h1 class="sm-title">My Trips Today</h1><p class="sm-subtitle">{{ today()->format('l, d F') }}</p></div></div>
        @include('fees._alerts')
        @unless ($staff)<div class="sm-alert"><div>Your login is not linked to a driver record yet. Ask the transport coordinator to link it.</div></div>@endunless
        @forelse ($trips as $t)@php [$sl, $sb] = $t->statusMeta(); @endphp
            <a href="{{ route('transport.trips.show', $t) }}" class="sm-panel" style="display: block; text-decoration: none; color: inherit;"><div class="sm-panel-body" style="padding: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;"><div><div style="font-size: 20px; font-weight: 800; color: var(--sm-primary);">{{ $t->route->name }}</div><div style="font-size: 16px;">{{ $t->direction === 'am' ? 'Morning, to school' : 'Afternoon, going home' }}</div><div class="sm-meta">{{ $t->vehicle?->label() }} · {{ $t->people }} learners</div></div><span class="sm-badge {{ $sb }}" style="font-size: 14px; padding: 6px 12px;">{{ $sl }}</span></div></div></a>
        @empty<div class="sm-panel"><div class="sm-empty"><h3>No trips for you today</h3><p>Check with the transport coordinator if you expected one.</p></div></div>@endforelse
        <a href="{{ route('transport.incidents.create') }}" class="sm-btn sm-btn-outline" style="width: 100%; padding: 14px; font-size: 16px;">Report a Problem or Incident</a>
    </div></div>
</x-app-layout>
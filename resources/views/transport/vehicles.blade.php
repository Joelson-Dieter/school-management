<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Vehicles</h1></div>@hasanyrole('admin|transport')<a href="{{ route('transport.vehicles.create') }}" class="sm-btn">Add a Vehicle</a>@endhasanyrole</div>
        @include('transport._nav')
        @include('fees._alerts')
        @forelse ($vehicles as $x)@php $v = $x['v']; $bad = $x['rows']->whereIn('state', ['expired', 'missing']); $soon = $x['rows']->where('state', 'expiring'); @endphp
            <div class="sm-panel" style="{{ $v->status === 'retired' ? 'opacity: .55;' : '' }}"><div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>{{ $v->name }} · {{ $v->reg_no }}</h2><p>{{ trim($v->make . ' ' . $v->model) ?: 'Vehicle' }} · {{ $v->seats }} seats · {{ number_format($v->odometer) }} km · {{ ucfirst($v->status) }}</p></div><a href="{{ route('transport.vehicles.show', $v) }}" class="sm-btn sm-btn-sm sm-btn-light">Open</a></div></div>
                <div class="sm-panel-body" style="display: flex; gap: 8px; flex-wrap: wrap;">
                    @if ($v->isBlocked())<span class="sm-badge sm-badge-active">BLOCKED: {{ $v->blocked_reason }}</span>@endif
                    @if ($bad->isNotEmpty())<span class="sm-badge sm-badge-active">{{ $bad->pluck('label')->implode(', ') }}: {{ $bad->first()['state'] === 'expired' ? 'expired' : 'missing' }}</span>@endif
                    @if ($soon->isNotEmpty())<span class="sm-badge sm-badge-transferred">Expiring: {{ $soon->pluck('label')->implode(', ') }}</span>@endif
                    <span class="sm-badge {{ $x['check'] ? ($x['check']->critical_failed ? 'sm-badge-active' : 'sm-badge-graduated') : 'sm-badge-suspended' }}">{{ $x['check'] ? ($x['check']->critical_failed ? 'Failed today\'s check' : 'Checked today') : 'Not checked today' }}</span>
                    @if (! $v->isBlocked() && $bad->isEmpty() && $soon->isEmpty())<span class="sm-badge sm-badge-graduated">Documents in order</span>@endif</div></div>
        @empty<div class="sm-panel"><div class="sm-empty"><h3>No vehicles yet</h3><p>Add the school bus to get started.</p></div></div>@endforelse
    </div></div>
</x-app-layout>
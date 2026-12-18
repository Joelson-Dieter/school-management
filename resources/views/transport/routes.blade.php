<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Routes</h1></div>@hasanyrole('admin|transport')<a href="{{ route('transport.routes.create') }}" class="sm-btn">New Route</a>@endhasanyrole</div>
        @include('transport._nav')
        @include('fees._alerts')
        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 800px;"><thead><tr><th>Route</th><th>Bus</th><th>Driver</th><th class="sm-num">Stops</th><th class="sm-num">Learners</th><th class="sm-num">Fee a term</th><th></th></tr></thead>
            <tbody>@forelse ($routes as $r)<tr style="{{ $r->active ? '' : 'opacity: .55;' }}"><td><a href="{{ route('transport.routes.show', $r) }}" class="sm-name" style="text-decoration: none;">{{ $r->name }}</a></td><td>{{ $r->vehicle?->name ?? '-' }}</td><td>{{ $r->driver?->name ?? '-' }}</td><td class="sm-num">{{ $r->routeStops->count() }}</td>
                <td class="sm-num {{ $r->vehicle && $r->learners > $r->vehicle->seats ? 'sm-over' : '' }}">{{ $r->learners }}{{ $r->vehicle ? ' / ' . $r->vehicle->seats : '' }}</td><td class="sm-num">{{ number_format($r->fee_per_term, 2) }}</td><td><a href="{{ route('transport.routes.show', $r) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>
            @empty<tr><td colspan="7"><div class="sm-empty"><h3>No routes yet</h3><p>A route is the path one bus takes, with its stops.</p></div></td></tr>@endforelse</tbody></table></div></div>
    </div></div>
</x-app-layout>
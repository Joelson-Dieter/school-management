<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Trips</h1><p class="sm-subtitle">{{ $date->format('l, d F Y') }}</p></div>
            <div class="sm-header-actions no-print"><a href="{{ route('transport.trips', ['date' => $date->copy()->subDay()->format('Y-m-d')]) }}" class="sm-btn sm-btn-outline">&larr; Previous</a><a href="{{ route('transport.trips', ['date' => today()->format('Y-m-d')]) }}" class="sm-btn sm-btn-outline">Today</a><a href="{{ route('transport.trips', ['date' => $date->copy()->addDay()->format('Y-m-d')]) }}" class="sm-btn sm-btn-outline">Next &rarr;</a>
                @if ($canManage && ! $date->lt(today()))<form method="POST" action="{{ route('transport.trips.generate') }}" style="display: inline;">@csrf<input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}"><button type="submit" class="sm-btn">Create Trips for This Day</button></form>@endif</div></div>
        @include('transport._nav')
        @include('fees._alerts')
        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 820px;"><thead><tr><th>Route</th><th>Run</th><th>Bus</th><th>Driver</th><th class="sm-num">Learners</th><th>Status</th><th></th></tr></thead>
            <tbody>@forelse ($trips as $t)@php [$sl, $sb] = $t->statusMeta(); @endphp
                <tr><td><strong>{{ $t->route->name }}</strong></td><td>{{ $t->direction === 'am' ? 'Morning' : 'Afternoon' }}</td><td>{{ $t->vehicle?->name ?? '-' }}</td><td>{{ $t->driver?->name ?? '-' }}{{ $t->conductor ? ' + ' . $t->conductor->name : '' }}</td><td class="sm-num">{{ $t->people }}{{ $t->on_n ? ' (' . $t->on_n . ' on board)' : '' }}</td>
                    <td><span class="sm-badge {{ $sb }}">{{ $sl }}</span>{!! $t->delay_minutes ? '<div class="sm-over">' . $t->delay_minutes . ' min late</div>' : '' !!}</td>
                    <td style="white-space: nowrap;"><a href="{{ route('transport.trips.show', $t) }}" class="sm-btn sm-btn-sm">Open</a> <a href="{{ route('transport.manifest', ['route' => $t->route_id, 'direction' => $t->direction, 'date' => $date->format('Y-m-d')]) }}" target="_blank" class="sm-btn sm-btn-sm sm-btn-outline">Print list</a></td></tr>
            @empty<tr><td colspan="7"><div class="sm-empty"><h3>No trips on this day</h3><p>Trips are created from enrolments. {{ $canManage ? 'Use the button above.' : '' }}</p></div></td></tr>@endforelse</tbody></table></div></div>
    </div></div>
</x-app-layout>
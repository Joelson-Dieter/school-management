<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">School Transport</h1><p class="sm-subtitle">Today's buses, what needs attention, and everything you need to run the service.</p></div>
            @if ($canManage)<div class="sm-header-actions"><form method="POST" action="{{ route('transport.trips.generate') }}">@csrf<input type="hidden" name="date" value="{{ today()->format('Y-m-d') }}"><button type="submit" class="sm-btn">Create Today's Trips</button></form></div>@endif</div>
        @include('transport._nav')
        @include('fees._alerts')

        @if ($done < count($steps))
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Getting Started</h2><p>{{ $done }} of {{ count($steps) }} done. Follow these in order.</p></div></div><div class="sm-panel-body">
                @foreach ($steps as $i => [$label, $ok, $url, $hint])<div class="sm-kv"><span><strong>{{ $i + 1 }}. {{ $label }}</strong><br><small>{{ $hint }}</small></span><span>@if ($ok)<span class="sm-badge sm-badge-graduated">Done</span>@else<a href="{{ $url }}" class="sm-btn sm-btn-sm">Do this</a>@endif</span></div>@endforeach</div></div>
        @endif

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Trips Today</p><p class="sm-stat-value">{{ $s['trips'] }}</p><p class="sm-meta" style="margin: 2px 0 0;">{{ $s['running'] }} on the way · {{ $s['done'] }} finished</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Learners on the Bus</p><p class="sm-stat-value">{{ $s['learners'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Applications Waiting</p><p class="sm-stat-value">{{ $s['pending'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Open Incidents</p><p class="sm-stat-value">{{ $s['incidents'] }}</p></div></div>
        </div>

        @if ($s['pending'] > 0)<div class="sm-alert"><div>{{ $s['pending'] }} {{ $s['pending'] === 1 ? 'family is' : 'families are' }} waiting for a bus place. <a href="{{ route('transport.enrolments', ['status' => 'pending']) }}">Decide now</a>.</div></div>@endif
        @if ($s['no_stop'] > 0)<div class="sm-alert"><div>{{ $s['no_stop'] }} enrolled {{ $s['no_stop'] === 1 ? 'learner has' : 'learners have' }} no stop chosen, so the driver cannot find them. <a href="{{ route('transport.enrolments') }}">Fix it</a>.</div></div>@endif
        @if ($s['blocked'] > 0)<div class="sm-alert"><div><strong>{{ $s['blocked'] }} {{ $s['blocked'] === 1 ? 'vehicle is' : 'vehicles are' }} blocked</strong> and cannot be used. <a href="{{ route('transport.vehicles') }}">See which</a>.</div></div>@endif

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Today's Trips</h2></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 720px;"><thead><tr><th>Route</th><th>Run</th><th>Bus and driver</th><th>Learners</th><th>Status</th><th></th></tr></thead>
                <tbody>@forelse ($trips as $t)@php [$sl, $sb] = $t->statusMeta(); @endphp
                    <tr><td><strong>{{ $t->route->name }}</strong></td><td>{{ $t->direction === 'am' ? 'Morning' : 'Afternoon' }}</td><td>{{ $t->vehicle?->name ?? 'No bus' }}<div class="sm-meta">{{ $t->driver?->name ?? 'No driver' }}</div></td>
                        <td>{{ $t->expected_n }} expected{{ $t->status === 'in_progress' ? ' · ' . $t->boarded_n . ' on board' : '' }}{{ $t->off_n ? ' · ' . $t->off_n . ' off' : '' }}</td><td><span class="sm-badge {{ $sb }}">{{ $sl }}</span>{!! $t->delay_minutes ? '<div class="sm-over">' . $t->delay_minutes . ' min late</div>' : '' !!}</td>
                        <td><a href="{{ route('transport.trips.show', $t) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>
                @empty<tr><td colspan="6"><div class="sm-empty"><h3>No trips today</h3><p>{{ $canManage ? 'Click Create Today\'s Trips, once routes and learners are set up.' : 'None are scheduled.' }}</p></div></td></tr>@endforelse</tbody></table></div></div>

        @if ($alerts['items']->isNotEmpty())
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Documents Needing Attention</h2><p>{{ $alerts['expired'] }} expired · {{ $alerts['missing'] }} not recorded · {{ $alerts['expiring'] }} expiring soon</p></div></div><div class="sm-panel-body">
                @foreach ($alerts['items']->take(12) as $i)<div class="sm-kv"><span><a href="{{ $i['url'] }}" style="color: var(--sm-primary); font-weight: 600;">{{ $i['who'] }}</a><br><small>{{ $i['label'] }}</small></span><span class="{{ in_array($i['state'], ['expired', 'missing'], true) ? 'sm-over' : '' }}">{{ ['expired' => 'Expired', 'missing' => 'Not recorded', 'expiring' => 'In ' . $i['days'] . ' days'][$i['state']] }}</span></div>@endforeach</div></div>
        @endif
    </div></div>
</x-app-layout>
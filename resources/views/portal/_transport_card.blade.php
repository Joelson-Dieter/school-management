@php $card = \App\Support\Transport\Transport::childCard($student); $e = $card['enrolment']; @endphp
<div class="sm-panel">
    <div class="sm-panel-head"><div><h2>School Bus</h2></div></div>
    <div class="sm-panel-body">
        @if (! $e)
            <p style="margin: 0 0 10px;">{{ $student->first_name }} does not use the school bus.</p>
            @if ($card['accepting'])<a href="{{ route('portal.transport', $student->id) }}" class="sm-btn sm-btn-sm">Apply for the School Bus</a>@endif
        @elseif ($e->status === 'pending')
            <p style="margin: 0;">Your application is with the school. We will tell you which route and stop {{ $student->first_name }} has.</p>
        @elseif ($e->status === 'paused')
            <p style="margin: 0;">{{ $student->first_name }}'s bus place is paused. Please contact the school{{ $card['office'] ? ' on ' . $card['office'] : '' }} to resume it.</p>
        @else
            <p style="margin: 0 0 8px;"><strong>{{ $e->route->name }}</strong>{{ $e->route->vehicle ? ' · ' . $e->route->vehicle->name : '' }}</p>
            <div class="sm-kv"><span>Morning stop</span><span>{{ $e->pickup?->name ?? 'Not set' }}@php $am = $e->route->routeStops->firstWhere('stop_id', $e->pickup_stop_id)?->am_time; @endphp{{ $am ? ' at ' . $am : '' }}</span></div>
            <div class="sm-kv"><span>Afternoon stop</span><span>{{ $e->drop?->name ?? 'Not set' }}@php $pm = $e->route->routeStops->firstWhere('stop_id', $e->drop_stop_id)?->pm_time; @endphp{{ $pm ? ' at ' . $pm : '' }}</span></div>
            <div class="sm-kv"><span>Driver</span><span>{{ $e->route->driver?->name ?? '-' }}{{ $card['share_phone'] && $e->route->driver?->phone ? ' · ' . $e->route->driver->phone : '' }}</span></div>
            @if ($e->route->conductor)<div class="sm-kv"><span>Conductor</span><span>{{ $e->route->conductor->name }}{{ $card['share_phone'] && $e->route->conductor->phone ? ' · ' . $e->route->conductor->phone : '' }}</span></div>@endif

            @foreach (['am' => 'Morning', 'pm' => 'Afternoon'] as $dir => $label)@php $t = $card['trips']->get($dir); $b = $t?->boardings->first(); @endphp
                @if ($t)<div class="sm-kv"><span>Today, {{ strtolower($label) }}</span><span>
                    @if ($t->status === 'cancelled')<strong>Cancelled</strong>
                    @elseif ($b && $b->status === 'skipped')Not travelling
                    @elseif ($b && $b->status === 'alighted')Dropped off at {{ $b->alighted_at?->format('H:i') }}
                    @elseif ($b && $b->status === 'boarded')On the bus since {{ $b->boarded_at?->format('H:i') }}
                    @elseif ($t->status === 'in_progress')On the way{{ $t->delay_minutes ? ', about ' . $t->delay_minutes . ' min late' : '' }}
                    @elseif ($t->status === 'completed')Finished
                    @else Not started yet @endif</span></div>@endif
            @endforeach

            <details style="margin-top: 12px;"><summary class="sm-btn sm-btn-sm sm-btn-outline" style="cursor: pointer;">{{ $student->first_name }} is not travelling</summary>
                <form method="POST" action="{{ route('portal.transport.skip', $student->id) }}" style="display: grid; gap: 8px; margin-top: 10px;">@csrf
                    <input type="date" name="date" required min="{{ today()->format('Y-m-d') }}" max="{{ today()->addDays(30)->format('Y-m-d') }}" value="{{ today()->format('Y-m-d') }}" class="sm-input">
                    <select name="direction" class="sm-input"><option value="both">Morning and afternoon</option><option value="am">Morning only</option><option value="pm">Afternoon only</option></select><input type="text" name="reason" maxlength="150" placeholder="Reason (optional)" class="sm-input"><button type="submit" class="sm-btn sm-btn-sm">Tell the Driver</button></form></details>
            @foreach ($card['skips'] as $k)<div class="sm-kv"><span>Not travelling {{ $k->skip_date->format('D d M') }} ({{ $k->direction === 'both' ? 'all day' : ($k->direction === 'am' ? 'morning' : 'afternoon') }})</span>
                <form method="POST" action="{{ route('portal.transport.unskip', [$student->id, $k->id]) }}">@csrf @method('DELETE')<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Undo</button></form></div>@endforeach
        @endif
    </div>
</div>
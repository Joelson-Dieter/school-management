@php [$sl, $sb] = $trip->statusMeta(); $am = $trip->direction === 'am'; $running = $trip->status === 'in_progress'; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap" style="max-width: 760px;">
        <div class="sm-header"><div><h1 class="sm-title">{{ $trip->route->name }}</h1><p class="sm-subtitle"><span class="sm-badge {{ $sb }}">{{ $sl }}</span> &nbsp;{{ $am ? 'Morning, to school' : 'Afternoon, going home' }} · {{ $trip->trip_date->format('D d M') }} · {{ $trip->vehicle?->label() ?? 'no bus' }} · {{ $trip->driver?->name ?? 'no driver' }}{{ $trip->conductor ? ' + ' . $trip->conductor->name : '' }}</p></div>
            <div class="sm-header-actions no-print"><a href="{{ $manager ? route('transport.trips', ['date' => $trip->trip_date->format('Y-m-d')]) : route('transport.driver') }}" class="sm-btn sm-btn-outline">Back</a><a href="{{ route('transport.manifest', ['route' => $trip->route_id, 'direction' => $trip->direction, 'date' => $trip->trip_date->format('Y-m-d')]) }}" target="_blank" class="sm-btn sm-btn-outline">Print List</a></div></div>
        @include('fees._alerts')

        @if ($trip->delay_minutes)<div class="sm-alert"><div><strong>{{ $trip->delay_minutes }} minutes late.</strong> {{ $trip->delay_reason }}</div></div>@endif
        @if ($trip->status === 'cancelled')<div class="sm-note" style="margin: 0 0 20px;"><strong>Cancelled:</strong> {{ $trip->cancel_reason }}</div>@endif
        @foreach ($problems as $p)<div class="sm-alert"><div>{{ $p }}</div></div>@endforeach

        <div class="sm-stats" style="grid-template-columns: repeat(4, 1fr);">
            <div class="sm-stat"><div><p class="sm-stat-label">Expected</p><p class="sm-stat-value" id="cnt-expected">{{ $counts['expected'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">On the Bus</p><p class="sm-stat-value" id="cnt-boarded">{{ $counts['boarded'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Off the Bus</p><p class="sm-stat-value" id="cnt-alighted">{{ $counts['alighted'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">{{ $trip->vehicle ? 'Seats: ' . $trip->vehicle->seats : 'Not here' }}</p><p class="sm-stat-value" id="cnt-absent">{{ $counts['absent'] + $counts['skipped'] }}</p></div></div>
        </div>

        @if ($can && $trip->status === 'scheduled')
            @if ($trip->vehicle && ! $check)
                <div class="sm-alert"><div><strong>Do the vehicle check before starting.</strong></div></div>
                @include('transport._check_form', ['vehicle' => $trip->vehicle])
            @elseif ($check?->critical_failed)<div class="sm-alert"><div>The vehicle failed an important check today, so it cannot be used.</div></div>@endif
            <form method="POST" action="{{ route('transport.trips.start', $trip) }}" class="sm-panel">@csrf<div class="sm-panel-body" style="display: flex; gap: 10px; align-items: end; flex-wrap: wrap;"><div style="flex: 1; min-width: 160px;"><label class="sm-label">Odometer now (km)</label><input type="number" name="odometer" min="0" value="{{ $trip->vehicle?->odometer }}" class="sm-input" style="font-size: 18px; height: 52px;"></div>
                <button type="submit" class="sm-btn" style="font-size: 18px; padding: 16px 28px;">Start the Trip</button></div></form>
        @endif

        @if ($can && $running)
            <div class="sm-panel"><div class="sm-panel-body" style="display: grid; gap: 10px;">
                @if ($am)<form method="POST" action="{{ route('transport.trips.alight_all', $trip) }}">@csrf<button type="submit" class="sm-btn" style="width: 100%; padding: 16px; font-size: 17px;" onclick="return confirm('Everyone on the bus is at school?')">Arrived at School: Everyone Off</button></form>@endif
                <details><summary class="sm-btn sm-btn-outline" style="width: 100%; padding: 14px; cursor: pointer; text-align: center;">Running late?</summary>
                    <form method="POST" action="{{ route('transport.trips.delay', $trip) }}" style="display: grid; gap: 8px; margin-top: 10px;">@csrf<input type="number" name="minutes" min="1" max="240" required placeholder="About how many minutes late?" class="sm-input" style="height: 50px;"><input type="text" name="reason" maxlength="150" placeholder="Reason (optional)" class="sm-input"><button type="submit" class="sm-btn">Tell the Parents</button></form></details>
                <form method="POST" action="{{ route('transport.trips.complete', $trip) }}" style="display: grid; gap: 8px; border-top: 1px solid var(--sm-border); padding-top: 12px;">@csrf
                    <input type="number" name="odometer" min="0" placeholder="Odometer at the end (km)" class="sm-input" style="height: 50px;"><label class="sm-check" style="font-size: 15px;"><input type="checkbox" name="confirmed" value="1" style="width: 20px; height: 20px;"> I have checked that no learner is left on the bus</label>
                    <button type="submit" class="sm-btn" style="width: 100%; padding: 16px; font-size: 17px;">Finish the Trip</button></form>
            </div></div>
        @endif

        @forelse ($groups as $stopId => $items)
            @php $rs = $stopsById->get($stopId); @endphp
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>{{ $items->first()->stop?->name ?? 'No stop chosen' }}</h2><p>{{ $rs ? ($am ? $rs->am_time : $rs->pm_time) : '' }}{{ $rs && ($am ? $rs->am_time : $rs->pm_time) ? ' · ' : '' }}{{ $items->count() }} {{ $items->count() === 1 ? 'learner' : 'learners' }}</p></div></div>
                <div>@foreach ($items->sortBy(fn ($b) => $b->student->first_name) as $b)@include('transport._boarding_row', ['b' => $b, 'trip' => $trip, 'can' => $can])@endforeach</div></div>
        @empty<div class="sm-panel"><div class="sm-empty"><h3>No learners expected</h3></div></div>@endforelse

        @if ($trip->status === 'completed')<div class="sm-note">Finished {{ $trip->ended_at?->format('H:i') }}{{ $trip->start_odometer && $trip->end_odometer ? ' · ' . number_format($trip->end_odometer - $trip->start_odometer) . ' km' : '' }}.</div>@endif

        @if ($can)<a href="{{ route('transport.incidents.create', ['trip' => $trip->id]) }}" class="sm-btn sm-btn-outline" style="width: 100%; padding: 14px; font-size: 16px; margin-bottom: 16px;">Report an Incident or Breakdown</a>@endif

        @if ($manager && $trip->isOpen())
            <details class="sm-panel no-print"><summary class="sm-panel-summary">Coordinator: change the bus or crew, refresh the list, or cancel</summary><div class="sm-inline-form" style="border-bottom: none; display: grid; gap: 10px;">
                <form method="POST" action="{{ route('transport.trips.manage', $trip) }}" style="display: grid; gap: 8px;">@csrf
                    <select name="vehicle_id" class="sm-input"><option value="">No bus</option>@foreach ($vehicles as $v)<option value="{{ $v->id }}" @selected($trip->vehicle_id === $v->id)>{{ $v->label() }}, {{ $v->seats }} seats</option>@endforeach</select>
                    <select name="driver_id" class="sm-input"><option value="">No driver</option>@foreach ($staff->where('kind', 'driver') as $s)<option value="{{ $s->id }}" @selected($trip->driver_id === $s->id)>{{ $s->name }}</option>@endforeach</select>
                    <select name="conductor_id" class="sm-input"><option value="">No conductor</option>@foreach ($staff as $s)<option value="{{ $s->id }}" @selected($trip->conductor_id === $s->id)>{{ $s->name }}</option>@endforeach</select><button type="submit" class="sm-btn sm-btn-sm">Save</button></form>
                <form method="POST" action="{{ route('transport.trips.refresh', $trip) }}">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Refresh the Learner List</button></form>
                <form method="POST" action="{{ route('transport.trips.cancel', $trip) }}" onsubmit="return confirm('Cancel this trip? Parents will be told.')" style="display: flex; gap: 6px;">@csrf<input type="text" name="reason" required maxlength="200" placeholder="Why is it cancelled?" class="sm-input"><button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Cancel Trip</button></form></div></details>
        @endif

        @foreach ($incidents as $i)<div class="sm-note" style="margin-bottom: 10px;"><strong>{{ $i->typeLabel() }}</strong> ({{ $i->number }}, {{ $i->status }}): {{ \Illuminate\Support\Str::limit($i->description, 120) }}</div>@endforeach
    </div></div>
    <script>
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-mark]'); if (!btn) return;
            e.preventDefault(); btn.disabled = true;
            fetch(btn.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ action: btn.dataset.mark }) })
                .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                .then(function (res) {
                    if (!res.ok) { alert(res.j.message || 'That could not be saved.'); btn.disabled = false; return; }
                    document.getElementById('b' + res.j.id).outerHTML = res.j.row;
                    var c = res.j.counts; ['expected', 'boarded', 'alighted'].forEach(function (k) { var el = document.getElementById('cnt-' + k); if (el) el.textContent = c[k]; });
                    var a = document.getElementById('cnt-absent'); if (a) a.textContent = c.absent + c.skipped;
                })
                .catch(function () { alert('No connection. Please try again.'); btn.disabled = false; });
        });
    </script>
</x-app-layout>
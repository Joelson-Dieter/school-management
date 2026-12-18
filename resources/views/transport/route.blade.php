<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $r->name }}</h1><p class="sm-subtitle">{{ $r->vehicle?->label() ?? 'No bus chosen' }} · driver {{ $r->driver?->name ?? 'not chosen' }}{{ $r->conductor ? ' · conductor ' . $r->conductor->name : '' }} · KES {{ number_format($r->fee_per_term, 2) }} a term{{ $r->active ? '' : ' · paused' }}</p></div>
            <div class="sm-header-actions no-print"><a href="{{ route('transport.routes') }}" class="sm-btn sm-btn-outline">All Routes</a><a href="{{ route('transport.manifest', ['route' => $r->id, 'direction' => 'am']) }}" target="_blank" class="sm-btn sm-btn-outline">Morning List</a><a href="{{ route('transport.manifest', ['route' => $r->id, 'direction' => 'pm']) }}" target="_blank" class="sm-btn sm-btn-outline">Afternoon List</a>
                @if ($canManage)<a href="{{ route('transport.routes.edit', $r) }}" class="sm-btn sm-btn-outline">Edit</a><a href="{{ route('transport.enrolments.create', ['route' => $r->id]) }}" class="sm-btn">Enrol Learners</a>@endif</div></div>
        @include('transport._nav')
        @include('fees._alerts')

        <form method="POST" action="{{ route('transport.routes.stops.times', $r) }}" class="sm-panel">@csrf
            <div class="sm-panel-head"><div><h2>Stops, in Morning Order</h2><p>The bus visits them top to bottom in the morning. In the afternoon it goes bottom to top.</p></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;"><thead><tr><th style="width: 90px;">Order</th><th>Stop</th><th style="width: 110px;">Morning time</th><th style="width: 110px;">Afternoon time</th><th class="sm-num">Pick-ups</th><th class="sm-num">Drop-offs</th><th></th></tr></thead>
                <tbody>@forelse ($r->routeStops as $rs)
                    <tr><td>{{ $loop->iteration }} @if ($canManage)<button type="submit" formaction="{{ route('transport.routes.stops.move', [$r, $rs, 'dir' => 'up']) }}" class="sm-btn sm-btn-sm sm-btn-outline" style="padding: 2px 8px;" {{ $loop->first ? 'disabled' : '' }}>&uarr;</button><button type="submit" formaction="{{ route('transport.routes.stops.move', [$r, $rs, 'dir' => 'down']) }}" class="sm-btn sm-btn-sm sm-btn-outline" style="padding: 2px 8px;" {{ $loop->last ? 'disabled' : '' }}>&darr;</button>@endif</td>
                        <td><strong>{{ $rs->stop->name }}</strong><div class="sm-meta">{{ $rs->stop->area }}</div></td>
                        <td><input type="time" name="am[{{ $rs->id }}]" value="{{ $rs->am_time }}" class="sm-input" style="height: 36px;" @disabled(! $canManage)></td><td><input type="time" name="pm[{{ $rs->id }}]" value="{{ $rs->pm_time }}" class="sm-input" style="height: 36px;" @disabled(! $canManage)></td>
                        <td class="sm-num">{{ $pickups[$rs->stop_id] ?? 0 }}</td><td class="sm-num">{{ $drops[$rs->stop_id] ?? 0 }}</td>
                        <td>@if ($canManage)<button type="submit" formaction="{{ route('transport.routes.stops.remove', [$r, $rs]) }}" formmethod="POST" class="sm-btn sm-btn-sm sm-btn-outline" onclick="return confirm('Remove this stop?')">Remove</button>@endif</td></tr>
                @empty<tr><td colspan="7"><div class="sm-empty" style="padding: 24px;"><p>No stops yet. Add the first below.</p></div></td></tr>@endforelse</tbody></table></div>
            @if ($canManage && $r->routeStops->isNotEmpty())<div class="sm-form-footer"><button type="submit" class="sm-btn">Save Times</button></div>@endif
        </form>

        @if ($canManage)
            <form method="POST" action="{{ route('transport.routes.stops.add', $r) }}" class="sm-panel">@csrf
                <div class="sm-panel-head"><div><h2>Add a Stop</h2><p>Type a name. It is added to the end of the route. Use the arrows above to move it.</p></div></div>
                <div class="sm-panel-body"><div class="sm-form-grid"><div class="sm-field sm-field-half"><label class="sm-label">Stop name <span>*</span></label><input type="text" name="name" list="known" required maxlength="100" class="sm-input @error('name') sm-input-error @enderror" placeholder="e.g. Karen Shopping Centre"><datalist id="known">@foreach ($known as $k)<option value="{{ $k->name }}">@endforeach</datalist>@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Area</label><input type="text" name="area" maxlength="100" class="sm-input"></div><div class="sm-field"><label class="sm-label">Morning time</label><input type="time" name="am_time" class="sm-input"></div><div class="sm-field"><label class="sm-label">Afternoon time</label><input type="time" name="pm_time" class="sm-input"></div></div></div>
                <div class="sm-form-footer"><button type="submit" class="sm-btn">Add Stop</button></div></form>
        @endif

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Learners on This Route ({{ $enrols->count() }}{{ $r->vehicle ? ' of ' . $r->vehicle->seats . ' seats' : '' }})</h2></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;"><thead><tr><th>Learner</th><th>Class</th><th>Morning stop</th><th>Afternoon stop</th><th>Runs</th><th></th></tr></thead>
                <tbody>@forelse ($enrols as $e)<tr><td>{{ $e->student->full_name }}</td><td>{{ $e->student->section?->schoolClass?->name }} {{ $e->student->section?->name }}</td><td>{{ $e->pickup?->name ?? '-' }}</td><td>{{ $e->drop?->name ?? '-' }}</td><td>{{ $e->modeLabel() }}</td><td><a href="{{ route('transport.enrolments.edit', $e) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>@empty<tr><td colspan="6"><div class="sm-empty" style="padding: 24px;"><p>No learners yet.</p></div></td></tr>@endforelse</tbody></table></div></div>
    </div></div>
</x-app-layout>
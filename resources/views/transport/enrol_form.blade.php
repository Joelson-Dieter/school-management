<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Enrol Learners</h1><p class="sm-subtitle">Choose the route and stop, then tick the learners who will board there.</p></div><a href="{{ route('transport.enrolments') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')

        <form method="GET" action="{{ route('transport.enrolments.create') }}" class="sm-panel"><div class="sm-filters" style="grid-template-columns: 1.4fr 1.4fr auto;">
            <select name="route" class="sm-input"><option value="">Route</option>@foreach ($routes as $r)<option value="{{ $r->id }}" @selected($routeId === $r->id)>{{ $r->name }}</option>@endforeach</select>
            <select name="class" class="sm-input"><option value="">Choose a grade to list its learners</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected($classId === $c->id)>{{ $c->name }}</option>@endforeach</select><button type="submit" class="sm-btn sm-btn-outline">Show Learners</button></div></form>

        @if ($routeId && $classId)
            @php $route = $routes->firstWhere('id', $routeId); @endphp
            <form method="POST" action="{{ route('transport.enrolments.store') }}">@csrf<input type="hidden" name="route_id" value="{{ $routeId }}">
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Where and When</h2><p>{{ $route->name }}</p></div></div><div class="sm-panel-body"><div class="sm-form-grid">
                    <div class="sm-field"><label class="sm-label">Morning stop <span>*</span></label><select name="pickup_stop_id" required class="sm-input @error('pickup_stop_id') sm-input-error @enderror"><option value="">Choose</option>@foreach ($route->routeStops as $rs)<option value="{{ $rs->stop_id }}" @selected((int) old('pickup_stop_id') === $rs->stop_id)>{{ $rs->stop->name }}</option>@endforeach</select>@error('pickup_stop_id') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Afternoon stop</label><select name="drop_stop_id" class="sm-input"><option value="">Same as the morning stop</option>@foreach ($route->routeStops as $rs)<option value="{{ $rs->stop_id }}" @selected((int) old('drop_stop_id') === $rs->stop_id)>{{ $rs->stop->name }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Runs</label><select name="mode" class="sm-input">@foreach (\App\Models\TransportEnrolment::MODES as $k => $l)<option value="{{ $k }}" @selected(old('mode', 'both') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Fee for a term (KES)</label><input type="number" name="fee" min="0" step="0.01" value="{{ old('fee', $route->fee_per_term) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Starts</label><input type="date" name="start_date" value="{{ old('start_date', today()->format('Y-m-d')) }}" class="sm-input"></div>
                    <div class="sm-field sm-field-wide"><label class="sm-label">Days</label><div style="display: flex; gap: 14px; flex-wrap: wrap;">@foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat'] as $n => $l)<label class="sm-check"><input type="checkbox" name="days[]" value="{{ $n }}" @checked(in_array($n, (array) old('days', [1, 2, 3, 4, 5])))> {{ $l }}</label>@endforeach</div></div>
                </div></div></div>

                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Learners</h2><p>Anyone already on a bus is greyed out.</p></div></div><div class="sm-panel-body" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 6px;">
                    @forelse ($students as $s)@php $has = $on->has($s->id); @endphp<label class="sm-check" style="{{ $has ? 'opacity: .45;' : '' }}"><input type="checkbox" name="students[]" value="{{ $s->id }}" @disabled($has) @checked(in_array($s->id, (array) old('students', [])))> {{ $s->full_name }} <small>{{ $s->section?->name }}</small>{{ $has ? ' (on a bus)' : '' }}</label>@empty<p class="sm-meta">No active learners in that grade.</p>@endforelse</div>
                    @error('students') <p class="sm-error" style="padding: 0 24px 12px;">{{ $message }}</p> @enderror
                    <div class="sm-form-footer"><button type="submit" class="sm-btn">Enrol the Ticked Learners</button></div></div>
            </form>
        @else<div class="sm-note">Choose a route and a grade above, then click Show Learners.</div>@endif
    </div></div>
</x-app-layout>
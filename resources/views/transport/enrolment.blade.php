@php [$sl, $sb] = $e->statusMeta(); $pending = $e->status === 'pending'; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $e->student->full_name }}</h1><p class="sm-subtitle"><span class="sm-badge {{ $sb }}">{{ $sl }}</span> &nbsp;{{ $e->student->section?->schoolClass?->name }} {{ $e->student->section?->name }} · {{ $e->student->admission_no }}</p></div><a href="{{ route('transport.enrolments') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('transport._nav')
        @include('fees._alerts')

        @if ($pending)<div class="sm-note" style="margin: 0 0 22px;"><strong>Application from the parent.</strong> "{{ $e->request_note }}" · wants: {{ $e->modeLabel() }}, {{ $e->daysLabel() }}.</div>@endif

        <form method="POST" action="{{ route('transport.enrolments.update', $e) }}" class="sm-panel">@csrf @method('PUT')
            <div class="sm-panel-head"><div><h2>{{ $pending ? 'Decide: Give a Place' : 'Route and Stops' }}</h2></div></div>
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-half"><label class="sm-label">Route <span>*</span></label><select name="route_id" id="route" required class="sm-input">@foreach ($routes as $r)<option value="{{ $r->id }}" @selected((int) old('route_id', $e->route_id) === $r->id)>{{ $r->name }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Morning stop</label><select name="pickup_stop_id" id="pickup" class="sm-input"></select></div>
                <div class="sm-field"><label class="sm-label">Afternoon stop</label><select name="drop_stop_id" id="drop" class="sm-input"></select></div>
                <div class="sm-field"><label class="sm-label">Runs</label><select name="mode" class="sm-input">@foreach (\App\Models\TransportEnrolment::MODES as $k => $l)<option value="{{ $k }}" @selected(old('mode', $e->mode) === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Fee a term (KES)</label><input type="number" name="fee" min="0" step="0.01" value="{{ old('fee', $e->fee ?: '') }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Starts</label><input type="date" name="start_date" value="{{ old('start_date', $e->start_date?->format('Y-m-d') ?? today()->format('Y-m-d')) }}" class="sm-input"></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Days</label><div style="display: flex; gap: 14px; flex-wrap: wrap;">@foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat'] as $n => $l)<label class="sm-check"><input type="checkbox" name="days[]" value="{{ $n }}" @checked(str_contains($e->days, (string) $n))> {{ $l }}</label>@endforeach</div></div>
                @if ($pending)<div class="sm-field sm-field-wide"><label class="sm-label">Message to the family (optional)</label><input type="text" name="note" maxlength="200" class="sm-input"></div>@else<div class="sm-field sm-field-wide"><label class="sm-label">Fee note</label><input type="text" name="fee_note" maxlength="150" value="{{ old('fee_note', $e->fee_note) }}" placeholder="e.g. sibling discount" class="sm-input"></div>@endif
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">{{ $pending ? 'Approve and Tell the Family' : 'Save' }}</button></div>
        </form>

        @if ($pending)<form method="POST" action="{{ route('transport.enrolments.decline', $e) }}" class="sm-panel">@csrf<div class="sm-panel-body" style="display: flex; gap: 8px;"><input type="text" name="note" required maxlength="200" placeholder="Why a place cannot be given (the family sees this)" class="sm-input"><button type="submit" class="sm-btn sm-btn-outline">Decline</button></div></form>@endif

        @unless ($pending)
            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Who May Collect</h2><p>Shown to the driver at drop-off</p></div></div><div class="sm-panel-body">
                    @forelse ($pickers as $p)<div class="sm-kv"><span>{{ $p->name }}<br><small>{{ $p->relationship }} {{ $p->phone }}</small></span><form method="POST" action="{{ route('transport.pickers.destroy', $p) }}">@csrf @method('DELETE')<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Remove</button></form></div>@empty<p class="sm-meta">Nobody is listed, so the guardians on file are used.</p>@endforelse
                    <form method="POST" action="{{ route('transport.pickers.store', $e->student) }}" style="display: grid; gap: 6px; margin-top: 10px;">@csrf<input type="text" name="name" required maxlength="120" placeholder="Name" class="sm-input"><div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px;"><input type="text" name="relationship" maxlength="60" placeholder="Relationship" class="sm-input"><input type="text" name="phone" maxlength="30" placeholder="Phone" class="sm-input"></div><button type="submit" class="sm-btn sm-btn-sm">Add Person</button></form></div></div>
                <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Status and Billing</h2></div></div><div class="sm-panel-body">
                    <div style="display: flex; gap: 8px; margin-bottom: 14px;">@foreach (['paused' => 'Pause', 'active' => 'Resume', 'ended' => 'End'] as $k => $l)@if ($e->status !== $k && ! ($k === 'active' && $e->status === 'active'))<form method="POST" action="{{ route('transport.enrolments.status', $e) }}" onsubmit="return confirm('{{ $l }} the bus place?')">@csrf<input type="hidden" name="status" value="{{ $k }}"><button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">{{ $l }}</button></form>@endif @endforeach</div>
                    @forelse ($billings as $b)<div class="sm-kv"><span>Term {{ $b->term }}, {{ $b->year }}</span><span>KES {{ number_format($b->amount, 2) }} <form method="POST" action="{{ route('transport.billing.undo', $b) }}" style="display: inline;" onsubmit="return confirm('Take this charge off the invoice?')">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Undo</button></form></span></div>@empty<p class="sm-meta" style="margin: 0;">Not billed yet.</p>@endforelse
                    @foreach ($skips as $k)<div class="sm-kv"><span>Not travelling {{ $k->skip_date->format('D d M') }}</span><span>{{ strtoupper($k->direction) }}</span></div>@endforeach</div></div>
            </div>
        @endunless
    </div></div>
    <script>
        (function () {
            var routes = @json($routes->mapWithKeys(fn ($r) => [$r->id => $r->routeStops->map(fn ($rs) => ['id' => $rs->stop_id, 'name' => $rs->stop->name])->all()])), route = document.getElementById('route'), p = document.getElementById('pickup'), d = document.getElementById('drop'),
                cur = { p: {{ (int) old('pickup_stop_id', $e->pickup_stop_id) }}, d: {{ (int) old('drop_stop_id', $e->drop_stop_id) }} };
            function fill() { [[p, cur.p], [d, cur.d]].forEach(function (x) { x[0].innerHTML = '<option value="">' + (x[0] === d ? 'Same as the morning stop' : 'Choose') + '</option>'; (routes[route.value] || []).forEach(function (s) { var o = document.createElement('option'); o.value = s.id; o.textContent = s.name; if (s.id === x[1]) o.selected = true; x[0].appendChild(o); }); }); }
            route.addEventListener('change', function () { cur = { p: 0, d: 0 }; fill(); }); fill();
        })();
    </script>
</x-app-layout>
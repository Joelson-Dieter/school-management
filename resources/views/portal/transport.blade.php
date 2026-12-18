<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">
        <div class="sm-header"><div><h1 class="sm-title">Apply for the School Bus</h1><p class="sm-subtitle">For {{ $student->full_name }}</p></div><a href="{{ route('dashboard') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')
        <form method="POST" action="{{ route('portal.transport.apply', $student->id) }}" class="sm-panel">@csrf
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-wide"><label class="sm-label">Where should {{ $student->first_name }} be picked up and dropped off? <span>*</span></label><textarea name="note" rows="3" required maxlength="300" placeholder="Area, estate, and a landmark. For example: Karen, near the Hardy shopping centre." class="sm-input @error('note') sm-input-error @enderror">{{ old('note') }}</textarea>@error('note') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">When</label><select name="mode" class="sm-input">@foreach (\App\Models\TransportEnrolment::MODES as $k => $l)<option value="{{ $k }}" @selected(old('mode', 'both') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">From</label><input type="date" name="start_date" min="{{ today()->format('Y-m-d') }}" value="{{ old('start_date') }}" class="sm-input"></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Days</label><div style="display: flex; gap: 14px; flex-wrap: wrap;">@foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri'] as $n => $l)<label class="sm-check"><input type="checkbox" name="days[]" value="{{ $n }}" @checked(in_array($n, (array) old('days', [1, 2, 3, 4, 5])))> {{ $l }}</label>@endforeach</div></div>
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Send Application</button></div>
        </form>
        <p class="sm-hint">The school will confirm the route, the stop and the fee. Bus places depend on seats being available.</p>
    </div></div>
</x-app-layout>
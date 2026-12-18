<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">
        <div class="sm-header"><div><h1 class="sm-title">Report an Incident</h1><p class="sm-subtitle">{{ $trip ? $trip->route->name . ', ' . ($trip->direction === 'am' ? 'morning' : 'afternoon') : 'Tell the transport coordinator what happened.' }}</p></div><a href="{{ url()->previous() }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')
        <div class="sm-alert"><div><strong>If anyone is hurt or in danger,</strong> call for help first (999 or 112), then report it here.</div></div>
        <form method="POST" action="{{ route('transport.incidents.store') }}" class="sm-panel">@csrf @if ($trip)<input type="hidden" name="trip_id" value="{{ $trip->id }}">@endif
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field"><label class="sm-label">What kind <span>*</span></label><select name="type" required class="sm-input">@foreach (config('transport.incident_types') as $k => $l)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">How serious</label><select name="severity" class="sm-input">@foreach (config('transport.severity') as $k => $l)<option value="{{ $k }}" @selected(old('severity', 'low') === $k)>{{ $l }}</option>@endforeach</select></div>
                @unless ($trip)<div class="sm-field sm-field-wide"><label class="sm-label">Which vehicle</label><select name="vehicle_id" class="sm-input"><option value="">Not about a vehicle</option>@foreach ($vehicles as $v)<option value="{{ $v->id }}">{{ $v->label() }}</option>@endforeach</select></div>@endunless
                <div class="sm-field sm-field-wide"><label class="sm-label">What happened <span>*</span></label><textarea name="description" rows="4" required maxlength="3000" class="sm-input @error('description') sm-input-error @enderror">{{ old('description') }}</textarea>@error('description') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field sm-field-wide"><label class="sm-label">What was done</label><textarea name="action_taken" rows="2" maxlength="2000" class="sm-input">{{ old('action_taken') }}</textarea></div>
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn" style="padding: 12px 22px;">Send the Report</button></div>
        </form>
    </div></div>
</x-app-layout>
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">
        <div class="sm-header"><div><h1 class="sm-title">{{ $editing ? 'Edit ' . $v->name : 'Add a Vehicle' }}</h1></div><a href="{{ $editing ? route('transport.vehicles.show', $v) : route('transport.vehicles') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')
        <form method="POST" action="{{ $editing ? route('transport.vehicles.update', $v) : route('transport.vehicles.store') }}" class="sm-panel">@csrf @if ($editing) @method('PUT') @endif
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field"><label class="sm-label">Registration number <span>*</span></label><input type="text" name="reg_no" required maxlength="20" value="{{ old('reg_no', $v->reg_no) }}" placeholder="KDA 123A" class="sm-input @error('reg_no') sm-input-error @enderror" style="text-transform: uppercase;">@error('reg_no') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">A name for it <span>*</span></label><input type="text" name="name" required maxlength="60" value="{{ old('name', $v->name) }}" placeholder="Bus 1" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Seats for learners <span>*</span></label><input type="number" name="seats" min="4" max="100" required value="{{ old('seats', $v->seats) }}" class="sm-input"><p class="sm-hint">Never put more learners on than there are seats with a seat belt.</p></div>
                <div class="sm-field"><label class="sm-label">Make</label><input type="text" name="make" maxlength="60" value="{{ old('make', $v->make) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Model</label><input type="text" name="model" maxlength="60" value="{{ old('model', $v->model) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Year</label><input type="number" name="year" min="1980" max="2100" value="{{ old('year', $v->year) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Fuel</label><select name="fuel" class="sm-input">@foreach (config('transport.fuels') as $k => $l)<option value="{{ $k }}" @selected(old('fuel', $v->fuel) === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Odometer now (km)</label><input type="number" name="odometer" min="0" value="{{ old('odometer', $v->odometer) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Status</label><select name="status" class="sm-input"><option value="active" @selected(old('status', $v->status) === 'active')>In service</option><option value="repair" @selected(old('status', $v->status) === 'repair')>In the garage</option><option value="retired" @selected(old('status', $v->status) === 'retired')>No longer used</option></select></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Link to the asset register</label><select name="asset_id" class="sm-input"><option value="">Not linked</option>@foreach ($assets as $a)<option value="{{ $a->id }}" @selected((int) old('asset_id', $v->asset_id) === $a->id)>{{ $a->tag }}: {{ $a->name }}</option>@endforeach</select><p class="sm-hint">Linking lets breakdowns open repair jobs, and repair costs appear in the transport report. Register the vehicle under Assets with the category Vehicles first.</p></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><input type="text" name="notes" maxlength="300" value="{{ old('notes', $v->notes) }}" class="sm-input"></div>
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">{{ $editing ? 'Save' : 'Add Vehicle' }}</button></div>
        </form>
    </div></div>
</x-app-layout>
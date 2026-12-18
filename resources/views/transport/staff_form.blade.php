<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $editing ? $s->name : 'Add a Driver or Conductor' }}</h1></div><a href="{{ route('transport.staff') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('transport._nav')
        @include('fees._alerts')
        <form method="POST" action="{{ $editing ? route('transport.staff.update', $s) : route('transport.staff.store') }}" class="sm-panel">@csrf @if ($editing) @method('PUT') @endif
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-half"><label class="sm-label">Full name <span>*</span></label><input type="text" name="name" required maxlength="120" value="{{ old('name', $s->name) }}" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">Role</label><select name="kind" class="sm-input"><option value="driver" @selected(old('kind', $s->kind) === 'driver')>Driver</option><option value="conductor" @selected(old('kind', $s->kind) === 'conductor')>Conductor or matron</option></select></div>
                <div class="sm-field"><label class="sm-label">Phone</label><input type="text" name="phone" maxlength="30" value="{{ old('phone', $s->phone) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Licence number</label><input type="text" name="licence_no" maxlength="40" value="{{ old('licence_no', $s->licence_no) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Licence class</label><input type="text" name="licence_class" maxlength="20" value="{{ old('licence_class', $s->licence_class) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Emergency contact</label><input type="text" name="emergency_name" maxlength="120" value="{{ old('emergency_name', $s->emergency_name) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Their phone</label><input type="text" name="emergency_phone" maxlength="30" value="{{ old('emergency_phone', $s->emergency_phone) }}" class="sm-input"></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Phone login</label><select name="user_id" class="sm-input @error('user_id') sm-input-error @enderror"><option value="">No login</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected((int) old('user_id', $s->user_id) === $u->id)>{{ $u->name }} ({{ $u->email }})</option>@endforeach</select>@error('user_id') <p class="sm-error">{{ $message }}</p> @else <p class="sm-hint">To let them use the phone screen, create their account with the <strong>driver</strong> role, then choose it here.</p> @enderror</div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><input type="text" name="notes" maxlength="300" value="{{ old('notes', $s->notes) }}" class="sm-input"></div>
            </div></div>
            <div class="sm-form-footer">@if ($editing)<form method="POST" action="{{ route('transport.staff.toggle', $s) }}" style="margin-right: auto;"></form>@endif<button type="submit" class="sm-btn">{{ $editing ? 'Save' : 'Add' }}</button></div>
        </form>
        @if ($editing)
            @include('transport._docs', ['rows' => $rows, 'owner' => 'staff', 'ownerId' => $s->id, 'types' => config('transport.staff_docs'), 'canManage' => true])
            <form method="POST" action="{{ route('transport.staff.toggle', $s) }}">@csrf<button type="submit" class="sm-btn sm-btn-outline">{{ $s->active ? 'No longer works on the buses' : 'Works on the buses again' }}</button></form>
        @endif
    </div></div>
</x-app-layout>
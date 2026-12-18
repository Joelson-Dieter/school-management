<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">
        <div class="sm-header"><div><h1 class="sm-title">{{ $editing ? 'Edit ' . $r->name : 'New Route' }}</h1></div><a href="{{ $editing ? route('transport.routes.show', $r) : route('transport.routes') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')
        <form method="POST" action="{{ $editing ? route('transport.routes.update', $r) : route('transport.routes.store') }}" class="sm-panel">@csrf @if ($editing) @method('PUT') @endif
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-wide"><label class="sm-label">Route name <span>*</span></label><input type="text" name="name" required maxlength="100" value="{{ old('name', $r->name) }}" placeholder="e.g. Karen, Ngong Road" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">Usual bus</label><select name="vehicle_id" class="sm-input"><option value="">Not chosen</option>@foreach ($vehicles as $v)<option value="{{ $v->id }}" @selected((int) old('vehicle_id', $r->vehicle_id) === $v->id)>{{ $v->label() }}, {{ $v->seats }} seats</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Usual driver</label><select name="driver_id" class="sm-input"><option value="">Not chosen</option>@foreach ($drivers as $d)<option value="{{ $d->id }}" @selected((int) old('driver_id', $r->driver_id) === $d->id)>{{ $d->name }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Usual conductor</label><select name="conductor_id" class="sm-input"><option value="">None</option>@foreach ($conductors as $c)<option value="{{ $c->id }}" @selected((int) old('conductor_id', $r->conductor_id) === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Fee for one term (KES) <span>*</span></label><input type="number" name="fee_per_term" min="0" step="0.01" required value="{{ old('fee_per_term', $r->fee_per_term ?? 0) }}" class="sm-input"><p class="sm-hint">The starting fee for each learner. You can change it for one learner.</p></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><input type="text" name="notes" maxlength="300" value="{{ old('notes', $r->notes) }}" class="sm-input"></div>
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">{{ $editing ? 'Save' : 'Create the Route' }}</button></div>
        </form>
    </div></div>
</x-app-layout>
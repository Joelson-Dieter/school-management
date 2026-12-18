<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">
        <div class="sm-header"><div><h1 class="sm-title">{{ $editing ? 'Edit ' . $donor->name : 'Add a Donor' }}</h1></div><a href="{{ $editing ? route('donors.show', $donor) : route('donors.index') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')

        <form method="POST" action="{{ $editing ? route('donors.update', $donor) : route('donors.store') }}" class="sm-panel">@csrf @if ($editing) @method('PUT') @endif
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-half"><label class="sm-label">Name <span>*</span></label><input type="text" name="name" required maxlength="150" value="{{ old('name', $donor->name) }}" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">Type</label><select name="type" class="sm-input">@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(old('type', $donor->type) === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Contact person</label><input type="text" name="contact_person" maxlength="100" value="{{ old('contact_person', $donor->contact_person) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Phone</label><input type="text" name="phone" maxlength="30" value="{{ old('phone', $donor->phone) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Email</label><input type="email" name="email" maxlength="150" value="{{ old('email', $donor->email) }}" class="sm-input @error('email') sm-input-error @enderror">@error('email') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">Town</label><input type="text" name="town" maxlength="80" value="{{ old('town', $donor->town) }}" class="sm-input"></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Address</label><input type="text" name="address" maxlength="200" value="{{ old('address', $donor->address) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Prefers to be contacted by</label><select name="preferred_contact" class="sm-input">@foreach (['email' => 'Email', 'sms' => 'SMS', 'phone' => 'Phone call', 'none' => 'Please do not contact'] as $k => $l)<option value="{{ $k }}" @selected(old('preferred_contact', $donor->preferred_contact) === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Recognition</label><select name="recognition" class="sm-input"><option value="named" @selected(old('recognition', $donor->recognition) === 'named')>Name may be shown</option><option value="anonymous" @selected(old('recognition', $donor->recognition) === 'anonymous')>Anonymous in board reports</option></select></div>
                <div class="sm-field"><label class="sm-label">Relationship manager</label><select name="manager_id" class="sm-input"><option value="">None</option>@foreach ($managers as $m)<option value="{{ $m->id }}" @selected((int) old('manager_id', $donor->manager_id) === $m->id)>{{ $m->name }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Donor since</label><input type="date" name="donor_since" value="{{ old('donor_since', $donor->donor_since?->format('Y-m-d')) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Tags</label><input type="text" name="tags" maxlength="200" value="{{ old('tags', $donor->tags) }}" placeholder="alumni, parent, church" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">How they came to give</label><input type="text" name="source" maxlength="80" value="{{ old('source', $donor->source) }}" class="sm-input"></div>
                <div class="sm-field sm-field-wide"><label class="sm-check"><input type="checkbox" name="updates_consent" value="1" @checked(old('updates_consent', $donor->updates_consent))> They have agreed to receive news and appeals from the school</label></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><textarea name="notes" rows="3" maxlength="3000" class="sm-input">{{ old('notes', $donor->notes) }}</textarea></div>
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">{{ $editing ? 'Save' : 'Add Donor' }}</button></div>
        </form>
    </div></div>
</x-app-layout>
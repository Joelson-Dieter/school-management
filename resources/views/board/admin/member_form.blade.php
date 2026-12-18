<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">
        <div class="sm-header"><div><h1 class="sm-title">{{ $editing ? 'Edit ' . $member->user->name : 'Add a Board Member' }}</h1></div><a href="{{ route('board.members') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')
        <form method="POST" action="{{ $editing ? route('board.members.update', $member) : route('board.members.store') }}" class="sm-panel">@csrf @if ($editing) @method('PUT') @endif
            <div class="sm-panel-body"><div class="sm-form-grid">
                @unless ($editing)
                    <div class="sm-field sm-field-half"><label class="sm-label">Full name <span>*</span></label><input type="text" name="name" required maxlength="120" value="{{ old('name') }}" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Email <span>*</span></label><input type="email" name="email" required maxlength="150" value="{{ old('email') }}" class="sm-input @error('email') sm-input-error @enderror">@error('email') <p class="sm-error">{{ $message }}</p> @else <p class="sm-hint">A new person is emailed a link to set their own password. Someone who already has an account just gains board access.</p> @enderror</div>
                @endunless
                <div class="sm-field"><label class="sm-label">Position</label><select name="position" class="sm-input">@foreach (config('board.positions') as $p)<option value="{{ $p }}" @selected(old('position', $member->position) === $p)>{{ $p }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Represents</label><select name="represents" class="sm-input"><option value="">Not stated</option>@foreach (config('board.represents') as $r)<option value="{{ $r }}" @selected(old('represents', $member->represents) === $r)>{{ $r }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Term starts <span>*</span></label><input type="date" name="term_start" required value="{{ old('term_start', $member->term_start?->format('Y-m-d')) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Term ends</label><input type="date" name="term_end" value="{{ old('term_end', $member->term_end?->format('Y-m-d')) }}" class="sm-input @error('term_end') sm-input-error @enderror">@error('term_end') <p class="sm-error">{{ $message }}</p> @else <p class="sm-hint">Access stops after this date. Leave empty for no end date.</p> @enderror</div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><input type="text" name="notes" maxlength="300" value="{{ old('notes', $member->notes) }}" class="sm-input"></div>
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">{{ $editing ? 'Save' : 'Add and Send Invitation' }}</button></div>
        </form>
    </div></div>
</x-app-layout>
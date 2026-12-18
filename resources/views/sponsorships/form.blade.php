<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Propose a Learner for Sponsorship</h1><p class="sm-subtitle">The headteacher approves it once the family's agreement is recorded.</p></div><a href="{{ route('sponsor.index') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')

        @if ($candidates->isNotEmpty())
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Vulnerable Learners Without a Sponsor</h2><p>From the welfare team's records. Only the welfare team sees this list.</p></div></div>
                <div class="sm-panel-body" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 6px;">
                    @foreach ($candidates as $c)<a href="{{ route('sponsor.create', ['student' => $c->id, 'programme' => $programmeId]) }}" class="sm-name" style="text-decoration: none;">{{ $c->full_name }} <span class="sm-meta">({{ $c->section?->schoolClass?->name }} {{ $c->section?->name }})</span></a>@endforeach</div></div>
        @endif

        <form method="POST" action="{{ route('sponsor.store') }}">@csrf
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>1. Who and Which Programme</h2></div></div><div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-half"><label class="sm-label">Learner <span>*</span></label>@include('sponsorships._picker', ['student' => $student])</div>
                <div class="sm-field sm-field-half"><label class="sm-label">Programme <span>*</span></label><select name="programme_id" required class="sm-input @error('programme_id') sm-input-error @enderror"><option value="">Choose</option>@foreach ($programmes as $p)<option value="{{ $p->id }}" @selected((int) old('programme_id', $programmeId) === $p->id)>{{ $p->name }} ({{ $p->sponsor->name }})</option>@endforeach</select>@error('programme_id') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Why this learner (confidential)</label><textarea name="selection_note" rows="3" maxlength="3000" class="sm-input">{{ old('selection_note') }}</textarea><p class="sm-hint">Stored encrypted. Only the welfare team, headteacher and administrators can read it. Do not write it for the sponsor to see.</p></div>
            </div></div></div>

            <div class="sm-panel"><div class="sm-panel-head"><div><h2>2. What the Sponsor Pays</h2></div></div><div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field"><label class="sm-label">Amount each term (KES)</label><input type="number" name="amount_per_term" min="0" step="0.01" value="{{ old('amount_per_term') }}" class="sm-input @error('amount_per_term') sm-input-error @enderror"><p class="sm-hint">Empty uses the programme's usual amount.</p>@error('amount_per_term') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">Or a share of the term's fees (%)</label><input type="number" name="fee_percent" min="0" max="100" step="0.01" value="{{ old('fee_percent') }}" class="sm-input"><p class="sm-hint">When set, it replaces the fixed amount.</p></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">What it covers (empty uses the programme's)</label><div style="display: flex; gap: 18px; flex-wrap: wrap;">@foreach (\App\Models\SponsorshipProgramme::COVERS as $k => $l)<label class="sm-check"><input type="checkbox" name="covers[]" value="{{ $k }}" @checked(in_array($k, (array) old('covers', [])))> {{ $l }}</label>@endforeach</div></div>
                <div class="sm-field"><label class="sm-label">From <span>*</span></label><div style="display: flex; gap: 8px;"><select name="from_term" class="sm-input">@foreach ([1, 2, 3] as $t)<option value="{{ $t }}" @selected((int) old('from_term', $term) === $t)>Term {{ $t }}</option>@endforeach</select><input type="number" name="from_year" min="2020" max="2100" value="{{ old('from_year', $year) }}" class="sm-input"></div></div>
                <div class="sm-field"><label class="sm-label">Until (optional)</label><div style="display: flex; gap: 8px;"><select name="to_term" class="sm-input"><option value="">No end date</option>@foreach ([1, 2, 3] as $t)<option value="{{ $t }}" @selected((int) old('to_term') === $t)>Term {{ $t }}</option>@endforeach</select><input type="number" name="to_year" min="2020" max="2100" value="{{ old('to_year') }}" placeholder="Year" class="sm-input"></div>@error('to_year') <p class="sm-error">{{ $message }}</p> @enderror</div>
            </div></div></div>

            <div class="sm-panel"><div class="sm-panel-head"><div><h2>3. The Family's Agreement</h2><p>Required before approval. A child's name, class or progress is shared with a sponsor only as far as the family agrees.</p></div></div><div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-wide"><label class="sm-check"><input type="checkbox" name="consent_given" value="1" id="consent" @checked(old('consent_given'))> The parent or guardian has agreed to the sponsorship, and to the choices below</label></div>
                <div class="sm-field consent-only"><label class="sm-label">Date they agreed</label><input type="date" name="consent_on" max="{{ today()->format('Y-m-d') }}" value="{{ old('consent_on') }}" class="sm-input @error('consent_on') sm-input-error @enderror">@error('consent_on') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field consent-only"><label class="sm-label">Who agreed</label><input type="text" name="consent_by" maxlength="120" value="{{ old('consent_by') }}" placeholder="Parent or guardian's name" class="sm-input @error('consent_by') sm-input-error @enderror">@error('consent_by') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">How the sponsor sees the learner</label><select name="identity" class="sm-input"><option value="code" @selected(old('identity', 'code') === 'code')>A code only (S-0014)</option><option value="initials" @selected(old('identity') === 'initials')>Initials</option><option value="first_name" @selected(old('identity') === 'first_name')>First name</option></select></div>
                <div class="sm-field"><label class="sm-check" style="margin-top: 26px;"><input type="checkbox" name="share_progress" value="1" @checked(old('share_progress'))> Share attendance and progress with the sponsor</label>@error('share_progress') <p class="sm-error">{{ $message }}</p> @enderror</div>
            </div></div></div>

            <div class="sm-panel"><div class="sm-form-footer"><a href="{{ route('sponsor.index') }}" class="sm-btn sm-btn-outline">Cancel</a><button type="submit" class="sm-btn">Propose Sponsorship</button></div></div>
        </form>
    </div></div>
</x-app-layout>
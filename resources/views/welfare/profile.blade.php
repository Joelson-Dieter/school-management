<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Welfare Profile: {{ $student->full_name }}</h1><p class="sm-subtitle">{{ $student->admission_no }} · {{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}</p></div><a href="{{ url()->previous() }}" class="sm-btn sm-btn-outline">Back</a></div>

        @include('fees._alerts')

        @if ($profile->hasMedicalAlert())<div class="sm-alert"><div><strong>Medical alert.</strong> {{ collect([$profile->allergies, $profile->conditions, $profile->medication])->filter()->implode(' · ') }}</div></div>@endif

        @if (! $canEdit)
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>What You Need to Know</h2><p>Shared with this learner's teachers for their safety and learning</p></div></div><div class="sm-panel-body">
                @if ($profile->exists && $profile->hasTeacherInfo())
                    @foreach (['allergies' => 'Allergies', 'conditions' => 'Medical conditions', 'medication' => 'Medication', 'accommodations' => 'In the classroom', 'collection_restrictions' => 'Who may collect them'] as $f => $l)@if ($profile->{$f})<div class="sm-kv"><span>{{ $l }}</span><span style="white-space: pre-line; text-align: left; max-width: 60%;">{{ $profile->{$f} }}</span></div>@endif @endforeach
                    @if ($profile->special_needs)<div class="sm-kv"><span>Learning needs</span><span>{{ $profile->special_needs }}</span></div>@endif
                    @if ($profile->emergency_phone)<div class="sm-kv"><span>Emergency contact</span><span>{{ $profile->emergency_name }} · {{ $profile->emergency_phone }}</span></div>@endif
                @else<p class="sm-meta" style="margin: 0;">Nothing is recorded that you need to know.</p>@endif
            </div></div>
        @else
            <form method="POST" action="{{ route('welfare.profile.save', $student) }}">@csrf @method('PUT')
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Health and Safety</h2><p>Medical details, accommodations and collection restrictions are shown to this learner's teachers. Everything is stored encrypted.</p></div></div><div class="sm-panel-body"><div class="sm-form-grid">
                    <div class="sm-field sm-field-half"><label class="sm-label">Allergies</label><textarea name="allergies" rows="2" maxlength="1500" class="sm-input">{{ old('allergies', $profile->allergies) }}</textarea></div>
                    <div class="sm-field sm-field-half"><label class="sm-label">Medical conditions</label><textarea name="conditions" rows="2" maxlength="1500" class="sm-input">{{ old('conditions', $profile->conditions) }}</textarea></div>
                    <div class="sm-field sm-field-half"><label class="sm-label">Medication</label><textarea name="medication" rows="2" maxlength="1500" class="sm-input">{{ old('medication', $profile->medication) }}</textarea></div>
                    <div class="sm-field sm-field-half"><label class="sm-label">Doctor or clinic</label><input type="text" name="doctor" maxlength="300" value="{{ old('doctor', $profile->doctor) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Emergency contact</label><input type="text" name="emergency_name" maxlength="120" value="{{ old('emergency_name', $profile->emergency_name) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Emergency phone</label><input type="text" name="emergency_phone" maxlength="40" value="{{ old('emergency_phone', $profile->emergency_phone) }}" class="sm-input"></div>
                    <div class="sm-field sm-field-wide"><label class="sm-label">In the classroom (shown to teachers)</label><textarea name="accommodations" rows="2" maxlength="2000" class="sm-input" placeholder="e.g. Wears glasses, sits at the front. Needs extra time in tests.">{{ old('accommodations', $profile->accommodations) }}</textarea></div>
                    <div class="sm-field sm-field-wide"><label class="sm-label">Who may and may not collect the learner (shown to teachers)</label><textarea name="collection_restrictions" rows="2" maxlength="1500" class="sm-input">{{ old('collection_restrictions', $profile->collection_restrictions) }}</textarea></div>
                    <div class="sm-field sm-field-half"><label class="sm-label">Learning needs</label><input type="text" name="special_needs" maxlength="150" value="{{ old('special_needs', $profile->special_needs) }}" placeholder="e.g. Dyslexia, hearing impairment" class="sm-input"></div>
                </div></div></div>

                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Circumstances</h2><p>Welfare team only. Teachers never see this section.</p></div></div><div class="sm-panel-body"><div class="sm-form-grid">
                    <div class="sm-field"><label class="sm-label">Lives with</label><select name="lives_with" class="sm-input"><option value="">Not recorded</option>@foreach (['both_parents' => 'Both parents', 'mother' => 'Mother', 'father' => 'Father', 'relative' => 'A relative', 'guardian' => 'A guardian', 'institution' => 'An institution', 'other' => 'Other'] as $k => $l)<option value="{{ $k }}" @selected(old('lives_with', $profile->lives_with) === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Orphan status</label><select name="orphan_status" class="sm-input">@foreach (['none' => 'Not an orphan', 'single' => 'One parent has died', 'double' => 'Both parents have died'] as $k => $l)<option value="{{ $k }}" @selected(old('orphan_status', $profile->orphan_status ?? 'none') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-check" style="margin-top: 26px;"><input type="checkbox" name="vulnerable" value="1" @checked(old('vulnerable', $profile->vulnerable))> A vulnerable child (may need extra support or a bursary)</label></div>
                    <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><textarea name="restricted_notes" rows="3" maxlength="3000" class="sm-input">{{ old('restricted_notes', $profile->restricted_notes) }}</textarea></div>
                </div></div><div class="sm-form-footer"><button type="submit" class="sm-btn">Save Profile</button></div></div>
            </form>

            <div class="sm-panel"><div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>Cases</h2></div><a href="{{ route('cases.create', ['student' => $student->id]) }}" class="sm-btn sm-btn-sm sm-btn-light">Open a Case</a></div></div>
                <div class="sm-panel-body">@forelse ($cases as $c)<div class="sm-kv"><span><a href="{{ route('cases.show', $c) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $c->number }}</a><br><small>{{ $c->categoryLabel() }} · opened {{ $c->opened_on->format('d M Y') }}</small></span><span>{{ $c->statusMeta()[0] }}</span></div>@empty<p class="sm-meta" style="margin: 0;">No cases you can see.</p>@endforelse</div></div>
        @endif
    </div></div>
</x-app-layout>
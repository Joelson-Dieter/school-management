@php
    $cat = old('category', $category);
    $levels = config('welfare.levels');
@endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Open a Case</h1><p class="sm-subtitle">{{ $concern ? 'From concern ' . $concern->number . '. Its details will be the first note in the case.' : 'For a learner who needs support, a plan and follow-up.' }}</p></div><a href="{{ route('cases.index') }}" class="sm-btn sm-btn-outline">Back</a></div>

        @include('fees._alerts')

        <form method="POST" action="{{ route('cases.store') }}">
            @csrf
            @if ($concern)<input type="hidden" name="concern_id" value="{{ $concern->id }}">@endif

            <div class="sm-panel"><div class="sm-panel-head"><div><h2>1. The Learner and the Situation</h2></div></div><div class="sm-panel-body">
                <div class="sm-field" style="margin-bottom: 14px;"><label class="sm-label">Learner <span>*</span></label>
                    @if ($concern)<input type="hidden" name="student_id" value="{{ $student->id }}"><p style="margin: 0;"><strong>{{ $student->full_name }}</strong> · {{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}</p>
                    @else @include('welfare._learner_picker', ['student' => $student]) @endif</div>

                <div class="sm-form-grid">
                    <div class="sm-field sm-field-half"><label class="sm-label">Category <span>*</span></label>
                        <select name="category" id="category" required class="sm-input @error('category') sm-input-error @enderror"><option value="">Choose</option>@foreach (config('welfare.categories') as $k => $l)<option value="{{ $k }}" @selected($cat === $k)>{{ $l }}</option>@endforeach</select>@error('category') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Who can see it <span>*</span></label>
                        <select name="level" id="level" class="sm-input">@foreach (\App\Models\WelfareCase::LEVELS as $k => [$l])<option value="{{ $k }}" @selected(old('level', $levels[$cat] ?? 'standard') === $k)>{{ $l }}</option>@endforeach</select>
                        <p class="sm-hint" id="levelHint"></p></div>
                    <div class="sm-field"><label class="sm-label">Priority</label><select name="priority" class="sm-input">@foreach (\App\Models\WelfareCase::PRIORITIES as $k => [$l])<option value="{{ $k }}" @selected(old('priority', 'medium') === $k)>{{ $l }}</option>@endforeach</select>
                        <p class="sm-hint">Sets the first review date. Critical 7 days, high 14, medium 30, low 60.</p></div>
                </div>

                <div class="sm-field" style="margin-top: 14px;"><label class="sm-label">Summary <span>*</span></label>
                    <textarea name="summary" rows="6" required maxlength="6000" class="sm-input @error('summary') sm-input-error @enderror" placeholder="What is the situation, and what support is planned? Facts, not opinions.">{{ old('summary') }}</textarea>@error('summary') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-note" id="behaviourNote" style="display: none; margin-top: 12px;">Corporal punishment is not allowed in Kenyan schools. Record support given and agreed consequences, not physical punishment.</div>
                <div class="sm-note" id="safeNote" style="display: none; margin-top: 12px;"><strong>Safeguarding case.</strong> Only the case team, the safeguarding lead and the headteacher will see it. Do not tell the family unless the safeguarding lead decides it is safe. If a child is in danger, contact the police or Childline Kenya on 116.</div>
            </div></div>

            <div class="sm-panel"><div class="sm-panel-head"><div><h2>2. Who Looks After It</h2></div></div><div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field"><label class="sm-label">Case owner</label><select name="owner_id" class="sm-input">@foreach ($team as $t)<option value="{{ $t->id }}" @selected((int) old('owner_id', auth()->id()) === $t->id)>{{ $t->name }}</option>@endforeach</select></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Others who work on it (optional)</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 6px;">@foreach ($team as $t)<label class="sm-check"><input type="checkbox" name="team[]" value="{{ $t->id }}" @checked(in_array($t->id, (array) old('team', [])))> {{ $t->name }}</label>@endforeach</div></div>
                <div class="sm-field"><label class="sm-label">First review</label><input type="date" name="review_on" min="{{ today()->format('Y-m-d') }}" value="{{ old('review_on') }}" class="sm-input"><p class="sm-hint">Leave empty to use the priority.</p></div>
            </div></div></div>

            <div class="sm-panel"><div class="sm-panel-head"><div><h2>3. Guidance for the Learner's Teachers</h2><p>Optional. Shown to teachers of this learner. Write it as practical advice that does not reveal the case.</p></div></div><div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-wide"><label class="sm-label">Classroom guidance</label><textarea name="teacher_guidance" rows="3" maxlength="1500" class="sm-input" placeholder="e.g. Seat near the front. Allow short breaks. Please do not ask them to read aloud.">{{ old('teacher_guidance') }}</textarea></div>
                <div class="sm-field"><label class="sm-label">Show until</label><input type="date" name="guidance_until" value="{{ old('guidance_until') }}" class="sm-input"></div>
            </div></div></div>

            <div class="sm-panel"><div class="sm-form-footer"><a href="{{ route('cases.index') }}" class="sm-btn sm-btn-outline">Cancel</a><button type="submit" class="sm-btn">Open Case</button></div></div>
        </form>
    </div></div>
    <script>
        (function () {
            var min = @json($levels), order = { standard: 0, restricted: 1, safeguarding: 2 }, cat = document.getElementById('category'), level = document.getElementById('level');
            function sync() {
                var need = min[cat.value] || 'standard';
                if (order[level.value] < order[need]) level.value = need;
                Array.prototype.forEach.call(level.options, function (o) { o.disabled = order[o.value] < order[need]; });
                document.getElementById('levelHint').textContent = need !== 'standard' ? 'This category cannot be below ' + need + '.' : '';
                document.getElementById('behaviourNote').style.display = cat.value === 'behaviour' ? '' : 'none';
                document.getElementById('safeNote').style.display = level.value === 'safeguarding' ? '' : 'none';
            }
            cat.addEventListener('change', function () { level.value = min[cat.value] || 'standard'; sync(); }); level.addEventListener('change', sync); sync();
        })();
    </script>
</x-app-layout>
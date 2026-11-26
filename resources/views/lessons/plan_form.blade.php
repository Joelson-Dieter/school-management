@php
    $cfg       = config('lessons');
    $dev       = old('steps', $plan->development ?: [['activity' => '', 'learners' => '', 'minutes' => 25]]);
    $pickC     = (array) old('competencies', $plan->competencies ?? []);
    $pickV     = (array) old('learning_values', $plan->learning_values ?? []);
    $pickP     = (array) old('pcis', $plan->pcis ?? []);
    $classes   = $assignments->pluck('schoolClass')->unique('id');
    $selAssign = old('assignment_id', $assignmentId);
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $editing ? 'Edit Lesson Plan' : 'New Lesson Plan' }}</h1>
                    <p class="sm-subtitle">Plan from the curriculum: the outcomes and key questions fill in when you pick a sub-strand.</p>
                </div>
                <a href="{{ $editing ? route('lessons.plans.show', $plan) : route('lessons.week') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    Back
                </a>
            </div>

            @include('fees._alerts')

            @if ($assignments->isEmpty())
                <div class="sm-panel"><div class="sm-empty"><h3>No classes assigned</h3><p>Ask the administrator to assign you to a grade and learning area first.</p></div></div>
            @else

            @if ($editing && in_array($plan->status, ['submitted', 'approved'], true))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div>This plan is {{ $plan->status === 'approved' ? 'approved' : 'awaiting review' }}. Saving changes returns it to draft, so it must be submitted again.</div>
                </div>
            @endif

            <form method="POST" action="{{ $editing ? route('lessons.plans.update', $plan) : route('lessons.plans.store') }}">
                @csrf
                @if ($editing) @method('PUT') @endif

                {{-- 1. Lesson and topic --}}
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>1. The Lesson</h2><p>Grade, learning area and the part of the curriculum being taught</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-form-grid">

                            <div class="sm-field sm-field-half">
                                <label for="assignment_id" class="sm-label">Grade and learning area <span>*</span></label>
                                <select id="assignment_id" name="assignment_id" required class="sm-input @error('assignment_id') sm-input-error @enderror">
                                    <option value="">Select grade and learning area</option>
                                    @foreach ($assignments as $a)
                                        <option value="{{ $a->id }}" data-subject="{{ $a->subject_id }}" data-class="{{ $a->school_class_id }}" data-section="{{ $a->section_id }}"
                                                @selected((string) $selAssign === (string) $a->id)>
                                            {{ $a->schoolClass->name }}{{ $a->section ? ' ' . $a->section->name : ' (all sections)' }} &middot; {{ $a->subject->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('assignment_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="section_id" class="sm-label">Section</label>
                                <select id="section_id" name="section_id" class="sm-input @error('section_id') sm-input-error @enderror">
                                    <option value="">All sections</option>
                                    @foreach ($classes as $c)
                                        @foreach ($c->sections as $s)
                                            <option value="{{ $s->id }}" data-class="{{ $c->id }}" @selected((int) old('section_id', $plan->section_id) === $s->id)>{{ $c->name }} {{ $s->name }}</option>
                                        @endforeach
                                    @endforeach
                                </select>
                                @error('section_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="strand_id" class="sm-label">Strand</label>
                                <select id="strand_id" name="strand_id" class="sm-input @error('strand_id') sm-input-error @enderror">
                                    <option value="">No specific strand</option>
                                    @foreach ($strands as $st)
                                        <option value="{{ $st->id }}" data-subject="{{ $st->subject_id }}" data-class="{{ $st->school_class_id }}" @selected((int) old('strand_id', $plan->strand_id) === $st->id)>
                                            {{ $st->number ? $st->number . ' ' : '' }}{{ $st->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('strand_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field sm-field-half">
                                <label for="sub_strand_id" class="sm-label">Sub-strand</label>
                                <select id="sub_strand_id" name="sub_strand_id" class="sm-input @error('sub_strand_id') sm-input-error @enderror">
                                    <option value="">No specific sub-strand</option>
                                    @foreach ($strands as $st)
                                        @foreach ($st->subStrands as $sub)
                                            <option value="{{ $sub->id }}" data-strand="{{ $st->id }}" data-title="{{ $sub->name }}"
                                                    data-outcomes="{{ $sub->learning_outcomes }}" data-kiq="{{ $sub->key_inquiry_questions }}"
                                                    @selected((int) old('sub_strand_id', $plan->sub_strand_id) === $sub->id)>
                                                {{ $sub->code ? $sub->code . ' ' : '' }}{{ $sub->name }}
                                            </option>
                                        @endforeach
                                    @endforeach
                                </select>
                                @error('sub_strand_id')<p class="sm-error">{{ $message }}</p>@else<p class="sm-hint">No sub-strands? Ask the administrator to import the curriculum.</p>@enderror
                            </div>

                            <div class="sm-field">
                                <label for="lesson_date" class="sm-label">Date <span>*</span></label>
                                <input type="date" id="lesson_date" name="lesson_date" required value="{{ old('lesson_date', $plan->lesson_date?->format('Y-m-d')) }}" class="sm-input @error('lesson_date') sm-input-error @enderror">
                                @error('lesson_date') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="time_slot_id" class="sm-label">Lesson slot</label>
                                <select id="time_slot_id" name="time_slot_id" class="sm-input">
                                    <option value="">Not specified</option>
                                    @foreach ($slots as $slot)
                                        <option value="{{ $slot->id }}" @selected((int) old('time_slot_id', $plan->time_slot_id) === $slot->id)>{{ $slot->name }} ({{ $slot->label }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="sm-field">
                                <label for="duration" class="sm-label">Length (minutes) <span>*</span></label>
                                <input type="number" id="duration" name="duration" min="10" max="240" required value="{{ old('duration', $plan->duration) }}" class="sm-input">
                            </div>

                            <div class="sm-field sm-field-wide">
                                <label for="title" class="sm-label">Lesson title <span>*</span></label>
                                <input type="text" id="title" name="title" required maxlength="200" value="{{ old('title', $plan->title) }}" placeholder="e.g. Adding whole numbers with regrouping" class="sm-input @error('title') sm-input-error @enderror">
                                @error('title') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Learning intentions --}}
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>2. Learning Intentions</h2><p>What learners should be able to do, and the questions that guide the lesson</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-field" style="margin-bottom: 18px;">
                            <label for="learning_outcomes" class="sm-label">Specific learning outcomes</label>
                            <textarea id="learning_outcomes" name="learning_outcomes" rows="5" class="sm-input" placeholder="By the end of the lesson, the learner should be able to:">{{ old('learning_outcomes', $plan->learning_outcomes) }}</textarea>
                        </div>
                        <div class="sm-field">
                            <label for="key_inquiry_questions" class="sm-label">Key inquiry questions</label>
                            <textarea id="key_inquiry_questions" name="key_inquiry_questions" rows="2" class="sm-input">{{ old('key_inquiry_questions', $plan->key_inquiry_questions) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- 3. CBC links --}}
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>3. Core Competencies, Values and PCIs</h2><p>Tick the ones this lesson develops</p></div></div>
                    <div class="sm-panel-body">
                        <p class="sm-detail-label" style="margin-bottom: 8px;">Core competencies</p>
                        <div class="sm-chipset" style="margin-bottom: 20px;">
                            @foreach ($cfg['competencies'] as $key => $label)
                                <label><input type="checkbox" name="competencies[]" value="{{ $key }}" @checked(in_array($key, $pickC, true))>{{ $label }}</label>
                            @endforeach
                        </div>

                        <p class="sm-detail-label" style="margin-bottom: 8px;">Values</p>
                        <div class="sm-chipset" style="margin-bottom: 20px;">
                            @foreach ($cfg['values'] as $key => $label)
                                <label><input type="checkbox" name="learning_values[]" value="{{ $key }}" @checked(in_array($key, $pickV, true))>{{ $label }}</label>
                            @endforeach
                        </div>

                        <p class="sm-detail-label" style="margin-bottom: 8px;">Pertinent and contemporary issues (PCIs)</p>
                        <div class="sm-chipset">
                            @foreach ($cfg['pcis'] as $key => $label)
                                <label><input type="checkbox" name="pcis[]" value="{{ $key }}" @checked(in_array($key, $pickP, true))>{{ $label }}</label>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- 4. Resources --}}
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>4. Resources and Organisation</h2></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-grid-2">
                            <div class="sm-field">
                                <label for="resources" class="sm-label">Learning resources</label>
                                <textarea id="resources" name="resources" rows="3" class="sm-input" placeholder="Counters, charts, textbook page, digital devices...">{{ old('resources', $plan->resources) }}</textarea>
                            </div>
                            <div class="sm-field">
                                <label for="organisation" class="sm-label">Organisation of learning</label>
                                <textarea id="organisation" name="organisation" rows="3" class="sm-input" placeholder="Groups of 5, pairs, outdoors, learning corners...">{{ old('organisation', $plan->organisation) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 5. Steps --}}
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>5. Lesson Steps</h2><p>Introduction, development and conclusion</p></div></div>
                    <div class="sm-panel-body">
                        @error('steps') <p class="sm-error" style="margin-bottom: 12px;">{{ $message }}</p> @enderror

                        <div class="sm-grid-2" style="margin-bottom: 22px; grid-template-columns: 1fr 120px;">
                            <div class="sm-field">
                                <label for="introduction" class="sm-label">Introduction</label>
                                <textarea id="introduction" name="introduction" rows="3" class="sm-input" placeholder="How you start the lesson and link it to what learners already know">{{ old('introduction', $plan->introduction) }}</textarea>
                            </div>
                            <div class="sm-field">
                                <label for="introduction_minutes" class="sm-label">Minutes</label>
                                <input type="number" id="introduction_minutes" name="introduction_minutes" min="0" max="120" value="{{ old('introduction_minutes', $plan->introduction_minutes) }}" class="sm-input" data-min>
                            </div>
                        </div>

                        <p class="sm-detail-label" style="margin-bottom: 8px;">Lesson development</p>
                        <div class="sm-step-head"><span></span><span>What the teacher does</span><span>What learners do</span><span>Minutes</span><span></span></div>

                        <div id="steps">
                            @foreach ($dev as $i => $row)
                                <div class="sm-step-row" data-step>
                                    <div class="sm-step-no" data-no>{{ $loop->iteration }}</div>
                                    <textarea name="steps[{{ $i }}][activity]" class="sm-input" placeholder="Teacher activity">{{ $row['activity'] ?? '' }}</textarea>
                                    <textarea name="steps[{{ $i }}][learners]" class="sm-input" placeholder="Learner activity">{{ $row['learners'] ?? '' }}</textarea>
                                    <input type="number" name="steps[{{ $i }}][minutes]" min="0" max="240" value="{{ $row['minutes'] ?? 0 }}" class="sm-input" data-min>
                                    <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-remove>Remove</button>
                                </div>
                            @endforeach
                        </div>
                        <template id="stepTemplate">
                            <div class="sm-step-row" data-step>
                                <div class="sm-step-no" data-no></div>
                                <textarea name="steps[__I__][activity]" class="sm-input" placeholder="Teacher activity"></textarea>
                                <textarea name="steps[__I__][learners]" class="sm-input" placeholder="Learner activity"></textarea>
                                <input type="number" name="steps[__I__][minutes]" min="0" max="240" value="10" class="sm-input" data-min>
                                <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-remove>Remove</button>
                            </div>
                        </template>
                        <button type="button" id="addStep" class="sm-btn sm-btn-sm sm-btn-outline">+ Add a step</button>

                        <div class="sm-grid-2" style="margin: 22px 0 0; grid-template-columns: 1fr 120px;">
                            <div class="sm-field">
                                <label for="conclusion" class="sm-label">Conclusion</label>
                                <textarea id="conclusion" name="conclusion" rows="3" class="sm-input" placeholder="How you summarise and check what was learned">{{ old('conclusion', $plan->conclusion) }}</textarea>
                            </div>
                            <div class="sm-field">
                                <label for="conclusion_minutes" class="sm-label">Minutes</label>
                                <input type="number" id="conclusion_minutes" name="conclusion_minutes" min="0" max="120" value="{{ old('conclusion_minutes', $plan->conclusion_minutes) }}" class="sm-input" data-min>
                            </div>
                        </div>

                        <div class="sm-minutes">
                            <span>Planned time: <strong id="usedMin">0</strong> min</span>
                            <span>Lesson length: <strong id="lenMin">0</strong> min</span>
                            <span id="minNote"></span>
                        </div>
                    </div>
                </div>

                {{-- 6. Assessment --}}
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>6. Assessment and Extension</h2></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-grid-2">
                            <div class="sm-field">
                                <label for="assessment" class="sm-label">How learners will be assessed</label>
                                <textarea id="assessment" name="assessment" rows="3" class="sm-input" placeholder="Observation checklist, oral questions, a short task, rubric criteria...">{{ old('assessment', $plan->assessment) }}</textarea>
                            </div>
                            <div class="sm-field">
                                <label for="extended_activities" class="sm-label">Extended activities</label>
                                <textarea id="extended_activities" name="extended_activities" rows="3" class="sm-input" placeholder="Follow-up work at home or in the community">{{ old('extended_activities', $plan->extended_activities) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="sm-form-footer">
                        <a href="{{ $editing ? route('lessons.plans.show', $plan) : route('lessons.week') }}" class="sm-btn sm-btn-outline">Cancel</a>
                        <button type="submit" name="action" value="save" class="sm-btn sm-btn-outline">Save</button>
                        <button type="submit" name="action" value="submit" class="sm-btn">{{ config('lessons.require_approval') ? 'Save and Submit for Review' : 'Save and Mark Ready' }}</button>
                    </div>
                </div>
            </form>

            @endif
        </div>
    </div>

    <script>
        (function () {
            var a = document.getElementById('assignment_id');
            if (!a) return;
            var sec = document.getElementById('section_id'), strand = document.getElementById('strand_id'), sub = document.getElementById('sub_strand_id');
            var outcomes = document.getElementById('learning_outcomes'), kiq = document.getElementById('key_inquiry_questions'), title = document.getElementById('title');

            function toggle(o, hide) { o.hidden = hide; o.disabled = hide; }

            function syncAssignment() {
                var c = a.options[a.selectedIndex];
                var subject = c ? c.dataset.subject : '', cls = c ? c.dataset.class : '', fixed = c ? c.dataset.section : '';

                Array.prototype.forEach.call(sec.options, function (o) {
                    if (!o.value) return;
                    toggle(o, !(o.dataset.class === cls && (!fixed || o.value === fixed)));
                });
                if (fixed) sec.value = fixed;
                else if (sec.selectedOptions[0] && sec.selectedOptions[0].disabled) sec.value = '';

                Array.prototype.forEach.call(strand.options, function (o) {
                    if (!o.value) return;
                    toggle(o, !(subject && o.dataset.subject === subject && (!o.dataset.class || o.dataset.class === cls)));
                });
                if (strand.selectedOptions[0] && strand.selectedOptions[0].disabled) strand.value = '';
                syncStrand();
            }

            function syncStrand() {
                Array.prototype.forEach.call(sub.options, function (o) {
                    if (!o.value) return;
                    toggle(o, !strand.value || o.dataset.strand !== strand.value);
                });
                if (sub.selectedOptions[0] && sub.selectedOptions[0].disabled) sub.value = '';
            }

            function fill(box, text) {
                if (!text) return;
                if (box.value.trim() === '' || box.dataset.auto === '1') { box.value = text; box.dataset.auto = '1'; }
            }

            [outcomes, kiq].forEach(function (b) { b.addEventListener('input', function () { b.dataset.auto = '0'; }); });

            sub.addEventListener('change', function () {
                var o = sub.options[sub.selectedIndex];
                if (!o || !o.value) return;
                fill(outcomes, o.dataset.outcomes);
                fill(kiq, o.dataset.kiq);
                if (title.value.trim() === '') title.value = o.dataset.title;
            });

            a.addEventListener('change', syncAssignment);
            strand.addEventListener('change', syncStrand);
            syncAssignment();

            // Steps
            var steps = document.getElementById('steps'), tpl = document.getElementById('stepTemplate').innerHTML, next = steps.querySelectorAll('[data-step]').length + 100;

            function number() {
                steps.querySelectorAll('[data-step]').forEach(function (row, i) { row.querySelector('[data-no]').textContent = i + 1; });
            }

            function minutes() {
                var total = 0;
                document.querySelectorAll('[data-min]').forEach(function (i) { total += parseInt(i.value, 10) || 0; });
                var len = parseInt(document.getElementById('duration').value, 10) || 0;
                document.getElementById('usedMin').textContent = total;
                document.getElementById('lenMin').textContent = len;
                var note = document.getElementById('minNote');
                note.textContent = total === len ? 'The steps fill the lesson exactly.' : (total < len ? (len - total) + ' minutes unplanned.' : (total - len) + ' minutes over the lesson length.');
            }

            document.getElementById('addStep').addEventListener('click', function () {
                steps.insertAdjacentHTML('beforeend', tpl.replace(/__I__/g, next++));
                number(); minutes();
            });
            steps.addEventListener('click', function (e) {
                if (!e.target.matches('[data-remove]')) return;
                if (steps.querySelectorAll('[data-step]').length === 1) return;
                e.target.closest('[data-step]').remove(); number(); minutes();
            });
            document.addEventListener('input', function (e) { if (e.target.matches('[data-min], #duration')) minutes(); });
            number(); minutes();
        })();
    </script>
</x-app-layout>
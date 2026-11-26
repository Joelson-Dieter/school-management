@php
    $classes   = $assignments->pluck('schoolClass')->unique('id');
    $selAssign = old('assignment_id', $assignmentId);
    $status    = old('status', $record->status ?? 'delivered');
    $planId    = old('lesson_plan_id', $record->lesson_plan_id);
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $editing ? 'Edit Lesson Record' : 'Record a Lesson' }}</h1>
                    <p class="sm-subtitle">What was actually taught, so the curriculum coverage stays honest.</p>
                </div>
                <a href="{{ route('lessons.records') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    Back
                </a>
            </div>

            @include('fees._alerts')

            @if ($assignments->isEmpty())
                <div class="sm-panel"><div class="sm-empty"><h3>No classes assigned</h3><p>Ask the administrator to assign you to a grade and learning area first.</p></div></div>
            @else
            <form method="POST" action="{{ $editing ? route('lessons.records.update', $record) : route('lessons.records.store') }}">
                @csrf
                @if ($editing) @method('PUT') @endif

                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>The Lesson</h2></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-form-grid">

                            <div class="sm-field sm-field-half">
                                <label for="assignment_id" class="sm-label">Grade and learning area <span>*</span></label>
                                <select id="assignment_id" name="assignment_id" required class="sm-input @error('assignment_id') sm-input-error @enderror">
                                    <option value="">Select grade and learning area</option>
                                    @foreach ($assignments as $a)
                                        <option value="{{ $a->id }}" data-subject="{{ $a->subject_id }}" data-class="{{ $a->school_class_id }}" data-section="{{ $a->section_id }}" @selected((string) $selAssign === (string) $a->id)>
                                            {{ $a->schoolClass->name }}{{ $a->section ? ' ' . $a->section->name : ' (all sections)' }} &middot; {{ $a->subject->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('assignment_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="section_id" class="sm-label">Section</label>
                                <select id="section_id" name="section_id" class="sm-input">
                                    <option value="">All sections</option>
                                    @foreach ($classes as $c)@foreach ($c->sections as $s)
                                        <option value="{{ $s->id }}" data-class="{{ $c->id }}" @selected((int) old('section_id', $record->section_id) === $s->id)>{{ $c->name }} {{ $s->name }}</option>
                                    @endforeach @endforeach
                                </select>
                                @error('section_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="strand_id" class="sm-label">Strand</label>
                                <select id="strand_id" name="strand_id" class="sm-input">
                                    <option value="">No specific strand</option>
                                    @foreach ($strands as $st)
                                        <option value="{{ $st->id }}" data-subject="{{ $st->subject_id }}" data-class="{{ $st->school_class_id }}" @selected((int) old('strand_id', $record->strand_id) === $st->id)>{{ $st->number ? $st->number . ' ' : '' }}{{ $st->name }}</option>
                                    @endforeach
                                </select>
                                @error('strand_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field sm-field-half">
                                <label for="sub_strand_id" class="sm-label">Sub-strand taught</label>
                                <select id="sub_strand_id" name="sub_strand_id" class="sm-input">
                                    <option value="">No specific sub-strand</option>
                                    @foreach ($strands as $st)@foreach ($st->subStrands as $sub)
                                        <option value="{{ $sub->id }}" data-strand="{{ $st->id }}" @selected((int) old('sub_strand_id', $record->sub_strand_id) === $sub->id)>{{ $sub->code ? $sub->code . ' ' : '' }}{{ $sub->name }}</option>
                                    @endforeach @endforeach
                                </select>
                                @error('sub_strand_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="lesson_date" class="sm-label">Date <span>*</span></label>
                                <input type="date" id="lesson_date" name="lesson_date" required max="{{ today()->format('Y-m-d') }}" value="{{ old('lesson_date', $record->lesson_date?->format('Y-m-d')) }}" class="sm-input @error('lesson_date') sm-input-error @enderror">
                                @error('lesson_date') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="time_slot_id" class="sm-label">Lesson slot</label>
                                <select id="time_slot_id" name="time_slot_id" class="sm-input">
                                    <option value="">Not specified</option>
                                    @foreach ($slots as $slot)<option value="{{ $slot->id }}" @selected((int) old('time_slot_id', $record->time_slot_id) === $slot->id)>{{ $slot->name }} ({{ $slot->label }})</option>@endforeach
                                </select>
                            </div>

                            <div class="sm-field sm-field-wide">
                                <label for="lesson_plan_id" class="sm-label">Lesson plan used</label>
                                <select id="lesson_plan_id" name="lesson_plan_id" class="sm-input">
                                    <option value="">No plan (record only)</option>
                                    @foreach ($plans as $p)<option value="{{ $p->id }}" @selected((int) $planId === $p->id)>{{ $p->lesson_date->format('d M') }} &middot; {{ $p->title }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>What Happened</h2></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-seg" style="margin-bottom: 16px;">
                            @foreach (\App\Models\LessonRecord::STATUSES as $key => [$lbl])
                                <label><input type="radio" name="status" value="{{ $key }}" @checked($status === $key)><span>{{ $lbl }}</span></label>
                            @endforeach
                        </div>
                        @error('status') <p class="sm-error">{{ $message }}</p> @enderror

                        <div class="sm-field" id="partialBox" style="max-width: 360px; margin-bottom: 16px; display: none;">
                            <label class="sm-label">How much of the plan was covered: <strong id="covLabel">50</strong>%</label>
                            <input type="range" id="coverage" name="coverage" min="10" max="90" step="10" value="{{ old('coverage', $record->coverage >= 10 && $record->coverage <= 90 ? $record->coverage : 50) }}" style="width: 100%; accent-color: var(--sm-primary);">
                        </div>

                        <div class="sm-field" id="reasonBox" style="max-width: 420px; margin-bottom: 16px; display: none;">
                            <label for="reason" class="sm-label">Why was it not taught? <span>*</span></label>
                            <select id="reason" name="reason" class="sm-input @error('reason') sm-input-error @enderror">
                                <option value="">Choose a reason</option>
                                @foreach (config('lessons.reasons') as $key => $lbl)<option value="{{ $key }}" @selected(old('reason', $record->reason) === $key)>{{ $lbl }}</option>@endforeach
                            </select>
                            @error('reason') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div id="taughtBox">
                            <div class="sm-field" style="margin-bottom: 16px;">
                                <label for="covered" class="sm-label">What was covered</label>
                                <textarea id="covered" name="covered" rows="3" class="sm-input">{{ old('covered', $record->covered) }}</textarea>
                            </div>
                            <div class="sm-grid-2">
                                <div class="sm-field"><label for="resources_used" class="sm-label">Resources used</label><textarea id="resources_used" name="resources_used" rows="2" class="sm-input">{{ old('resources_used', $record->resources_used) }}</textarea></div>
                                <div class="sm-field"><label for="went_well" class="sm-label">What went well</label><textarea id="went_well" name="went_well" rows="2" class="sm-input">{{ old('went_well', $record->went_well) }}</textarea></div>
                                <div class="sm-field"><label for="challenges" class="sm-label">Challenges</label><textarea id="challenges" name="challenges" rows="2" class="sm-input">{{ old('challenges', $record->challenges) }}</textarea></div>
                                <div class="sm-field"><label for="follow_up" class="sm-label">Follow-up and next steps</label><textarea id="follow_up" name="follow_up" rows="2" class="sm-input">{{ old('follow_up', $record->follow_up) }}</textarea></div>
                            </div>
                        </div>

                        <label class="sm-check" style="margin-top: 16px;">
                            <input type="checkbox" name="follow_up_needed" value="1" @checked(old('follow_up_needed', $record->follow_up_needed))>
                            Some learners need follow-up or remedial work on this topic
                        </label>

                        @if ($record->learners_total)
                            <p class="sm-hint" style="margin-top: 14px;">Attendance that day: {{ $record->learners_present }} of {{ $record->learners_total }} learners present (from the register).</p>
                        @endif
                    </div>

                    <div class="sm-form-footer">
                        @if ($editing)
                            <a href="{{ route('evidence.create', ['record' => $record->id]) }}" class="sm-btn sm-btn-outline">Add Evidence</a>
                        @endif
                        <a href="{{ route('lessons.records') }}" class="sm-btn sm-btn-outline">Cancel</a>
                        <button type="submit" class="sm-btn">Save Record</button>
                    </div>
                </div>
            </form>

            @if ($editing)
                <form method="POST" action="{{ route('lessons.records.destroy', $record) }}" onsubmit="return confirm('Delete this record?')" style="text-align: right;">
                    @csrf @method('DELETE')
                    <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Delete Record</button>
                </form>
            @endif
            @endif

        </div>
    </div>

    <script>
        (function () {
            var a = document.getElementById('assignment_id');
            if (!a) return;
            var sec = document.getElementById('section_id'), strand = document.getElementById('strand_id'), sub = document.getElementById('sub_strand_id');
            function toggle(o, h) { o.hidden = h; o.disabled = h; }

            function syncAssignment() {
                var c = a.options[a.selectedIndex];
                var subject = c ? c.dataset.subject : '', cls = c ? c.dataset.class : '', fixed = c ? c.dataset.section : '';
                Array.prototype.forEach.call(sec.options, function (o) { if (!o.value) return; toggle(o, !(o.dataset.class === cls && (!fixed || o.value === fixed))); });
                if (fixed) sec.value = fixed; else if (sec.selectedOptions[0] && sec.selectedOptions[0].disabled) sec.value = '';
                Array.prototype.forEach.call(strand.options, function (o) { if (!o.value) return; toggle(o, !(subject && o.dataset.subject === subject && (!o.dataset.class || o.dataset.class === cls))); });
                if (strand.selectedOptions[0] && strand.selectedOptions[0].disabled) strand.value = '';
                syncStrand();
            }
            function syncStrand() {
                Array.prototype.forEach.call(sub.options, function (o) { if (!o.value) return; toggle(o, !strand.value || o.dataset.strand !== strand.value); });
                if (sub.selectedOptions[0] && sub.selectedOptions[0].disabled) sub.value = '';
            }
            a.addEventListener('change', syncAssignment); strand.addEventListener('change', syncStrand); syncAssignment();

            function mode() {
                var s = document.querySelector('input[name="status"]:checked').value;
                document.getElementById('partialBox').style.display = s === 'partial' ? '' : 'none';
                document.getElementById('reasonBox').style.display = s === 'not_delivered' ? '' : 'none';
                document.getElementById('taughtBox').style.display = s === 'not_delivered' ? 'none' : '';
            }
            document.querySelectorAll('input[name="status"]').forEach(function (r) { r.addEventListener('change', mode); });
            var cov = document.getElementById('coverage'), lab = document.getElementById('covLabel');
            cov.addEventListener('input', function () { lab.textContent = cov.value; }); lab.textContent = cov.value;
            mode();
        })();
    </script>
</x-app-layout>
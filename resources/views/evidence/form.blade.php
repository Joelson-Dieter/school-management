@php
    $classes = $assignments->pluck('schoolClass')->unique('id');
    $ready   = $editing || $chosen;
    $selIds  = collect(old('students', array_keys($selected)))->map(fn ($i) => (int) $i)->all();
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $editing ? 'Edit Evidence' : 'Add Learner Evidence' }}</h1>
                    <p class="sm-subtitle">Photos, work samples and observations, with a CBC level for each learner.</p>
                </div>
                <a href="{{ $editing ? route('evidence.show', $item) : route('evidence.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    Back
                </a>
            </div>

            @include('fees._alerts')

            @if ($assignments->isEmpty())
                <div class="sm-panel"><div class="sm-empty"><h3>No classes assigned</h3><p>Ask the administrator to assign you to a grade and learning area first.</p></div></div>

            @elseif (! $ready)

                {{-- Step 1 --}}
                <form method="GET" action="{{ route('evidence.create') }}" class="sm-panel">
                    @if ($item->lesson_record_id)<input type="hidden" name="record" value="{{ $item->lesson_record_id }}">@endif
                    <div class="sm-panel-head"><div><h2>Step 1: Choose the Class</h2><p>The learners you can tag come from this class</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-grid-2">
                            <div class="sm-field sm-field-full">
                                <label for="assignment" class="sm-label">Grade and learning area <span>*</span></label>
                                <select id="assignment" name="assignment" required class="sm-input">
                                    <option value="">Select grade and learning area</option>
                                    @foreach ($assignments as $a)
                                        <option value="{{ $a->id }}" data-section="{{ $a->section_id }}" data-class="{{ $a->school_class_id }}">{{ $a->schoolClass->name }}{{ $a->section ? ' ' . $a->section->name : ' (all sections)' }} &middot; {{ $a->subject->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm-field sm-field-full" id="sectionBox" style="display: none;">
                                <label for="section_id" class="sm-label">Section (optional)</label>
                                <select id="section_id" name="section_id" class="sm-input">
                                    <option value="">All sections</option>
                                    @foreach ($classes as $c)@foreach ($c->sections as $s)<option value="{{ $s->id }}" data-class="{{ $c->id }}">{{ $c->name }} {{ $s->name }}</option>@endforeach @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="sm-form-footer"><button type="submit" class="sm-btn">Continue</button></div>
                </form>

                <script>
                    (function () {
                        var a = document.getElementById('assignment'), sec = document.getElementById('section_id'), box = document.getElementById('sectionBox');
                        a.addEventListener('change', function () {
                            var o = a.options[a.selectedIndex], fixed = o.dataset.section, cls = o.dataset.class;
                            box.style.display = o.value && !fixed ? '' : 'none';
                            Array.prototype.forEach.call(sec.options, function (x) { if (!x.value) return; x.hidden = x.disabled = x.dataset.class !== cls; });
                            sec.value = '';
                        });
                    })();
                </script>

            @else

                <form method="POST" enctype="multipart/form-data"
                      action="{{ $editing ? route('evidence.update', $item) : route('evidence.store') }}">
                    @csrf
                    @if ($editing) @method('PUT') @endif
                    <input type="hidden" name="assignment_id" value="{{ $assignmentId }}">
                    <input type="hidden" name="section_id" value="{{ $sectionId }}">
                    @if ($item->lesson_record_id)<input type="hidden" name="lesson_record_id" value="{{ $item->lesson_record_id }}">@endif

                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>{{ $chosen?->schoolClass?->name }} &middot; {{ $chosen?->subject?->name }}</h2><p>{{ $sectionId ? 'One section' : 'Whole grade' }}</p></div></div>
                        <div class="sm-panel-body">
                            <div class="sm-form-grid">

                                <div class="sm-field">
                                    <label for="type" class="sm-label">Type of evidence <span>*</span></label>
                                    <select id="type" name="type" required class="sm-input">
                                        @foreach (config('lessons.evidence_types') as $k => $l)<option value="{{ $k }}" @selected(old('type', $item->type) === $k)>{{ $l }}</option>@endforeach
                                    </select>
                                </div>

                                <div class="sm-field">
                                    <label for="evidence_date" class="sm-label">Date <span>*</span></label>
                                    <input type="date" id="evidence_date" name="evidence_date" required max="{{ today()->format('Y-m-d') }}" value="{{ old('evidence_date', $item->evidence_date?->format('Y-m-d')) }}" class="sm-input @error('evidence_date') sm-input-error @enderror">
                                    @error('evidence_date') <p class="sm-error">{{ $message }}</p> @enderror
                                </div>

                                <div class="sm-field">
                                    <label for="assessment_id" class="sm-label">Linked assessment</label>
                                    <select id="assessment_id" name="assessment_id" class="sm-input">
                                        <option value="">None</option>
                                        @foreach ($assessments as $as)<option value="{{ $as->id }}" @selected((int) old('assessment_id', $item->assessment_id) === $as->id)>{{ $as->assessed_on?->format('d M') }} &middot; {{ $as->title }}</option>@endforeach
                                    </select>
                                </div>

                                <div class="sm-field">
                                    <label for="strand_id" class="sm-label">Strand</label>
                                    <select id="strand_id" name="strand_id" class="sm-input">
                                        <option value="">No specific strand</option>
                                        @foreach ($strands as $st)
                                            @if ($st->subject_id === $chosen?->subject_id && (! $st->school_class_id || $st->school_class_id === $chosen?->school_class_id))
                                                <option value="{{ $st->id }}" @selected((int) old('strand_id', $item->strand_id) === $st->id)>{{ $st->number ? $st->number . ' ' : '' }}{{ $st->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    @error('strand_id') <p class="sm-error">{{ $message }}</p> @enderror
                                </div>

                                <div class="sm-field sm-field-half">
                                    <label for="sub_strand_id" class="sm-label">Sub-strand</label>
                                    <select id="sub_strand_id" name="sub_strand_id" class="sm-input">
                                        <option value="">No specific sub-strand</option>
                                        @foreach ($strands as $st)
                                            @if ($st->subject_id === $chosen?->subject_id)
                                                @foreach ($st->subStrands as $sub)<option value="{{ $sub->id }}" data-strand="{{ $st->id }}" @selected((int) old('sub_strand_id', $item->sub_strand_id) === $sub->id)>{{ $sub->code ? $sub->code . ' ' : '' }}{{ $sub->name }}</option>@endforeach
                                            @endif
                                        @endforeach
                                    </select>
                                    @error('sub_strand_id') <p class="sm-error">{{ $message }}</p> @enderror
                                </div>

                                <div class="sm-field sm-field-wide">
                                    <label for="title" class="sm-label">Title <span>*</span></label>
                                    <input type="text" id="title" name="title" required maxlength="200" value="{{ old('title', $item->title) }}" placeholder="e.g. Group poster on the water cycle" class="sm-input @error('title') sm-input-error @enderror">
                                    @error('title') <p class="sm-error">{{ $message }}</p> @enderror
                                </div>

                                <div class="sm-field sm-field-wide">
                                    <label for="description" class="sm-label">What the learners did</label>
                                    <textarea id="description" name="description" rows="4" class="sm-input @error('description') sm-input-error @enderror" placeholder="Describe the task and what you observed. Required if you add no photo or file.">{{ old('description', $item->description) }}</textarea>
                                    @error('description') <p class="sm-error">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Files --}}
                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>Photos and Files</h2><p>Up to {{ $maxFiles }} files, {{ config('lessons.max_file_mb') }} MB each. Photos are resized and their location data is removed.</p></div></div>
                        <div class="sm-panel-body">
                            @if ($editing && $item->files->isNotEmpty())
                                <div class="sm-photos" style="margin-bottom: 18px;">
                                    @foreach ($item->files as $f)
                                        <div style="border: 1px solid var(--sm-border); border-radius: 12px; overflow: hidden;">
                                            @if ($f->isImage())<img src="{{ route('evidence.file', [$f, 'thumb' => 1]) }}" alt="" style="width: 100%; aspect-ratio: 4/3; object-fit: cover; display: block;">@else<div class="sm-ev-thumb" style="aspect-ratio: 4/3;">PDF</div>@endif
                                            <label class="sm-check" style="padding: 8px 12px; font-size: 12px;"><input type="checkbox" name="remove_files[]" value="{{ $f->id }}"> Remove</label>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="sm-field">
                                <label for="files" class="sm-label">Add files</label>
                                <input type="file" id="files" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,image/*,application/pdf" class="sm-input @error('files') sm-input-error @enderror @error('files.*') sm-input-error @enderror" style="height: auto; padding: 9px 12px;">
                                @error('files') <p class="sm-error">{{ $message }}</p> @enderror
                                @error('files.*') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-note" style="margin-top: 16px;">
                                <strong>Photos of children.</strong> Only photograph learners whose families have agreed. A learner marked "No consent" cannot be tagged on an item with a photo.
                                Parents see an item only when you share it, and they see only their own child's rating.
                            </div>
                        </div>
                    </div>

                    {{-- Learners --}}
                    <div class="sm-panel">
                        <div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>Learners and Levels</h2><p>Tick who this is about. The level is optional.</p></div><label class="sm-check" style="color: #fff;"><input type="checkbox" id="pickAll"> Tick all</label></div></div>

                        @error('students') <div class="sm-panel-body" style="padding-bottom: 0;"><p class="sm-error">{{ $message }}</p></div> @enderror

                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 760px;">
                                <thead><tr><th style="width: 44px;"></th><th>Learner</th><th style="width: 150px;">CBC level</th><th>Comment</th></tr></thead>
                                <tbody>
                                    @forelse ($learners as $l)
                                        @php
                                            $on = in_array($l->id, $selIds, true);
                                            $lvl = old("levels.{$l->id}", $selected[$l->id]['level'] ?? '');
                                            $com = old("comments.{$l->id}", $selected[$l->id]['comment'] ?? '');
                                        @endphp
                                        <tr>
                                            <td><input type="checkbox" name="students[]" value="{{ $l->id }}" class="pick" @checked($on) style="width: 17px; height: 17px; accent-color: var(--sm-primary);"></td>
                                            <td>
                                                <div class="sm-name">{{ $l->full_name }}</div>
                                                <div class="sm-meta">{{ $l->admission_no }}
                                                    @if ($l->media_consent === false) &middot; <span class="sm-badge sm-badge-active" style="padding: 1px 8px; font-size: 11px;">No photo consent</span>
                                                    @elseif ($l->media_consent === null) &middot; consent not recorded @endif
                                                </div>
                                            </td>
                                            <td>
                                                <select name="levels[{{ $l->id }}]" class="sm-input">
                                                    <option value="">Not rated</option>
                                                    @foreach ($ratings as $code => $r)<option value="{{ $code }}" @selected($lvl === $code)>{{ $code }} &middot; {{ $r['label'] }}</option>@endforeach
                                                </select>
                                            </td>
                                            <td><input type="text" name="comments[{{ $l->id }}]" maxlength="500" value="{{ $com }}" placeholder="Optional comment" class="sm-input"></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4"><div class="sm-empty" style="padding: 28px;"><p>No active learners in this class.</p></div></td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);">
                            <label class="sm-check">
                                <input type="checkbox" name="shared" value="1" @checked(old('shared', $item->shared))>
                                Share with parents and the learner in the portal
                            </label>
                        </div>

                        <div class="sm-form-footer">
                            <a href="{{ $editing ? route('evidence.show', $item) : route('evidence.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                            <button type="submit" class="sm-btn">{{ $editing ? 'Update Evidence' : 'Save Evidence' }}</button>
                        </div>
                    </div>
                </form>

                <script>
                    var all = document.getElementById('pickAll');
                    if (all) all.addEventListener('change', function () { document.querySelectorAll('.pick').forEach(function (b) { b.checked = all.checked; }); });
                    (function () {
                        var strand = document.getElementById('strand_id'), sub = document.getElementById('sub_strand_id');
                        function sync() {
                            Array.prototype.forEach.call(sub.options, function (o) { if (!o.value) return; var hide = !strand.value || o.dataset.strand !== strand.value; o.hidden = o.disabled = hide; });
                            if (sub.selectedOptions[0] && sub.selectedOptions[0].disabled) sub.value = '';
                        }
                        strand.addEventListener('change', sync); sync();
                    })();
                </script>

            @endif
        </div>
    </div>
</x-app-layout>
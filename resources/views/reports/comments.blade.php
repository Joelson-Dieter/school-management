<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Report Card Comments</h1>
                    <p class="sm-subtitle">Write each learner's class teacher and head teacher comments for the term.</p>
                </div>
                <a href="{{ route('reports.index', request()->only(['school_class_id', 'section_id', 'term', 'year'])) }}"
                   class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Report Cards
                </a>
            </div>

            @if (session('success'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        Please fix the following {{ $errors->count() === 1 ? 'error' : 'errors' }}:
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form method="GET" action="{{ route('reports.comments') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.4fr 1fr .8fr .8fr auto;">
                    <select name="school_class_id" id="school_class_id" required class="sm-input">
                        <option value="">Select grade</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}" @selected($class && $class->id === $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>

                    <select name="section_id" id="section_id" class="sm-input">
                        <option value="">All sections</option>
                        @foreach ($classes as $c)
                            @foreach ($c->sections as $section)
                                <option value="{{ $section->id }}" data-class="{{ $c->id }}"
                                    @selected((int) request('section_id') === $section->id)>
                                    {{ $c->name }} - {{ $section->name }}
                                </option>
                            @endforeach
                        @endforeach
                    </select>

                    <select name="term" class="sm-input">
                        @foreach ([1, 2, 3] as $t)
                            <option value="{{ $t }}" @selected($term === $t)>Term {{ $t }}</option>
                        @endforeach
                    </select>

                    <input type="number" name="year" value="{{ $year }}" min="2020" max="2100" class="sm-input">

                    <button type="submit" class="sm-btn">Show</button>
                </div>
            </form>

            @if (! $class)
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>Choose a grade</h3>
                        <p>
                            @if ($classes->isEmpty())
                                You have no classes assigned yet.
                            @else
                                Pick a grade, term and year to write its learners' comments.
                            @endif
                        </p>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('reports.comments.save') }}" class="sm-panel">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="school_class_id" value="{{ $class->id }}">
                    <input type="hidden" name="section_id" value="{{ request('section_id') }}">
                    <input type="hidden" name="term" value="{{ $term }}">
                    <input type="hidden" name="year" value="{{ $year }}">

                    <div class="sm-panel-head">
                        <div>
                            <h2>{{ $class->name }} &middot; Term {{ $term }}, {{ $year }}</h2>
                            <p>
                                {{ $comments->filter(fn ($c) => filled($c->class_teacher_comment))->count() }}
                                of {{ $students->count() }} class teacher comments written
                                @if (! $isAdmin)
                                    &middot; head teacher comments are added by the administrator
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 900px;">
                            <thead>
                                <tr>
                                    <th>Learner</th>
                                    <th>Class teacher's comment</th>
                                    <th>Head teacher's comment</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($students as $student)
                                    @php
                                        $saved = $comments->get($student->id);
                                        $card  = $report['cards'][$student->id];
                                    @endphp
                                    <tr>
                                        <td style="min-width: 220px;">
                                            <div class="sm-student">
                                                <div class="sm-avatar">
                                                    {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <div class="sm-name">{{ $student->full_name }}</div>
                                                    <div class="sm-meta">
                                                        {{ $student->admission_no }}
                                                        @if ($card['level'])
                                                            &middot; Overall
                                                            <span class="sm-badge {{ \App\Support\Cbc::badgeClass($card['level']) }}"
                                                                  style="padding: 1px 8px; font-size: 11px;">{{ $card['level'] }}</span>
                                                        @endif
                                                        @if ($card['attendance']['rate'] !== null)
                                                            &middot; {{ $card['attendance']['rate'] }}% attendance
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <textarea name="comments[{{ $student->id }}][class_teacher]" rows="3" maxlength="500"
                                                      placeholder="e.g. Shows steady progress and participates well in class."
                                                      class="sm-input sm-comment-box" data-limit>{{ old("comments.{$student->id}.class_teacher", $saved?->class_teacher_comment) }}</textarea>
                                            <span class="sm-count"></span>
                                                                               <td>
                                            @if ($editableIds->contains($student->id))
                                                <textarea name="comments[{{ $student->id }}][class_teacher]" rows="3" maxlength="500"
                                                          placeholder="e.g. Shows steady progress and participates well in class."
                                                          class="sm-input sm-comment-box" data-limit>{{ old("comments.{$student->id}.class_teacher", $saved?->class_teacher_comment) }}</textarea>
                                                <span class="sm-count"></span>
                                            @else
                                                <p class="sm-readonly">{{ $saved?->class_teacher_comment ?: 'Not written yet.' }}</p>
                                                <span class="sm-meta">
                                                    Written by {{ $student->section?->classTeacher?->user?->name ?? 'the class teacher' }}
                                                </span>
                                            @endif
                                        </td>
                                            @if ($isAdmin)
                                                <textarea name="comments[{{ $student->id }}][head_teacher]" rows="3" maxlength="500"
                                                          placeholder="Head teacher's remark"
                                                          class="sm-input sm-comment-box" data-limit>{{ old("comments.{$student->id}.head_teacher", $saved?->head_teacher_comment) }}</textarea>
                                                <span class="sm-count"></span>
                                            @else
                                                <p class="sm-readonly">{{ $saved?->head_teacher_comment ?: 'Not written yet.' }}</p>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3">
                                            <div class="sm-empty">
                                                <h3>No active learners found</h3>
                                                <p>Add students to this grade, or change the section.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($students->isNotEmpty())
                        <div class="sm-form-footer">
                            <a href="{{ route('reports.index', ['school_class_id' => $class->id, 'section_id' => request('section_id'), 'term' => $term, 'year' => $year]) }}"
                               class="sm-btn sm-btn-outline">Cancel</a>
                            <button type="submit" class="sm-btn">
                                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                Save Comments
                            </button>
                        </div>
                    @endif
                </form>
            @endif

        </div>
    </div>

    <script>
        (function () {
            var cls = document.getElementById('school_class_id');
            var sec = document.getElementById('section_id');

            function syncSections() {
                Array.prototype.forEach.call(sec.options, function (o) {
                    if (!o.value) return;
                    var hide = !!cls.value && o.dataset.class !== cls.value;
                    o.hidden = hide;
                    o.disabled = hide;
                });
                if (sec.selectedOptions[0] && sec.selectedOptions[0].disabled) sec.value = '';
            }

            cls.addEventListener('change', syncSections);
            syncSections();

            // Live character counters
            document.querySelectorAll('textarea[data-limit]').forEach(function (box) {
                var counter = box.parentElement.querySelector('.sm-count');
                function update() { counter.textContent = box.value.length + ' / ' + box.maxLength; }
                box.addEventListener('input', update);
                update();
            });
        })();
    </script>
</x-app-layout>
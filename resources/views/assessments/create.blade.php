<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">New Assessment</h1>
                    <p class="sm-subtitle">Choose the class and learning area, then the strand and sub-strand being assessed.</p>
                </div>
                <a href="{{ route('assessments.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Assessments
                </a>
            </div>

            @if (session('success'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('success') }} Pick the strand and sub-strand below.</div>
                </div>
            @endif

            @if ($assignments->isEmpty())
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        @if ($isAdmin)
                            No teacher has been assigned to a class yet.
                            <a href="{{ route('assignments.create') }}">Assign a teacher</a> first.
                        @else
                            You have not been assigned to any class or learning area yet. Ask the administrator to assign you.
                        @endif
                    </div>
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

            <form method="POST" action="{{ route('assessments.store') }}" class="sm-panel">
                @csrf

                <div class="sm-panel-head">
                    <div>
                        <h2>Assessment Details</h2>
                        <p>Fields marked with * are required.</p>
                    </div>
                </div>

                <div class="sm-panel-body">
                    <div class="sm-form-grid">

                        <div class="sm-section-title first">What is being assessed</div>

                        <div class="sm-field sm-field-wide">
                            <label for="assignment_id" class="sm-label">Grade and learning area <span>*</span></label>
                            <select id="assignment_id" name="assignment_id" required
                                    class="sm-input @error('assignment_id') sm-input-error @enderror">
                                <option value="">Select grade and learning area</option>
                                @foreach ($assignments as $a)
                                    <option value="{{ $a->id }}"
                                            data-subject="{{ $a->subject_id }}"
                                            data-subject-name="{{ $a->subject?->name }}"
                                            data-class="{{ $a->school_class_id }}"
                                            @selected(old('assignment_id', request('assignment')) == $a->id)>
                                        {{ $a->schoolClass?->name }}{{ $a->section ? ' ' . $a->section->name : ' (all sections)' }}
                                        &middot; {{ $a->subject?->name }}
                                        @if ($isAdmin) &middot; {{ $a->teacher?->user?->name }} @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('assignment_id') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field sm-field-half">
                            <label for="strand_id" class="sm-label">Strand</label>
                            <select id="strand_id" name="strand_id"
                                    class="sm-input @error('strand_id') sm-input-error @enderror">
                                <option value="">No specific strand</option>
                                @foreach ($strands as $strand)
                                    <option value="{{ $strand->id }}"
                                            data-subject="{{ $strand->subject_id }}"
                                            data-class="{{ $strand->school_class_id }}"
                                            @selected(old('strand_id') == $strand->id)>
                                        {{ $strand->number ? $strand->number . ' ' : '' }}{{ $strand->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('strand_id') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="sub_strand_id" class="sm-label">Sub-strand</label>
                            <select id="sub_strand_id" name="sub_strand_id"
                                    class="sm-input @error('sub_strand_id') sm-input-error @enderror">
                                <option value="">No specific sub-strand</option>
                                @foreach ($strands as $strand)
                                    @foreach ($strand->subStrands as $sub)
                                        <option value="{{ $sub->id }}" data-strand="{{ $strand->id }}"
                                                @selected(old('sub_strand_id') == $sub->id)>
                                            {{ $sub->code ? $sub->code . ' ' : '' }}{{ $sub->name }}
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                            @error('sub_strand_id') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        {{-- Shown once a learning area is chosen --}}
                        <div class="sm-field sm-field-wide" id="curriculumHint" style="display: none;">
                            <div class="sm-note" style="margin-top: 0; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                                <span id="curriculumHintText"></span>
                                <a id="curriculumHintLink" href="#" class="sm-btn sm-btn-sm">Import curriculum from CSV</a>
                            </div>
                        </div>

                        <div class="sm-section-title">Assessment information</div>

                        <div class="sm-field sm-field-half">
                            <label for="title" class="sm-label">Title <span>*</span></label>
                            <input type="text" id="title" name="title" value="{{ old('title') }}" required
                                   placeholder="e.g. Addition of whole numbers: quiz 1"
                                   class="sm-input @error('title') sm-input-error @enderror">
                            @error('title') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="assessed_on" class="sm-label">Date <span>*</span></label>
                            <input type="date" id="assessed_on" name="assessed_on"
                                   value="{{ old('assessed_on', now()->format('Y-m-d')) }}" required
                                   class="sm-input @error('assessed_on') sm-input-error @enderror">
                            @error('assessed_on') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="type" class="sm-label">Type <span>*</span></label>
                            <select id="type" name="type" required class="sm-input @error('type') sm-input-error @enderror">
                                @foreach (\App\Models\Assessment::TYPES as $value => $label)
                                    <option value="{{ $value }}" @selected(old('type', 'formative') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="method" class="sm-label">Method</label>
                            <select id="method" name="method" class="sm-input @error('method') sm-input-error @enderror">
                                <option value="">Not specified</option>
                                @foreach (\App\Models\Assessment::METHODS as $value => $label)
                                    <option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('method') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="max_score" class="sm-label">Marks out of <span>*</span></label>
                            <input type="number" id="max_score" name="max_score" min="1" max="1000" required
                                   value="{{ old('max_score', 100) }}"
                                   class="sm-input @error('max_score') sm-input-error @enderror">
                            @error('max_score')
                                <p class="sm-error">{{ $message }}</p>
                            @else
                                <p class="sm-hint">Only used if you enter marks.</p>
                            @enderror
                        </div>

                        <div class="sm-field">
                            <label for="term" class="sm-label">Term <span>*</span></label>
                            <select id="term" name="term" required class="sm-input @error('term') sm-input-error @enderror">
                                @foreach ([1, 2, 3] as $t)
                                    <option value="{{ $t }}" @selected((int) old('term', $defaultTerm) === $t)>Term {{ $t }}</option>
                                @endforeach
                            </select>
                            @error('term') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="year" class="sm-label">Year <span>*</span></label>
                            <input type="number" id="year" name="year" min="2020" max="2100" required
                                   value="{{ old('year', now()->year) }}"
                                   class="sm-input @error('year') sm-input-error @enderror">
                            @error('year') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                    </div>
                </div>

                <div class="sm-form-footer">
                    <a href="{{ route('assessments.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                    <button type="submit" class="sm-btn" @disabled($assignments->isEmpty())>
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Create and Record Results
                    </button>
                </div>
            </form>

        </div>
    </div>

    <script>
        (function () {
            var assignment = document.getElementById('assignment_id');
            var strand = document.getElementById('strand_id');
            var sub = document.getElementById('sub_strand_id');

            var hint = document.getElementById('curriculumHint');
            var hintText = document.getElementById('curriculumHintText');
            var hintLink = document.getElementById('curriculumHintLink');
            var importUrl = {{ Illuminate\Support\Js::from(route('curriculum.import', ['subject' => '__S__', 'return' => 'assessment', 'assignment' => '__A__'])) }};

            function toggle(option, hide) {
                option.hidden = hide;
                option.disabled = hide;
            }

            function syncHint() {
                var chosen = assignment.options[assignment.selectedIndex];

                if (!chosen || !chosen.value) {
                    hint.style.display = 'none';
                    return;
                }

                var available = 0;
                Array.prototype.forEach.call(strand.options, function (o) {
                    if (o.value && !o.disabled) available++;
                });

                var name = chosen.dataset.subjectName || 'this learning area';

                hintLink.href = importUrl.replace('__S__', chosen.dataset.subject).replace('__A__', chosen.value);
                hintLink.textContent = available === 0 ? 'Import curriculum from CSV' : 'Import more';
                hintText.textContent = available === 0
                    ? 'No strands or sub-strands have been added for ' + name + ' yet. Import them from a CSV in a minute, or continue without linking this assessment to a topic.'
                    : available + (available === 1 ? ' strand is' : ' strands are') + ' available for ' + name + '. Something missing?';

                hint.style.display = '';
            }

            function syncStrands() {
                var chosen = assignment.options[assignment.selectedIndex];
                var subject = chosen ? chosen.dataset.subject : '';
                var cls = chosen ? chosen.dataset.class : '';

                Array.prototype.forEach.call(strand.options, function (o) {
                    if (!o.value) return;
                    var matchesSubject = !!subject && o.dataset.subject === subject;
                    var matchesClass = !o.dataset.class || o.dataset.class === cls;
                    toggle(o, !(matchesSubject && matchesClass));
                });

                if (strand.selectedOptions[0] && strand.selectedOptions[0].disabled) strand.value = '';
                syncSubStrands();
                syncHint();
            }

            function syncSubStrands() {
                Array.prototype.forEach.call(sub.options, function (o) {
                    if (!o.value) return;
                    toggle(o, !strand.value || o.dataset.strand !== strand.value);
                });

                if (sub.selectedOptions[0] && sub.selectedOptions[0].disabled) sub.value = '';
            }

            assignment.addEventListener('change', syncStrands);
            strand.addEventListener('change', syncSubStrands);
            syncStrands();
        })();
    </script>
</x-app-layout>
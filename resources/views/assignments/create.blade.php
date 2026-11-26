<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Assign Teacher</h1>
                    <p class="sm-subtitle">Choose the grade first. Only learning areas of that grade's CBC level are offered.</p>
                </div>
                <a href="{{ route('assignments.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Assignments
                </a>
            </div>

            @if ($teachers->isEmpty() || $classes->isEmpty() || $subjects->isEmpty())
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        You need at least one active teacher, one class and one learning area before assigning.
                        <a href="{{ route('teachers.index') }}">Teachers</a> &middot;
                        <a href="{{ route('classes.index') }}">Classes</a> &middot;
                        <a href="{{ route('subjects.index') }}">Learning areas</a>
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

            <div class="sm-narrow">
                <form method="POST" action="{{ route('assignments.store') }}" class="sm-panel">
                    @csrf

                    <div class="sm-panel-head">
                        <div>
                            <h2>Assignment Details</h2>
                            <p>Fields marked with * are required.</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-grid-2">

                            <div class="sm-field sm-field-full">
                                <label for="teacher_id" class="sm-label">Teacher <span>*</span></label>
                                <select id="teacher_id" name="teacher_id" required
                                        class="sm-input @error('teacher_id') sm-input-error @enderror">
                                    <option value="">Select teacher</option>
                                    @foreach ($teachers as $teacher)
                                        <option value="{{ $teacher->id }}"
                                            @selected(old('teacher_id', $selectedTeacher) == $teacher->id)>
                                            {{ $teacher->user?->name }} ({{ $teacher->staff_no }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('teacher_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="school_class_id" class="sm-label">Grade <span>*</span></label>
                                <select id="school_class_id" name="school_class_id" required
                                        class="sm-input @error('school_class_id') sm-input-error @enderror">
                                    <option value="">Select grade</option>
                                    @foreach ($classes as $class)
                                        <option value="{{ $class->id }}" data-level="{{ $class->level }}"
                                            @selected(old('school_class_id') == $class->id)>
                                            {{ $class->name }}{{ $class->level ? '' : ' (level not recognised)' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('school_class_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="section_id" class="sm-label">Section</label>
                                <select id="section_id" name="section_id"
                                        class="sm-input @error('section_id') sm-input-error @enderror">
                                    <option value="">All sections</option>
                                    @foreach ($classes as $class)
                                        @foreach ($class->sections as $section)
                                            <option value="{{ $section->id }}" data-class="{{ $class->id }}"
                                                @selected(old('section_id') == $section->id)>
                                                {{ $class->name }} - {{ $section->name }}
                                            </option>
                                        @endforeach
                                    @endforeach
                                </select>
                                @error('section_id')
                                    <p class="sm-error">{{ $message }}</p>
                                @else
                                    <p class="sm-hint">Leave as "All sections" if one teacher covers the whole grade.</p>
                                @enderror
                            </div>

                            <div class="sm-field sm-field-full">
                                <label for="subject_id" class="sm-label">Learning area <span>*</span></label>
                                <select id="subject_id" name="subject_id" required
                                        class="sm-input @error('subject_id') sm-input-error @enderror">
                                    <option value="">Select learning area</option>
                                    @foreach ($subjects as $subject)
                                        <option value="{{ $subject->id }}" data-level="{{ $subject->level }}"
                                            @selected(old('subject_id') == $subject->id)>
                                            {{ $subject->name }} &middot; {{ $subject->level_short }}{{ $subject->pathway_label ? ' · ' . $subject->pathway_label : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('subject_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                        </div>
                    </div>

                    <div class="sm-form-footer">
                        <a href="{{ route('assignments.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                        <button type="submit" class="sm-btn"
                                @disabled($teachers->isEmpty() || $classes->isEmpty() || $subjects->isEmpty())>
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Save Assignment
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>

    <script>
        (function () {
            var cls = document.getElementById('school_class_id');
            var sec = document.getElementById('section_id');
            var sub = document.getElementById('subject_id');

            function toggle(option, hide) {
                option.hidden = hide;
                option.disabled = hide;
            }

            function sync() {
                var chosen = cls.options[cls.selectedIndex];
                var level = chosen ? chosen.dataset.level : '';
                var classId = cls.value;

                Array.prototype.forEach.call(sub.options, function (o) {
                    if (!o.value) return;
                    toggle(o, !!classId && o.dataset.level !== level);
                });
                Array.prototype.forEach.call(sec.options, function (o) {
                    if (!o.value) return;
                    toggle(o, o.dataset.class !== classId);
                });

                if (sub.selectedOptions[0] && sub.selectedOptions[0].disabled) sub.value = '';
                if (sec.selectedOptions[0] && sec.selectedOptions[0].disabled) sec.value = '';
            }

            cls.addEventListener('change', sync);
            sync();
        })();
    </script>
</x-app-layout>
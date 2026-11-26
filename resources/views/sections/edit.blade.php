<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Edit Section</h1>
                    <p class="sm-subtitle">Update section {{ $section->name }} of {{ $section->schoolClass?->name }}.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('classes.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back to Classes
                    </a>
                    <form method="POST" action="{{ route('sections.destroy', $section) }}"
                          onsubmit="return confirm('Delete section {{ addslashes($section->name) }}? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sm-btn sm-btn-outline">Delete Section</button>
                    </form>
                </div>
            </div>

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
                <form method="POST" action="{{ route('sections.update', $section) }}" class="sm-panel">
                    @csrf
                    @method('PUT')

                    <div class="sm-panel-head">
                        <div>
                            <h2>Section Information</h2>
                            <p>Fields marked with * are required.</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-grid-2">

                            <div class="sm-field sm-field-full">
                                <label for="school_class_id" class="sm-label">Class <span>*</span></label>
                                <select id="school_class_id" name="school_class_id" required
                                        class="sm-input @error('school_class_id') sm-input-error @enderror">
                                    @foreach ($classes as $class)
                                        <option value="{{ $class->id }}"
                                            @selected(old('school_class_id', $section->school_class_id) == $class->id)>
                                            {{ $class->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('school_class_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="name" class="sm-label">Section name <span>*</span></label>
                                <input type="text" id="name" name="name"
                                       value="{{ old('name', $section->name) }}" required
                                       class="sm-input @error('name') sm-input-error @enderror">
                                @error('name') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="capacity" class="sm-label">Capacity <span>*</span></label>
                                <input type="number" id="capacity" name="capacity"
                                       value="{{ old('capacity', $section->capacity) }}"
                                       min="1" max="500" required
                                       class="sm-input @error('capacity') sm-input-error @enderror">
                                @error('capacity')
                                    <p class="sm-error">{{ $message }}</p>
                                @else
                                    <p class="sm-hint">Maximum number of students.</p>
                                @enderror
                            </div>

                            <div class="sm-field sm-field-full">
                                <label for="class_teacher_id" class="sm-label">Class teacher</label>
                                <select id="class_teacher_id" name="class_teacher_id"
                                        class="sm-input @error('class_teacher_id') sm-input-error @enderror">
                                    <option value="">Not assigned yet</option>
                                    @foreach ($teachers as $teacher)
                                        @php
                                            $other = $taken->get($teacher->id);
                                            $takenElsewhere = $other && $other->id !== $section->id;
                                        @endphp
                                        <option value="{{ $teacher->id }}"
                                                @disabled($takenElsewhere)
                                                @selected(old('class_teacher_id', $section->class_teacher_id) == $teacher->id)>
                                            {{ $teacher->user?->name }} ({{ $teacher->staff_no }})
                                            @if ($takenElsewhere) &mdash; already class teacher of {{ $other->schoolClass?->name }} {{ $other->name }} @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('class_teacher_id')
                                    <p class="sm-error">{{ $message }}</p>
                                @else
                                    <p class="sm-hint">Writes the class teacher comment on report cards and can take this section's attendance.</p>
                                @enderror
                            </div>

                        </div>
                    </div>

                    <div class="sm-form-footer">
                        <a href="{{ route('classes.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                        <button type="submit" class="sm-btn">
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Update Section
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
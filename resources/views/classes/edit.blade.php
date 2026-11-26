<x-app-layout>
    @php
        $sectionRows = old('sections');

        if (!is_array($sectionRows)) {
            $sectionRows = $schoolClass->sections->map(function ($section) {
                return [
                    'id' => $section->id,
                    'name' => $section->name,
                    'capacity' => $section->capacity,
                    'class_teacher_id' => $section->class_teacher_id,
                    '_delete' => false,
                ];
            })->toArray();
        }

        $sectionRows = array_values($sectionRows);
        $nextSectionIndex = count($sectionRows);
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            {{-- Header --}}
            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Edit Class</h1>
                    <p class="sm-subtitle">
                        Update {{ $schoolClass->name }}, manage its sections,
                        capacities and class teachers.
                    </p>
                </div>

                <a href="{{ route('classes.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Classes
                </a>
            </div>

            <form method="POST"
                  action="{{ route('classes.update', $schoolClass) }}"
                  id="classEditForm"
                  class="space-y-5">

                @csrf
                @method('PUT')

                {{-- Class Information --}}
                <div class="sm-panel">

                    <div class="sm-panel-head">
                        <div>
                            <h2>Class Information</h2>
                            <p>Update the main class details.</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-field">
                            <label for="name" class="sm-label">
                                Class name <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="{{ old('name', $schoolClass->name) }}"
                                required
                                autofocus
                                class="sm-input @error('name') sm-input-error @enderror"
                                placeholder="e.g. Grade 1"
                            >

                            @error('name')
                                <p class="sm-error">{{ $message }}</p>
                            @else
                                <p class="sm-hint">
                                    Enter a unique class name, e.g. PP1, Grade 1 or Grade 2.
                                </p>
                            @enderror
                        </div>
                    </div>

                </div>

                {{-- Sections Management --}}
                <div class="sm-panel">

                    <div class="sm-panel-head">
                        <div>
                            <h2>Class Sections</h2>
                            <p>
                                Manage the streams or sections belonging to this class.
                            </p>
                        </div>

                        <button
                            type="button"
                            id="addSectionBtn"
                            class="sm-btn"
                        >
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                            </svg>
                            Add Section
                        </button>
                    </div>

                    <div class="sm-panel-body">

                        <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800">
                            <strong>Note:</strong>
                            You can add, rename and update sections here.
                            Sections containing students or timetable records cannot be deleted.
                        </div>

                        @error('sections')
                            <p class="sm-error mb-3">{{ $message }}</p>
                        @enderror

                        <div id="sectionsContainer" class="space-y-4">

                            @forelse($sectionRows as $index => $section)

                                @php
                                    $isDeleting = !empty($section['_delete']);
                                @endphp

                                <div
                                    class="section-row rounded-xl border border-gray-200 bg-white p-4"
                                    data-existing="{{ !empty($section['id']) ? '1' : '0' }}"
                                >

                                    <input
                                        type="hidden"
                                        name="sections[{{ $index }}][id]"
                                        value="{{ $section['id'] ?? '' }}"
                                    >

                                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <h3 class="text-sm font-semibold text-gray-800 section-heading">
                                                Section {{ $index + 1 }}
                                            </h3>

                                            <p class="text-xs text-gray-500">
                                                {{ !empty($section['id']) ? 'Existing section' : 'New section' }}
                                            </p>
                                        </div>

                                        @if(!empty($section['id']))
                                            <label class="flex cursor-pointer items-center gap-2 text-sm text-red-600">
                                                <input
                                                    type="checkbox"
                                                    name="sections[{{ $index }}][_delete]"
                                                    value="1"
                                                    {{ $isDeleting ? 'checked' : '' }}
                                                    class="rounded border-gray-300 text-red-600 focus:ring-red-500"
                                                >
                                                Remove section
                                            </label>
                                        @else
                                            <button
                                                type="button"
                                                class="remove-new-section text-sm font-medium text-red-600 hover:text-red-800"
                                            >
                                                Remove
                                            </button>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

                                        {{-- Section Name --}}
                                        <div class="sm-field">
                                            <label class="sm-label">
                                                Section name <span>*</span>
                                            </label>

                                            <input
                                                type="text"
                                                name="sections[{{ $index }}][name]"
                                                value="{{ old("sections.$index.name", $section['name'] ?? '') }}"
                                                class="sm-input @error("sections.$index.name") sm-input-error @enderror"
                                                placeholder="e.g. North, South, East"
                                            >

                                            @error("sections.$index.name")
                                                <p class="sm-error">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        {{-- Capacity --}}
                                        <div class="sm-field">
                                            <label class="sm-label">
                                                Learner capacity
                                            </label>

                                            <input
                                                type="number"
                                                name="sections[{{ $index }}][capacity]"
                                                value="{{ old("sections.$index.capacity", $section['capacity'] ?? '') }}"
                                                min="1"
                                                class="sm-input"
                                                placeholder="e.g. 40"
                                            >

                                            <p class="sm-hint">
                                                Maximum number of learners.
                                            </p>
                                        </div>

                                        {{-- Class Teacher --}}
                                        <div class="sm-field">
                                            <label class="sm-label">
                                                Class teacher
                                            </label>

                                            <select
                                                name="sections[{{ $index }}][class_teacher_id]"
                                                class="sm-input"
                                            >
                                                <option value="">Not assigned</option>

                                                @foreach($teachers as $teacher)
                                                    @php
                                                        $teacherName = $teacher->user?->name
                                                            ?? trim(
                                                                ($teacher->first_name ?? '') . ' ' .
                                                                ($teacher->last_name ?? '')
                                                            );

                                                        $teacherName = $teacherName ?: 'Teacher #' . $teacher->id;
                                                    @endphp

                                                    <option
                                                        value="{{ $teacher->id }}"
                                                        {{ (string) old("sections.$index.class_teacher_id", $section['class_teacher_id'] ?? '') === (string) $teacher->id ? 'selected' : '' }}
                                                    >
                                                        {{ $teacherName }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            <p class="sm-hint">
                                                Assign a teacher responsible for this section.
                                            </p>
                                        </div>

                                    </div>

                                    @error("sections.$index._delete")
                                        <p class="sm-error mt-3">{{ $message }}</p>
                                    @enderror

                                    @if($isDeleting)
                                        <p class="mt-3 text-sm text-red-600">
                                            This section is marked for removal. Uncheck the option to keep it.
                                        </p>
                                    @endif

                                </div>

                            @empty

                                <div id="emptySectionsMessage"
                                     class="rounded-lg border border-dashed border-gray-300 p-8 text-center">

                                    <p class="font-medium text-gray-700">
                                        No sections have been added yet.
                                    </p>

                                    <p class="mt-1 text-sm text-gray-500">
                                        Click Add Section to create the first section.
                                    </p>

                                </div>

                            @endforelse

                        </div>

                        {{-- General section validation errors --}}
                        @if($errors->has('sections.*.capacity') || $errors->has('sections.*.class_teacher_id'))
                            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                                Please check the section capacities and teacher assignments.
                            </div>
                        @endif

                    </div>

                    <div class="border-t border-gray-100 px-5 py-3 text-sm text-gray-500">
                        Total existing sections:
                        <strong>{{ $schoolClass->sections->count() }}</strong>
                    </div>

                </div>

                {{-- Form Footer --}}
                <div class="sm-form-footer">
                    <a href="{{ route('classes.index') }}" class="sm-btn sm-btn-outline">
                        Cancel
                    </a>

                    <button type="submit" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Save Class & Sections
                    </button>
                </div>

            </form>

        </div>
    </div>

    {{-- New Section Template --}}
    <template id="sectionTemplate">
        <div class="section-row rounded-xl border border-gray-200 bg-white p-4"
             data-existing="0">

            <input type="hidden" name="sections[__INDEX__][id]" value="">

            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-gray-800 section-heading">
                        New Section
                    </h3>
                    <p class="text-xs text-gray-500">New section</p>
                </div>

                <button
                    type="button"
                    class="remove-new-section text-sm font-medium text-red-600 hover:text-red-800"
                >
                    Remove
                </button>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

                <div class="sm-field">
                    <label class="sm-label">
                        Section name <span>*</span>
                    </label>

                    <input
                        type="text"
                        name="sections[__INDEX__][name]"
                        class="sm-input"
                        placeholder="e.g. North, South, East"
                    >
                </div>

                <div class="sm-field">
                    <label class="sm-label">Learner capacity</label>

                    <input
                        type="number"
                        name="sections[__INDEX__][capacity]"
                        min="1"
                        class="sm-input"
                        placeholder="e.g. 40"
                    >
                </div>

                <div class="sm-field">
                    <label class="sm-label">Class teacher</label>

                    <select
                        name="sections[__INDEX__][class_teacher_id]"
                        class="sm-input"
                    >
                        <option value="">Not assigned</option>

                        @foreach($teachers as $teacher)
                            @php
                                $teacherName = $teacher->user?->name
                                    ?? trim(
                                        ($teacher->first_name ?? '') . ' ' .
                                        ($teacher->last_name ?? '')
                                    );

                                $teacherName = $teacherName ?: 'Teacher #' . $teacher->id;
                            @endphp

                            <option value="{{ $teacher->id }}">
                                {{ $teacherName }}
                            </option>
                        @endforeach

                    </select>
                </div>

            </div>

        </div>
    </template>

    {{-- Add and Remove Sections --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const container = document.getElementById('sectionsContainer');
            const addButton = document.getElementById('addSectionBtn');
            const template = document.getElementById('sectionTemplate');

            let sectionIndex = {{ $nextSectionIndex }};

            function updateSectionNumbers() {
                const rows = container.querySelectorAll('.section-row');

                rows.forEach((row, index) => {
                    const heading = row.querySelector('.section-heading');

                    if (heading) {
                        heading.textContent = 'Section ' + (index + 1);
                    }
                });

                const emptyMessage = document.getElementById('emptySectionsMessage');

                if (emptyMessage) {
                    emptyMessage.style.display = rows.length ? 'none' : 'block';
                }
            }

            addButton.addEventListener('click', function () {

                const html = template.innerHTML.replace(
                    /__INDEX__/g,
                    sectionIndex
                );

                container.insertAdjacentHTML('beforeend', html);

                sectionIndex++;

                updateSectionNumbers();
            });

            container.addEventListener('click', function (event) {

                const removeButton = event.target.closest('.remove-new-section');

                if (!removeButton) {
                    return;
                }

                const row = removeButton.closest('.section-row');

                if (row && row.dataset.existing === '0') {
                    row.remove();
                    updateSectionNumbers();
                }
            });

            updateSectionNumbers();

        });
    </script>

</x-app-layout>

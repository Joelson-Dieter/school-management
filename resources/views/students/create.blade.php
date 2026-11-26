<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            {{-- Header --}}
            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Add Student</h1>
                    <p class="sm-subtitle">Enter the student's details and assign them to a class.</p>
                </div>
                <a href="{{ route('students.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Students
                </a>
            </div>

            {{-- No sections warning --}}
            @if ($sections->isEmpty())
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        No classes or sections exist yet. Create at least one section before adding students.
                    </div>
                </div>
            @endif

            {{-- Validation errors summary --}}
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

            <form method="POST" action="{{ route('students.store') }}" class="sm-panel">
                @csrf

                <div class="sm-panel-head">
                    <div class="sm-panel-head-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div>
                        <h2>Student Information</h2>
                        <p>Fields marked with * are required.</p>
                    </div>
                </div>

                <div class="sm-panel-body">
                    <div class="sm-form-grid">

                        {{-- Personal details --}}
                        <div class="sm-section-title first">Personal Details</div>

                        <div class="sm-field">
                            <label for="first_name" class="sm-label">First name <span>*</span></label>
                            <input type="text" id="first_name" name="first_name" value="{{ old('first_name') }}"
                                   placeholder="e.g. Amina" required
                                   class="sm-input @error('first_name') sm-input-error @enderror">
                            @error('first_name') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="last_name" class="sm-label">Last name <span>*</span></label>
                            <input type="text" id="last_name" name="last_name" value="{{ old('last_name') }}"
                                   placeholder="e.g. Hassan" required
                                   class="sm-input @error('last_name') sm-input-error @enderror">
                            @error('last_name') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="gender" class="sm-label">Gender <span>*</span></label>
                            <select id="gender" name="gender" required
                                    class="sm-input @error('gender') sm-input-error @enderror">
                                <option value="">Select gender</option>
                                <option value="male" @selected(old('gender') === 'male')>Male</option>
                                <option value="female" @selected(old('gender') === 'female')>Female</option>
                            </select>
                            @error('gender') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="date_of_birth" class="sm-label">Date of birth <span>*</span></label>
                            <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth') }}"
                                   max="{{ now()->subDay()->format('Y-m-d') }}" required
                                   class="sm-input @error('date_of_birth') sm-input-error @enderror">
                            @error('date_of_birth') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field sm-field-half">
                            <label for="address" class="sm-label">Home address</label>
                            <input type="text" id="address" name="address" value="{{ old('address') }}"
                                   placeholder="Street, town / city"
                                   class="sm-input @error('address') sm-input-error @enderror">
                            @error('address') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        {{-- Academic details --}}
                        <div class="sm-section-title">Academic Details</div>

                        <div class="sm-field">
                            <label for="admission_no" class="sm-label">Admission number <span>*</span></label>
                            <input type="text" id="admission_no" name="admission_no" value="{{ old('admission_no') }}"
                                   placeholder="e.g. ADM-2026-001" required
                                   class="sm-input @error('admission_no') sm-input-error @enderror">
                            @error('admission_no')
                                <p class="sm-error">{{ $message }}</p>
                            @else
                                <p class="sm-hint">Must be unique for each student.</p>
                            @enderror
                        </div>

                        <div class="sm-field">
                            <label for="section_id" class="sm-label">Class and section <span>*</span></label>
                            <select id="section_id" name="section_id" required
                                    class="sm-input @error('section_id') sm-input-error @enderror">
                                <option value="">Select class</option>
                                @foreach ($sections as $section)
                                    <option value="{{ $section->id }}" @selected(old('section_id') == $section->id)>
                                        {{ $section->schoolClass->name }} - {{ $section->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('section_id') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="status" class="sm-label">Status</label>
                            <select id="status" name="status"
                                    class="sm-input @error('status') sm-input-error @enderror">
                                @foreach (['active', 'graduated', 'transferred', 'suspended'] as $status)
                                    <option value="{{ $status }}" @selected(old('status', 'active') === $status)>
                                        {{ ucfirst($status) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('status') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        {{-- Guardian details --}}
                        <div class="sm-section-title">Parent / Guardian</div>

                        <div class="sm-field sm-field-half">
                            <label for="guardian_name" class="sm-label">Guardian full name <span>*</span></label>
                            <input type="text" id="guardian_name" name="guardian_name" value="{{ old('guardian_name') }}"
                                   placeholder="e.g. Fatuma Hassan" required
                                   class="sm-input @error('guardian_name') sm-input-error @enderror">
                            @error('guardian_name') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="guardian_phone" class="sm-label">Guardian phone <span>*</span></label>
                            <input type="tel" id="guardian_phone" name="guardian_phone" value="{{ old('guardian_phone') }}"
                                   placeholder="e.g. 0712 345 678" required
                                   class="sm-input @error('guardian_phone') sm-input-error @enderror">
                            @error('guardian_phone') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                    </div>
                </div>

                <div class="sm-form-footer">
                    <a href="{{ route('students.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                    <button type="submit" class="sm-btn" @disabled($sections->isEmpty())>
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Save Student
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
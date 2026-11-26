<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Edit Teacher</h1>
                    <p class="sm-subtitle">
                        Update the details for {{ $teacher->user?->name }} ({{ $teacher->staff_no }}).
                    </p>
                </div>
                <a href="{{ route('teachers.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Teachers
                </a>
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

            <form method="POST" action="{{ route('teachers.update', $teacher) }}" class="sm-panel">
                @csrf
                @method('PUT')

                <div class="sm-panel-head">
                    <div class="sm-panel-head-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15H9v-2.8l8.6-8.6z" />
                        </svg>
                    </div>
                    <div>
                        <h2>Teacher Information</h2>
                        <p>Fields marked with * are required.</p>
                    </div>
                </div>

                <div class="sm-panel-body">
                    <div class="sm-form-grid">

                        {{-- Account --}}
                        <div class="sm-section-title first">Login Account</div>

                        <div class="sm-field">
                            <label for="name" class="sm-label">Full name <span>*</span></label>
                            <input type="text" id="name" name="name"
                                   value="{{ old('name', $teacher->user?->name) }}" required
                                   class="sm-input @error('name') sm-input-error @enderror">
                            @error('name') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="email" class="sm-label">Email address <span>*</span></label>
                            <input type="email" id="email" name="email"
                                   value="{{ old('email', $teacher->user?->email) }}" required
                                   class="sm-input @error('email') sm-input-error @enderror">
                            @error('email') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="password" class="sm-label">New password</label>
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                   placeholder="Leave blank to keep current"
                                   class="sm-input @error('password') sm-input-error @enderror">
                            @error('password')
                                <p class="sm-error">{{ $message }}</p>
                            @else
                                <p class="sm-hint">Only fill this in to change the password.</p>
                            @enderror
                        </div>

                        {{-- Personal --}}
                        <div class="sm-section-title">Personal Details</div>

                        <div class="sm-field">
                            <label for="gender" class="sm-label">Gender <span>*</span></label>
                            <select id="gender" name="gender" required
                                    class="sm-input @error('gender') sm-input-error @enderror">
                                <option value="male" @selected(old('gender', $teacher->gender) === 'male')>Male</option>
                                <option value="female" @selected(old('gender', $teacher->gender) === 'female')>Female</option>
                            </select>
                            @error('gender') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="phone" class="sm-label">Phone number <span>*</span></label>
                            <input type="tel" id="phone" name="phone"
                                   value="{{ old('phone', $teacher->phone) }}" required
                                   class="sm-input @error('phone') sm-input-error @enderror">
                            @error('phone') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="address" class="sm-label">Home address</label>
                            <input type="text" id="address" name="address"
                                   value="{{ old('address', $teacher->address) }}"
                                   placeholder="Street, town / city"
                                   class="sm-input @error('address') sm-input-error @enderror">
                            @error('address') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        {{-- Professional --}}
                        <div class="sm-section-title">Professional Details</div>

                        <div class="sm-field">
                            <label for="staff_no" class="sm-label">Staff number <span>*</span></label>
                            <input type="text" id="staff_no" name="staff_no"
                                   value="{{ old('staff_no', $teacher->staff_no) }}" required
                                   class="sm-input @error('staff_no') sm-input-error @enderror">
                            @error('staff_no')
                                <p class="sm-error">{{ $message }}</p>
                            @else
                                <p class="sm-hint">Must be unique for each teacher.</p>
                            @enderror
                        </div>

                        <div class="sm-field">
                            <label for="hire_date" class="sm-label">Date hired</label>
                            <input type="date" id="hire_date" name="hire_date"
                                   value="{{ old('hire_date', $teacher->hire_date?->format('Y-m-d')) }}"
                                   max="{{ now()->format('Y-m-d') }}"
                                   class="sm-input @error('hire_date') sm-input-error @enderror">
                            @error('hire_date') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field">
                            <label for="status" class="sm-label">Status <span>*</span></label>
                            <select id="status" name="status" required
                                    class="sm-input @error('status') sm-input-error @enderror">
                                @foreach (['active' => 'Active', 'on_leave' => 'On leave', 'resigned' => 'Resigned'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $teacher->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field sm-field-wide">
                            <label for="qualification" class="sm-label">Qualification</label>
                            <input type="text" id="qualification" name="qualification"
                                   value="{{ old('qualification', $teacher->qualification) }}"
                                   placeholder="e.g. B.Ed Mathematics, University of Nairobi"
                                   class="sm-input @error('qualification') sm-input-error @enderror">
                            @error('qualification') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                    </div>
                </div>

                <div class="sm-form-footer">
                    <a href="{{ route('teachers.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                    <button type="submit" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Update Teacher
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
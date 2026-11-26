<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            {{-- Header --}}
            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Student Profile</h1>
                    <p class="sm-subtitle">View the full record for {{ $student->full_name }}.</p>
                </div>

                <div class="sm-header-actions">
                    <a href="{{ route('students.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </a>
                    <a href="{{ route('students.edit', $student) }}" class="sm-btn">Edit</a>
                    <form method="POST" action="{{ route('students.destroy', $student) }}"
                          onsubmit="return confirm('Delete {{ addslashes($student->full_name) }}? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sm-btn sm-btn-outline">Delete</button>
                    </form>
                </div>
            </div>

            <div class="sm-panel">

                {{-- Profile banner --}}
                <div class="sm-profile">
                    <div class="sm-profile-avatar">
                        {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                    </div>
                    <div>
                        <h2>{{ $student->full_name }}</h2>
                        <p>
                            {{ $student->admission_no }}
                            &middot;
                            {{ $student->section?->schoolClass?->name }} - {{ $student->section?->name }}
                        </p>
                        <span class="sm-badge sm-badge-light">{{ ucfirst($student->status) }}</span>
                    </div>
                </div>

                {{-- Details --}}
                <div class="sm-panel-body">
                    <div class="sm-detail-grid">

                        <div class="sm-detail-section first">Personal Details</div>

                        <div>
                            <p class="sm-detail-label">First name</p>
                            <p class="sm-detail-value">{{ $student->first_name }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Last name</p>
                            <p class="sm-detail-value">{{ $student->last_name }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Gender</p>
                            <p class="sm-detail-value">{{ ucfirst($student->gender) }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Date of birth</p>
                            <p class="sm-detail-value">{{ $student->date_of_birth?->format('d M Y') }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Age</p>
                            <p class="sm-detail-value">{{ $student->date_of_birth?->age }} years</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Home address</p>
                            <p class="sm-detail-value">{{ $student->address ?: 'Not provided' }}</p>
                        </div>

                        <div class="sm-detail-section">Academic Details</div>

                        <div>
                            <p class="sm-detail-label">Admission number</p>
                            <p class="sm-detail-value">{{ $student->admission_no }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Class</p>
                            <p class="sm-detail-value">{{ $student->section?->schoolClass?->name }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Section</p>
                            <p class="sm-detail-value">{{ $student->section?->name }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Status</p>
                            <p class="sm-detail-value">{{ ucfirst($student->status) }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Enrolled on</p>
                            <p class="sm-detail-value">{{ $student->created_at?->format('d M Y') }}</p>
                        </div>

                        <div class="sm-detail-section">Parent / Guardian</div>

                        <div>
                            <p class="sm-detail-label">Guardian name</p>
                            <p class="sm-detail-value">{{ $student->guardian_name }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Guardian phone</p>
                            <p class="sm-detail-value">
                                <a href="tel:{{ $student->guardian_phone }}"
                                   style="color: var(--sm-primary); font-weight: 600; text-decoration: none;">
                                    {{ $student->guardian_phone }}
                                </a>
                            </p>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
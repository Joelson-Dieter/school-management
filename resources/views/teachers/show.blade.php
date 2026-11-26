<x-app-layout>
    @php
        $name = $teacher->user?->name ?? 'Unknown';
        $initials = strtoupper(
            collect(explode(' ', trim($name)))->filter()->take(2)
                ->map(fn ($w) => mb_substr($w, 0, 1))->implode('')
        );
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Teacher Profile</h1>
                    <p class="sm-subtitle">View the full record for {{ $name }}.</p>
                </div>

                <div class="sm-header-actions">
                    <a href="{{ route('teachers.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </a>
                    <a href="{{ route('teachers.edit', $teacher) }}" class="sm-btn">Edit</a>
                    <form method="POST" action="{{ route('teachers.destroy', $teacher) }}"
                          onsubmit="return confirm('Delete {{ addslashes($name) }} and their login account? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sm-btn sm-btn-outline">Delete</button>
                    </form>
                </div>
            </div>

            <div class="sm-panel">

                <div class="sm-profile">
                    <div class="sm-profile-avatar">{{ $initials }}</div>
                    <div>
                        <h2>{{ $name }}</h2>
                        <p>{{ $teacher->staff_no }} &middot; {{ $teacher->user?->email }}</p>
                        <span class="sm-badge sm-badge-light">
                            {{ ucfirst(str_replace('_', ' ', $teacher->status)) }}
                        </span>
                    </div>
                </div>

                <div class="sm-panel-body">
                    <div class="sm-detail-grid">

                        <div class="sm-detail-section first">Login Account</div>

                        <div>
                            <p class="sm-detail-label">Full name</p>
                            <p class="sm-detail-value">{{ $name }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Email address</p>
                            <p class="sm-detail-value">{{ $teacher->user?->email }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Role</p>
                            <p class="sm-detail-value">Teacher</p>
                        </div>

                        <div class="sm-detail-section">Personal Details</div>

                        <div>
                            <p class="sm-detail-label">Gender</p>
                            <p class="sm-detail-value">{{ ucfirst($teacher->gender ?? '') ?: 'Not provided' }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Phone</p>
                            <p class="sm-detail-value">
                                @if ($teacher->phone)
                                    <a href="tel:{{ $teacher->phone }}"
                                       style="color: var(--sm-primary); font-weight: 600; text-decoration: none;">
                                        {{ $teacher->phone }}
                                    </a>
                                @else
                                    Not provided
                                @endif
                            </p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Home address</p>
                            <p class="sm-detail-value">{{ $teacher->address ?: 'Not provided' }}</p>
                        </div>

                        <div class="sm-detail-section">Professional Details</div>

                        <div>
                            <p class="sm-detail-label">Staff number</p>
                            <p class="sm-detail-value">{{ $teacher->staff_no }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Date hired</p>
                            <p class="sm-detail-value">{{ $teacher->hire_date?->format('d M Y') ?? 'Not provided' }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Years of service</p>
                            <p class="sm-detail-value">
                                {{ $teacher->hire_date ? $teacher->hire_date->age . ' ' . ($teacher->hire_date->age === 1 ? 'year' : 'years') : '—' }}
                            </p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Status</p>
                            <p class="sm-detail-value">{{ ucfirst(str_replace('_', ' ', $teacher->status)) }}</p>
                        </div>
                        <div class="sm-detail-wide">
                            <p class="sm-detail-label">Qualification</p>
                            <p class="sm-detail-value">{{ $teacher->qualification ?: 'Not provided' }}</p>
                        </div>

                        <div>
                            <p class="sm-detail-label">Record created</p>
                            <p class="sm-detail-value">{{ $teacher->created_at?->format('d M Y') }}</p>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
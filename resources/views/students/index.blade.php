<x-app-layout>
 <div class="sm-page">
        <div class="sm-wrap">

            {{-- Header --}}
            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Students</h1>
                    <p class="sm-subtitle">Manage enrolment, classes and student records.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('learners.import') }}" class="sm-btn sm-btn-outline">Import CSV</a>
                    <a href="{{ route('alumni.index') }}" class="sm-btn sm-btn-outline">Alumni &amp; Records</a>
                    <a href="{{ route('students.create') }}" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        Add Student
                    </a>
                </div>
            </div>

            {{-- Success message --}}
            @if (session('success'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    {{ session('success') }}
                </div>
            @endif
                        @if (session('error'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    {{ session('error') }}
                </div>
            @endif

            {{-- Stat cards (horizontal row) --}}
            <div class="sm-stats">
                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Total Students</p>
                        <p class="sm-stat-value">{{ number_format($stats['total']) }}</p>
                    </div>
                    <div class="sm-stat-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 1a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                </div>

                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Active</p>
                        <p class="sm-stat-value">{{ number_format($stats['active']) }}</p>
                    </div>
                    <div class="sm-stat-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>

                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Male</p>
                        <p class="sm-stat-value">{{ number_format($stats['male']) }}</p>
                    </div>
                    <div class="sm-stat-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                </div>

                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Female</p>
                        <p class="sm-stat-value">{{ number_format($stats['female']) }}</p>
                    </div>
                    <div class="sm-stat-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Filters --}}
            <form method="GET" action="{{ route('students.index') }}" class="sm-panel">
                <div class="sm-filters">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search by name or admission number..." class="sm-input">

                    <select name="section_id" class="sm-input">
                        <option value="">All classes</option>
                        @foreach ($sections as $section)
                            <option value="{{ $section->id }}" @selected(request('section_id') == $section->id)>
                                {{ $section->schoolClass->name }} - {{ $section->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="status" class="sm-input">
                        <option value="">All statuses</option>
                        @foreach (['active', 'graduated', 'transferred', 'suspended'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['search', 'section_id', 'status']))
                            <a href="{{ route('students.index') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Table --}}
            <div class="sm-panel" style="overflow: hidden;">
                <div class="sm-table-wrap">
                    <table class="sm-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Admission No</th>
                                <th>Class</th>
                                <th>Guardian</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($students as $student)
                                <tr>
                                    <td>
                                        <div class="sm-student">
                                            <div class="sm-avatar">
                                                {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <a href="{{ route('students.show', $student) }}" class="sm-name" style="text-decoration: none;">{{ $student->full_name }}</a>
                                                <div class="sm-meta">
                                                    {{ ucfirst($student->gender) }} &middot; {{ $student->date_of_birth?->format('d M Y') }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><strong>{{ $student->admission_no }}</strong></td>
                                    <td>{{ $student->section?->schoolClass?->name }} - {{ $student->section?->name }}</td>
                                    <td>
                                        <div>{{ $student->guardian_name }}</div>
                                        <div class="sm-meta">{{ $student->guardian_phone }}</div>
                                    </td>
                                    <td>
                                        <span class="sm-badge sm-badge-{{ $student->status }}">{{ ucfirst($student->status) }}</span>
                                    </td>
                                    <td>
                                        <div class="sm-actions">
                                            <a href="{{ route('students.edit', $student) }}" class="sm-btn sm-btn-sm">Edit</a>
                                            <form method="POST" action="{{ route('students.destroy', $student) }}"
                                                  onsubmit="return confirm('Delete {{ addslashes($student->full_name) }}? This cannot be undone.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="sm-empty">
                                            <div class="sm-empty-icon">
                                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 1a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </div>
                                            <h3>No students found</h3>
                                            <p>Try changing your filters, or add your first student.</p>
                                            <a href="{{ route('students.create') }}" class="sm-btn">Add Student</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($students->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $students->firstItem() }}</strong> to
                            <strong>{{ $students->lastItem() }}</strong> of
                            <strong>{{ $students->total() }}</strong> students
                        </p>

                        @if ($students->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $students->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $students->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $students->currentPage() }} of {{ $students->lastPage() }}</span>
                                <a href="{{ $students->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $students->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
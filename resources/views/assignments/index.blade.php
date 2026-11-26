<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Teacher Assignments</h1>
                    <p class="sm-subtitle">Who teaches which learning area, in which grade and section.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('subjects.index') }}" class="sm-btn sm-btn-outline">Learning Areas</a>
                    <a href="{{ route('assignments.create') }}" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        Assign Teacher
                    </a>
                </div>
            </div>

            @if (session('success'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Teachers Assigned</p>
                    <p class="sm-stat-value">{{ number_format($stats['teachers']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Assignments</p>
                    <p class="sm-stat-value">{{ number_format($stats['assignments']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Learning Areas</p>
                    <p class="sm-stat-value">{{ number_format($stats['subjects']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Without a Teacher</p>
                    <p class="sm-stat-value">{{ number_format($stats['unstaffed']) }}</p>
                </div></div>
            </div>

            {{-- Workload --}}
            @if ($workload->isNotEmpty())
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Teacher Workload</h2>
                            <p>Approximate lessons per week. "All sections" counts once for every section of the grade.</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-chips">
                            @foreach ($workload as $row)
                                <a href="{{ route('assignments.index', ['teacher_id' => $row['teacher']->id]) }}" class="sm-chip">
                                    {{ $row['teacher']->user?->name }}
                                    <small>{{ $row['count'] }} {{ $row['count'] === 1 ? 'assignment' : 'assignments' }} &middot; {{ $row['lessons'] }} lessons/wk</small>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            {{-- Filters --}}
            <form method="GET" action="{{ route('assignments.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.5fr 1fr auto;">
                    <select name="teacher_id" class="sm-input">
                        <option value="">All teachers</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected(request('teacher_id') == $teacher->id)>
                                {{ $teacher->user?->name }} ({{ $teacher->staff_no }})
                            </option>
                        @endforeach
                    </select>

                    <select name="school_class_id" class="sm-input">
                        <option value="">All grades</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected(request('school_class_id') == $class->id)>
                                {{ $class->name }}
                            </option>
                        @endforeach
                    </select>

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['teacher_id', 'school_class_id']))
                            <a href="{{ route('assignments.index') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table">
                        <thead>
                            <tr>
                                <th>Teacher</th>
                                <th>Learning Area</th>
                                <th>Grade</th>
                                <th>Section</th>
                                <th>Lessons / Week</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($assignments as $a)
                                <tr>
                                    <td>
                                        <div class="sm-name">{{ $a->teacher?->user?->name }}</div>
                                        <div class="sm-meta">{{ $a->teacher?->staff_no }}</div>
                                    </td>
                                    <td>
                                        <a href="{{ route('subjects.show', $a->subject) }}" class="sm-name"
                                           style="text-decoration: none;">{{ $a->subject->name }}</a>
                                        <div class="sm-meta">{{ $a->subject->level_short }}</div>
                                    </td>
                                    <td>{{ $a->schoolClass?->name }}</td>
                                    <td>{{ $a->section?->name ?? 'All sections' }}</td>
                                    <td>{{ $a->subject->lessons_per_week }}</td>
                                    <td>
                                        <div class="sm-actions">
                                            <form method="POST" action="{{ route('assignments.destroy', $a) }}"
                                                  onsubmit="return confirm('Remove this assignment?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Remove</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="sm-empty">
                                            <h3>No assignments yet</h3>
                                            <p>Assign teachers to the learning areas they teach.</p>
                                            <a href="{{ route('assignments.create') }}" class="sm-btn">Assign Teacher</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($assignments->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $assignments->firstItem() }}</strong> to
                            <strong>{{ $assignments->lastItem() }}</strong> of
                            <strong>{{ $assignments->total() }}</strong> assignments
                        </p>
                        @if ($assignments->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $assignments->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $assignments->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $assignments->currentPage() }} of {{ $assignments->lastPage() }}</span>
                                <a href="{{ $assignments->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $assignments->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
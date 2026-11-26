<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            {{-- Header --}}
            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Teachers</h1>
                    <p class="sm-subtitle">Manage teaching staff, their profiles and login accounts.</p>
                </div>
                <a href="{{ route('teachers.create') }}" class="sm-btn">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                    </svg>
                    Add Teacher
                </a>
            </div>

            @if (session('success'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            {{-- Stat cards --}}
            <div class="sm-stats">
                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Total Teachers</p>
                        <p class="sm-stat-value">{{ number_format($stats['total']) }}</p>
                    </div>
                </div>
                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Active</p>
                        <p class="sm-stat-value">{{ number_format($stats['active']) }}</p>
                    </div>
                </div>
                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">On Leave</p>
                        <p class="sm-stat-value">{{ number_format($stats['on_leave']) }}</p>
                    </div>
                </div>
                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Resigned</p>
                        <p class="sm-stat-value">{{ number_format($stats['resigned']) }}</p>
                    </div>
                </div>
            </div>

            {{-- Filters --}}
            <form method="GET" action="{{ route('teachers.index') }}" class="sm-panel">
                <div class="sm-filters">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search by name, email, staff no or phone..." class="sm-input">

                    <select name="gender" class="sm-input">
                        <option value="">All genders</option>
                        <option value="male" @selected(request('gender') === 'male')>Male</option>
                        <option value="female" @selected(request('gender') === 'female')>Female</option>
                    </select>

                    <select name="status" class="sm-input">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="on_leave" @selected(request('status') === 'on_leave')>On leave</option>
                        <option value="resigned" @selected(request('status') === 'resigned')>Resigned</option>
                    </select>

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['search', 'gender', 'status']))
                            <a href="{{ route('teachers.index') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Table --}}
            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table">
                        <thead>
                            <tr>
                                <th>Teacher</th>
                                <th>Staff No</th>
                                <th>Contact</th>
                                <th>Qualification</th>
                                <th>Hired</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($teachers as $teacher)
                                @php
                                    $name = $teacher->user?->name ?? 'Unknown';
                                    $initials = strtoupper(
                                        collect(explode(' ', trim($name)))->filter()->take(2)
                                            ->map(fn ($w) => mb_substr($w, 0, 1))->implode('')
                                    );
                                    $badge = match ($teacher->status) {
                                        'active'   => 'sm-badge-active',
                                        'on_leave' => 'sm-badge-transferred',
                                        default    => 'sm-badge-suspended',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div class="sm-student">
                                            <div class="sm-avatar">{{ $initials }}</div>
                                            <div>
                                                <a href="{{ route('teachers.show', $teacher) }}" class="sm-name"
                                                   style="text-decoration: none;">{{ $name }}</a>
                                                <div class="sm-meta">{{ $teacher->user?->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><strong>{{ $teacher->staff_no }}</strong></td>
                                    <td>
                                        <div>{{ $teacher->phone }}</div>
                                        <div class="sm-meta">{{ ucfirst($teacher->gender ?? '') }}</div>
                                    </td>
                                    <td>{{ $teacher->qualification ?: '—' }}</td>
                                    <td>{{ $teacher->hire_date?->format('d M Y') ?? '—' }}</td>
                                    <td>
                                        <span class="sm-badge {{ $badge }}">
                                            {{ ucfirst(str_replace('_', ' ', $teacher->status)) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="sm-actions">
                                            <a href="{{ route('teachers.show', $teacher) }}"
                                               class="sm-btn sm-btn-sm sm-btn-outline">View</a>
                                            <a href="{{ route('teachers.edit', $teacher) }}" class="sm-btn sm-btn-sm">Edit</a>
                                            <form method="POST" action="{{ route('teachers.destroy', $teacher) }}"
                                                  onsubmit="return confirm('Delete {{ addslashes($name) }} and their login account? This cannot be undone.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <div class="sm-empty">
                                            <div class="sm-empty-icon">
                                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                </svg>
                                            </div>
                                            <h3>No teachers found</h3>
                                            <p>Try changing your filters, or add your first teacher.</p>
                                            <a href="{{ route('teachers.create') }}" class="sm-btn">Add Teacher</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($teachers->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $teachers->firstItem() }}</strong> to
                            <strong>{{ $teachers->lastItem() }}</strong> of
                            <strong>{{ $teachers->total() }}</strong> teachers
                        </p>

                        @if ($teachers->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $teachers->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $teachers->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $teachers->currentPage() }} of {{ $teachers->lastPage() }}</span>
                                <a href="{{ $teachers->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $teachers->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
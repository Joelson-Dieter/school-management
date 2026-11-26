<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Learning Areas</h1>
                    <p class="sm-subtitle">CBC learning areas with their strands and sub-strands, by level.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('assignments.index') }}" class="sm-btn sm-btn-outline">Teacher Assignments</a>
                    <a href="{{ route('subjects.create', ['level' => request('level')]) }}" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        Add Learning Area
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
                    <p class="sm-stat-label">Learning Areas</p>
                    <p class="sm-stat-value">{{ number_format($stats['subjects']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Strands</p>
                    <p class="sm-stat-value">{{ number_format($stats['strands']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Sub-strands</p>
                    <p class="sm-stat-value">{{ number_format($stats['sub_strands']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Without a Teacher</p>
                    <p class="sm-stat-value">{{ number_format($stats['unstaffed']) }}</p>
                </div></div>
            </div>

            {{-- Level tabs --}}
            <div class="sm-tabs">
                <a href="{{ route('subjects.index') }}"
                   class="sm-tab {{ request('level') ? '' : 'is-active' }}">
                    All levels <small>{{ $levelCounts->sum() }}</small>
                </a>
                @foreach (\App\Support\Cbc::SHORT_LEVELS as $key => $label)
                    <a href="{{ route('subjects.index', ['level' => $key]) }}"
                       class="sm-tab {{ request('level') === $key ? 'is-active' : '' }}">
                        {{ $label }} <small>{{ $levelCounts[$key] ?? 0 }}</small>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('subjects.index') }}" class="sm-panel">
                @if (request('level'))
                    <input type="hidden" name="level" value="{{ request('level') }}">
                @endif
                <div class="sm-filters" style="grid-template-columns: 1fr auto;">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search by learning area name or code..." class="sm-input">
                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Search</button>
                        @if (request('search'))
                            <a href="{{ route('subjects.index', array_filter(['level' => request('level')])) }}"
                               class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table">
                        <thead>
                            <tr>
                                <th>Learning Area</th>
                                <th>Level</th>
                                <th>Type</th>
                                <th>Lessons / Week</th>
                                <th>Strands</th>
                                <th>Teachers</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($subjects as $subject)
                                <tr>
                                    <td>
                                        <a href="{{ route('subjects.show', $subject) }}" class="sm-name"
                                           style="text-decoration: none;">{{ $subject->name }}</a>
                                        <div class="sm-meta">{{ $subject->code }}</div>
                                    </td>
                                    <td>{{ $subject->level_short }}</td>
                                    <td>
                                        @if ($subject->level === 'senior')
                                            <span class="sm-badge sm-badge-graduated">{{ $subject->pathway_label ?? 'All pathways' }}</span>
                                        @else
                                            <span class="sm-badge {{ $subject->is_core ? 'sm-badge-active' : 'sm-badge-transferred' }}">
                                                {{ $subject->is_core ? 'Core' : 'Optional' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>{{ $subject->lessons_per_week }}</td>
                                    <td>{{ $subject->strands_count }}</td>
                                    <td>
                                        @if ($subject->assignments_count)
                                            {{ $subject->assignments_count }}
                                        @else
                                            <span class="sm-meta">None</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="sm-actions">
                                            <a href="{{ route('subjects.show', $subject) }}"
                                               class="sm-btn sm-btn-sm sm-btn-outline">Open</a>
                                            <a href="{{ route('subjects.edit', $subject) }}" class="sm-btn sm-btn-sm">Edit</a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <div class="sm-empty">
                                            <div class="sm-empty-icon">
                                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5c1.7 0 3.3.5 4.5 1.25v13C19.8 18.5 18.2 18 16.5 18c-1.7 0-3.3.5-4.5 1.25" />
                                                </svg>
                                            </div>
                                            <h3>No learning areas found</h3>
                                            <p>Add one, or run the starter seeder to load the CBC learning areas.</p>
                                            <a href="{{ route('subjects.create') }}" class="sm-btn">Add Learning Area</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
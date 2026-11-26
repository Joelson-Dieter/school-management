<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            {{-- Header --}}
            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Classes &amp; Sections</h1>
                    <p class="sm-subtitle">Organise the school into classes and the sections inside them.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('sections.create') }}" class="sm-btn sm-btn-outline">Add Section</a>
                    <a href="{{ route('classes.create') }}" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        Add Class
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

            @if (session('error'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            {{-- Stat cards --}}
            <div class="sm-stats">
                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Classes</p>
                        <p class="sm-stat-value">{{ number_format($stats['classes']) }}</p>
                    </div>
                </div>
                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Sections</p>
                        <p class="sm-stat-value">{{ number_format($stats['sections']) }}</p>
                    </div>
                </div>
                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Students</p>
                        <p class="sm-stat-value">{{ number_format($stats['students']) }}</p>
                    </div>
                </div>
                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Total Capacity</p>
                        <p class="sm-stat-value">{{ number_format($stats['capacity']) }}</p>
                    </div>
                </div>
            </div>

            {{-- Table --}}
            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table">
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Sections (students / capacity)</th>
                                <th>Students</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($classes as $class)
                                <tr>
                                    <td>
                                        <div class="sm-name">{{ $class->name }}</div>
                                        <div class="sm-meta">
                                            {{ $class->sections_count }}
                                            {{ $class->sections_count === 1 ? 'section' : 'sections' }}
                                        </div>
                                    </td>
                                    <td>
                                        @if ($class->sections->isEmpty())
                                            <span class="sm-meta">No sections yet</span>
                                        @else
                                            <div class="sm-chips">
                                                @foreach ($class->sections as $section)
                                                    <a href="{{ route('sections.edit', $section) }}" class="sm-chip"
                                                       title="Edit section {{ $section->name }}">
                                                        {{ $section->name }}
                                                        <small>{{ $section->students_count }}/{{ $section->capacity }}</small>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td><strong>{{ $class->sections->sum('students_count') }}</strong></td>
                                    <td>
                                        <div class="sm-actions">
                                            <a href="{{ route('sections.create', ['class' => $class->id]) }}"
                                               class="sm-btn sm-btn-sm sm-btn-outline">Add Section</a>
                                            <a href="{{ route('classes.edit', $class) }}" class="sm-btn sm-btn-sm">Edit</a>
                                            <form method="POST" action="{{ route('classes.destroy', $class) }}"
                                                  onsubmit="return confirm('Delete {{ addslashes($class->name) }} and all its sections? This cannot be undone.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="sm-empty">
                                            <div class="sm-empty-icon">
                                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0v6m-7-8.5V17l7 3 7-3v-5.5" />
                                                </svg>
                                            </div>
                                            <h3>No classes yet</h3>
                                            <p>Create your first class, then add sections to it.</p>
                                            <a href="{{ route('classes.create') }}" class="sm-btn">Add Class</a>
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
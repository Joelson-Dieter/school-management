<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">CBC Assessment</h1>
                    <p class="sm-subtitle">Record learner performance against strands and sub-strands.</p>
                </div>
                <a href="{{ route('assessments.create') }}" class="sm-btn">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                    </svg>
                    New Assessment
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

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Assessments</p>
                    <p class="sm-stat-value">{{ number_format($stats['total']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Formative</p>
                    <p class="sm-stat-value">{{ number_format($stats['formative']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Summative</p>
                    <p class="sm-stat-value">{{ number_format($stats['summative']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Learners Assessed</p>
                    <p class="sm-stat-value">{{ number_format($stats['learners']) }}</p>
                </div></div>
            </div>

            <form method="GET" action="{{ route('assessments.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.5fr 1fr 1fr auto;">
                    <select name="school_class_id" class="sm-input">
                        <option value="">All grades</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected(request('school_class_id') == $class->id)>
                                {{ $class->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="type" class="sm-input">
                        <option value="">All types</option>
                        @foreach (\App\Models\Assessment::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="term" class="sm-input">
                        <option value="">All terms</option>
                        @foreach ([1, 2, 3] as $t)
                            <option value="{{ $t }}" @selected(request('term') == $t)>Term {{ $t }}</option>
                        @endforeach
                    </select>

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['school_class_id', 'type', 'term']))
                            <a href="{{ route('assessments.index') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table">
                        <thead>
                            <tr>
                                <th>Assessment</th>
                                <th>Learning Area</th>
                                <th>Grade</th>
                                <th>Type</th>
                                <th>Term</th>
                                <th>Date</th>
                                <th>Results</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($assessments as $a)
                                <tr>
                                    <td>
                                        <a href="{{ route('assessments.show', $a) }}" class="sm-name"
                                           style="text-decoration: none;">{{ $a->title }}</a>
                                        <div class="sm-meta">
                                            {{ $a->subStrand ? trim(($a->subStrand->code ?? '') . ' ' . $a->subStrand->name) : ($a->strand?->name ?? 'No strand selected') }}
                                        </div>
                                    </td>
                                    <td>
                                        {{ $a->subject?->name }}
                                        @if (auth()->user()->hasRole('admin'))
                                            <div class="sm-meta">{{ $a->teacher?->user?->name }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $a->schoolClass?->name }}{{ $a->section ? ' ' . $a->section->name : '' }}</td>
                                    <td>
                                        <span class="sm-badge {{ $a->type === 'summative' ? 'sm-badge-active' : 'sm-badge-graduated' }}">
                                            {{ \App\Models\Assessment::TYPES[$a->type] ?? $a->type }}
                                        </span>
                                    </td>
                                    <td>Term {{ $a->term }}, {{ $a->year }}</td>
                                    <td>{{ $a->assessed_on?->format('d M Y') }}</td>
                                    <td><strong>{{ $a->results_count }}</strong></td>
                                    <td>
                                        <div class="sm-actions">
                                            <a href="{{ route('assessments.show', $a) }}" class="sm-btn sm-btn-sm">Record</a>
                                            <form method="POST" action="{{ route('assessments.destroy', $a) }}"
                                                  onsubmit="return confirm('Delete this assessment and all its results? This cannot be undone.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="sm-empty">
                                            <h3>No assessments yet</h3>
                                            <p>Create your first assessment, then record each learner's performance.</p>
                                            <a href="{{ route('assessments.create') }}" class="sm-btn">New Assessment</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($assessments->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $assessments->firstItem() }}</strong> to
                            <strong>{{ $assessments->lastItem() }}</strong> of
                            <strong>{{ $assessments->total() }}</strong> assessments
                        </p>
                        @if ($assessments->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $assessments->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $assessments->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $assessments->currentPage() }} of {{ $assessments->lastPage() }}</span>
                                <a href="{{ $assessments->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $assessments->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
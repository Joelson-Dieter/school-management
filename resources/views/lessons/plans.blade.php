<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Lesson Plans</h1>
                    <p class="sm-subtitle">{{ $leader ? 'All teachers\' lesson plans. Review the ones waiting for you.' : 'Your lesson plans.' }}</p>
                </div>
                @if ($canCreate)
                    <a href="{{ route('lessons.plans.create') }}" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" /></svg>
                        New Lesson Plan
                    </a>
                @endif
            </div>

            @include('lessons._nav')
            @include('fees._alerts')

            <div class="sm-tabs">
                <a href="{{ route('lessons.plans') }}" class="sm-tab {{ request('status') ? '' : 'is-active' }}">All <small>{{ $counts->sum() }}</small></a>
                @foreach (\App\Models\LessonPlan::STATUSES as $key => [$label])
                    <a href="{{ route('lessons.plans', ['status' => $key]) }}" class="sm-tab {{ request('status') === $key ? 'is-active' : '' }}">{{ $label }} <small>{{ $counts[$key] ?? 0 }}</small></a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('lessons.plans') }}" class="sm-panel">
                @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
                <div class="sm-filters" style="grid-template-columns: 1.6fr {{ $leader ? '1.2fr' : '' }} 1fr .7fr auto;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title..." class="sm-input">
                    @if ($leader)
                        <select name="teacher_id" class="sm-input">
                            <option value="">All teachers</option>
                            @foreach ($teachers as $t)<option value="{{ $t->id }}" @selected((int) request('teacher_id') === $t->id)>{{ $t->user?->name }}</option>@endforeach
                        </select>
                    @endif
                    <select name="school_class_id" class="sm-input">
                        <option value="">All grades</option>
                        @foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) request('school_class_id') === $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                    <select name="term" class="sm-input">
                        <option value="">All terms</option>
                        @foreach ([1, 2, 3] as $t)<option value="{{ $t }}" @selected((int) request('term') === $t)>Term {{ $t }}</option>@endforeach
                    </select>
                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['search', 'teacher_id', 'school_class_id', 'term']))<a href="{{ route('lessons.plans', array_filter(['status' => request('status')])) }}" class="sm-btn sm-btn-outline">Reset</a>@endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 940px;">
                        <thead>
                            <tr>
                                <th>Lesson</th>
                                @if ($leader)<th>Teacher</th>@endif
                                <th>Class</th>
                                <th>Date</th>
                                <th>Topic</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($plans as $p)
                                @php [$label, $badge] = $p->statusMeta(); @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('lessons.plans.show', $p) }}" class="sm-name" style="text-decoration: none;">{{ $p->title }}</a>
                                        <div class="sm-meta">{{ $p->subject?->name }}</div>
                                    </td>
                                    @if ($leader)<td>{{ $p->teacher?->user?->name }}</td>@endif
                                    <td>{{ $p->classLabel() }}</td>
                                    <td>{{ $p->lesson_date->format('d M Y') }}<div class="sm-meta">Term {{ $p->term }}</div></td>
                                    <td>{{ $p->subStrand?->name ?? '-' }}</td>
                                    <td>
                                        <span class="sm-badge {{ $badge }}">{{ $label }}</span>
                                        @if ($p->status === 'returned' && $p->review_comment)<div class="sm-meta">{{ \Illuminate\Support\Str::limit($p->review_comment, 50) }}</div>@endif
                                    </td>
                                    <td>
                                        <div class="sm-actions">
                                            <a href="{{ route('lessons.plans.show', $p) }}" class="sm-btn sm-btn-sm {{ $leader && $p->status === 'submitted' ? '' : 'sm-btn-outline' }}">
                                                {{ $leader && $p->status === 'submitted' ? 'Review' : 'Open' }}
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $leader ? 7 : 6 }}">
                                        <div class="sm-empty">
                                            <h3>No lesson plans</h3>
                                            <p>Plan a lesson from the Week Planner, or start a new one.</p>
                                            @if ($canCreate)<a href="{{ route('lessons.plans.create') }}" class="sm-btn">New Lesson Plan</a>@endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($plans->total() > 0)
                    <div class="sm-footer">
                        <p>Showing <strong>{{ $plans->firstItem() }}</strong> to <strong>{{ $plans->lastItem() }}</strong> of <strong>{{ $plans->total() }}</strong> plans</p>
                        @if ($plans->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $plans->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $plans->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $plans->currentPage() }} of {{ $plans->lastPage() }}</span>
                                <a href="{{ $plans->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $plans->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
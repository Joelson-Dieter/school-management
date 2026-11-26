<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Records of Work</h1>
                    <p class="sm-subtitle">Every lesson taught, with what was covered. Filter, then print the record for a term.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('lessons.records', array_merge(request()->query(), ['print' => 1])) }}" class="sm-btn sm-btn-outline">Print Record</a>
                    @if ($canCreate)<a href="{{ route('lessons.records.create') }}" class="sm-btn">Record a Lesson</a>@endif
                </div>
            </div>

            @unless ($print)
                @include('lessons._nav')
            @endunless
            @include('fees._alerts')

            @if ($print)
                <div class="no-print sm-alert"><div>Print view: {{ $records->count() }} records. <a href="{{ route('lessons.records', request()->except('print')) }}">Back to the normal list</a></div></div>
                <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });</script>
            @endif

            <div class="sm-stats no-print">
                <div class="sm-stat"><div><p class="sm-stat-label">Delivered</p><p class="sm-stat-value">{{ $stats['delivered'] ?? 0 }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Partly Delivered</p><p class="sm-stat-value">{{ $stats['partial'] ?? 0 }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Not Delivered</p><p class="sm-stat-value">{{ $stats['not_delivered'] ?? 0 }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Total</p><p class="sm-stat-value">{{ $stats->sum() }}</p></div></div>
            </div>

            @unless ($print)
                <form method="GET" action="{{ route('lessons.records') }}" class="sm-panel no-print">
                    <div class="sm-filters" style="grid-template-columns: {{ $leader ? '1.2fr' : '' }} 1fr 1.2fr 1fr .7fr .7fr auto;">
                        @if ($leader)
                            <select name="teacher_id" class="sm-input"><option value="">All teachers</option>@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected((int) request('teacher_id') === $t->id)>{{ $t->user?->name }}</option>@endforeach</select>
                        @endif
                        <select name="school_class_id" class="sm-input"><option value="">All grades</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) request('school_class_id') === $c->id)>{{ $c->name }}</option>@endforeach</select>
                        <select name="subject_id" class="sm-input"><option value="">All learning areas</option>@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((int) request('subject_id') === $s->id)>{{ $s->name }} ({{ $s->level_short }})</option>@endforeach</select>
                        <select name="status" class="sm-input"><option value="">All results</option>@foreach (\App\Models\LessonRecord::STATUSES as $k => [$l])<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
                        <select name="term" class="sm-input"><option value="">All terms</option>@foreach ([1, 2, 3] as $t)<option value="{{ $t }}" @selected((int) request('term') === $t)>Term {{ $t }}</option>@endforeach</select>
                        <input type="number" name="year" value="{{ request('year') }}" placeholder="Year" min="2020" max="2100" class="sm-input">
                        <div class="sm-filter-actions">
                            <button type="submit" class="sm-btn">Filter</button>
                            @if (request()->hasAny(['teacher_id', 'school_class_id', 'subject_id', 'status', 'term', 'year', 'follow_up']))<a href="{{ route('lessons.records') }}" class="sm-btn sm-btn-outline">Reset</a>@endif
                        </div>
                    </div>
                </form>
            @endunless

            <div class="sm-panel">
                @if ($print)
                    <div class="sm-panel-head"><div><h2>{{ config('app.name') }}: Record of Work Covered</h2><p>Printed {{ now()->format('d M Y') }}</p></div></div>
                @endif

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 940px;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                @if ($leader || $print)<th>Teacher</th>@endif
                                <th>Class</th>
                                <th>Learning area</th>
                                <th>Topic and what was covered</th>
                                <th>Result</th>
                                <th>Present</th>
                                @unless ($print)<th class="no-print">Actions</th>@endunless
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($records as $r)
                                @php [$label, $badge] = $r->statusMeta(); @endphp
                                <tr>
                                    <td>{{ $r->lesson_date->format('d M Y') }}<div class="sm-meta">{{ $r->lesson_date->format('D') }}</div></td>
                                    @if ($leader || $print)<td>{{ $r->teacher?->user?->name }}</td>@endif
                                    <td>{{ $r->classLabel() }}</td>
                                    <td>{{ $r->subject?->name }}</td>
                                    <td>
                                        <strong>{{ $r->subStrand?->name ?? $r->strand?->name ?? '-' }}</strong>
                                        @if ($r->covered)<div class="sm-meta" style="white-space: pre-line;">{{ \Illuminate\Support\Str::limit($r->covered, $print ? 400 : 140) }}</div>@endif
                                        @if ($r->status === 'not_delivered' && $r->reason)<div class="sm-meta">{{ config('lessons.reasons')[$r->reason] ?? $r->reason }}</div>@endif
                                        @if ($r->follow_up_needed)
                                            <a href="{{ route('remedial.suggest', array_filter(['pair' => $r->school_class_id . '-' . $r->subject_id, 'sub' => $r->sub_strand_id, 'year' => $r->year, 'term' => $r->term])) }}#learners"
                                               class="sm-badge sm-badge-transferred" style="margin-top: 4px; text-decoration: none;">Follow-up: who needs support? &rarr;</a>
                                        @endif
                                    </td>
                                    <td><span class="sm-badge {{ $badge }}">{{ $label }}</span>@if ($r->status === 'partial')<div class="sm-meta">{{ $r->coverage }}%</div>@endif</td>
                                    <td>{{ $r->learners_total ? $r->learners_present . '/' . $r->learners_total : '-' }}</td>
                                    @unless ($print)
                                        <td class="no-print">
                                            <div class="sm-actions">
                                                @if (\App\Support\LessonKit::teacher()?->id === $r->teacher_id)
                                                    <a href="{{ route('lessons.records.edit', $r) }}" class="sm-btn sm-btn-sm sm-btn-outline">Edit</a>
                                                    <a href="{{ route('evidence.create', ['record' => $r->id]) }}" class="sm-btn sm-btn-sm">Evidence</a>
                                                @endif
                                            </div>
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr><td colspan="8"><div class="sm-empty"><h3>No records</h3><p>Record a lesson after you teach it. Use the Week Planner to find the right slot.</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (! $print && $records->total() > 0)
                    <div class="sm-footer no-print">
                        <p>Showing <strong>{{ $records->firstItem() }}</strong> to <strong>{{ $records->lastItem() }}</strong> of <strong>{{ $records->total() }}</strong> records</p>
                        @if ($records->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $records->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $records->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $records->currentPage() }} of {{ $records->lastPage() }}</span>
                                <a href="{{ $records->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $records->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
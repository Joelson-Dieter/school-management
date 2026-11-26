<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Support Groups</h1>
                    <p class="sm-subtitle">Extra help for learners, with sessions, attendance and outcomes.</p>
                </div>
                <a href="{{ route('remedial.suggest') }}" class="sm-btn">Find Learners Needing Support</a>
            </div>

            @include('lessons._nav')
            @include('remedial._nav')
            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div><p class="sm-stat-label">Running</p><p class="sm-stat-value">{{ $stats['running'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Planned</p><p class="sm-stat-value">{{ $stats['planned'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Learners in Support</p><p class="sm-stat-value">{{ $stats['supported'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Learners Improved</p><p class="sm-stat-value">{{ $stats['improved'] }}</p></div></div>
            </div>

            @if ($overview && $overview['gaps']->isNotEmpty())
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Topics Needing Attention With No Support Group</h2>
                            <p>From the Performance Analysis, Term {{ $overview['term'] }}, {{ $overview['year'] }}</p>
                        </div>
                    </div>
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 720px;">
                            <thead><tr><th>Sub-strand</th><th>Grade</th><th>Meeting</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($overview['gaps']->take(8) as $g)
                                    <tr>
                                        <td>
                                            <strong>{{ trim(($g['sub_model']?->code ?? '') . ' ' . ($g['sub_model']?->name ?? 'Unknown')) }}</strong>
                                            <div class="sm-meta">{{ $g['subject_model']?->name }}</div>
                                        </td>
                                        <td>{{ $g['class_model']?->name }}</td>
                                        <td>@include('analysis._meeting', ['g' => $g])</td>
                                        <td>
                                            @if ($g['subject_model'])
                                                <a href="{{ route('remedial.suggest', ['pair' => $g['class'] . '-' . $g['subject_model']->id, 'sub' => $g['sub'], 'year' => $overview['year'], 'term' => $overview['term']]) }}#learners" class="sm-btn sm-btn-sm">Plan support</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <form method="GET" action="{{ route('remedial.groups') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1fr .8fr auto;">
                    <select name="status" class="sm-input">
                        <option value="">All statuses</option>
                        @foreach (\App\Models\RemedialGroup::STATUSES as $k => [$l])<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach
                    </select>
                    <input type="number" name="year" value="{{ request('year') }}" placeholder="Year" min="2020" max="2100" class="sm-input">
                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['status', 'year']))<a href="{{ route('remedial.groups') }}" class="sm-btn sm-btn-outline">Reset</a>@endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 980px;">
                        <thead>
                            <tr>
                                <th>Group</th>
                                <th>Class and topic</th>
                                <th>Run by</th>
                                <th>Learners</th>
                                <th>Sessions</th>
                                <th>Improved</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($groups as $g)
                                @php [$label, $badge] = $g->statusMeta(); @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('remedial.groups.show', $g) }}" class="sm-name" style="text-decoration: none;">{{ $g->name }}</a>
                                        <div class="sm-meta">{{ $g->schedule ?: ($g->start_date ? 'From ' . $g->start_date->format('d M Y') : 'Not scheduled') }}</div>
                                    </td>
                                    <td>
                                        {{ $g->classLabel() }} &middot; {{ $g->subject?->name }}
                                        <div class="sm-meta">{{ $g->subStrand?->name ?? 'General' }}</div>
                                    </td>
                                    <td>{{ $g->teacher?->user?->name ?? '-' }}</td>
                                    <td>{{ $g->active_members }}</td>
                                    <td>{{ $g->sessions_count }}</td>
                                    <td>{{ $g->improved_members ?: '-' }}</td>
                                    <td><span class="sm-badge {{ $badge }}">{{ $label }}</span></td>
                                    <td><a href="{{ route('remedial.groups.show', $g) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="sm-empty">
                                            <h3>No support groups yet</h3>
                                            <p>Find the learners who need help, then start a group from the topic.</p>
                                            <a href="{{ route('remedial.suggest') }}" class="sm-btn">Find Learners Needing Support</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($groups->total() > 0)
                    <div class="sm-footer">
                        <p>Showing <strong>{{ $groups->firstItem() }}</strong> to <strong>{{ $groups->lastItem() }}</strong> of <strong>{{ $groups->total() }}</strong> groups</p>
                        @if ($groups->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $groups->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $groups->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $groups->currentPage() }} of {{ $groups->lastPage() }}</span>
                                <a href="{{ $groups->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $groups->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $tab === 'monitoring' ? 'Lesson Monitoring' : 'Curriculum Coverage' }}</h1>
                    <p class="sm-subtitle">{{ $tab === 'monitoring' ? 'How each teacher is keeping up with planning and recording this week.' : 'Suggested lessons against lessons actually delivered, strand by strand.' }}</p>
                </div>
                <div class="sm-header-actions no-print"><button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print</button></div>
            </div>

            @include('lessons._nav')
            @include('fees._alerts')

            @if ($tab === 'monitoring')

                @php $keep = ['tab' => 'monitoring']; @endphp

                <div class="sm-header-actions no-print" style="margin-bottom: 18px;">
                    <a href="{{ route('lessons.coverage', $keep + ['week' => $monday->copy()->subWeek()->toDateString()]) }}" class="sm-btn sm-btn-outline">&larr; Previous week</a>
                    <a href="{{ route('lessons.coverage', $keep) }}" class="sm-btn sm-btn-outline">This week</a>
                    <a href="{{ route('lessons.coverage', $keep + ['week' => $monday->copy()->addWeek()->toDateString()]) }}" class="sm-btn sm-btn-outline">Next week &rarr;</a>
                    <span class="sm-meta" style="align-self: center;">{{ $monday->format('d M') }} to {{ $monday->copy()->addDays(4)->format('d M Y') }}</span>
                </div>

                <div class="sm-stats">
                    <div class="sm-stat"><div><p class="sm-stat-label">Timetabled Lessons</p><p class="sm-stat-value">{{ $totals['lessons'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Plans Prepared</p><p class="sm-stat-value">{{ $totals['planned'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Awaiting Review</p><p class="sm-stat-value">{{ $totals['waiting'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Lessons Delivered</p><p class="sm-stat-value">{{ $totals['delivered'] }}</p></div></div>
                </div>

                <div class="sm-panel">
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 960px;">
                            <thead>
                                <tr>
                                    <th>Teacher</th><th>Lessons</th><th style="min-width: 160px;">Planned</th><th>Approved</th><th>Waiting</th>
                                    <th>Returned</th><th>Delivered</th><th>Missed</th><th style="min-width: 150px;">Recorded</th><th class="no-print"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $r)
                                    <tr>
                                        <td><div class="sm-name">{{ $r['teacher']->user?->name }}</div><div class="sm-meta">{{ $r['teacher']->staff_no }}</div></td>
                                        <td>{{ $r['lessons'] }}</td>
                                        <td>
                                            @if ($r['planPct'] !== null)
                                                <div class="sm-progress-label"><span>{{ $r['planned'] }} of {{ $r['lessons'] }}</span><span>{{ $r['planPct'] }}%</span></div>
                                                <div class="sm-cover"><span style="width: {{ $r['planPct'] }}%"></span></div>
                                            @else {{ $r['planned'] }} @endif
                                        </td>
                                        <td>{{ $r['approved'] }}</td>
                                        <td>{{ $r['waiting'] ?: '-' }}</td>
                                        <td>{{ $r['returned'] ?: '-' }}</td>
                                        <td>{{ $r['delivered'] }}</td>
                                        <td>{{ $r['missed'] ?: '-' }}</td>
                                        <td>
                                            @if ($r['recordPct'] !== null)
                                                <div class="sm-progress-label"><span>{{ $r['recordPct'] }}%</span></div>
                                                <div class="sm-cover"><span style="width: {{ $r['recordPct'] }}%"></span></div>
                                            @else - @endif
                                        </td>
                                        <td class="no-print"><a href="{{ route('lessons.week', ['teacher_id' => $r['teacher']->id, 'week' => $monday->toDateString()]) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10"><div class="sm-empty"><h3>No lesson activity</h3><p>No teacher has timetabled lessons, plans or records for this week.</p></div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            @else

                <form method="GET" action="{{ route('lessons.coverage') }}" class="sm-panel no-print">
                    <div class="sm-filters" style="grid-template-columns: 2fr .8fr .8fr auto;">
                        <select name="pair" required class="sm-input">
                            <option value="">Select a grade and learning area</option>
                            @foreach ($pairs as $p)
                                @php $key = $p->school_class_id . '-' . $p->subject_id; @endphp
                                <option value="{{ $key }}" @selected($picked === $key)>{{ $p->schoolClass->name }} &middot; {{ $p->subject->name }}</option>
                            @endforeach
                        </select>
                        <input type="number" name="year" value="{{ $year }}" min="2020" max="2100" class="sm-input">
                        <select name="term" class="sm-input"><option value="">All terms</option>@foreach ([1, 2, 3] as $t)<option value="{{ $t }}" @selected($term === $t)>Term {{ $t }}</option>@endforeach</select>
                        <button type="submit" class="sm-btn">Show</button>
                    </div>
                </form>

                @if (! $current)
                    <div class="sm-panel"><div class="sm-empty"><h3>Choose a grade and learning area</h3><p>{{ $pairs->isEmpty() ? 'No teacher has been assigned to a class yet.' : 'You will see every strand and sub-strand with lessons delivered so far.' }}</p></div></div>
                @elseif ($outline->isEmpty())
                    <div class="sm-panel"><div class="sm-empty"><h3>No strands loaded</h3><p>{{ $current->subject->name }} has no strands yet. Import the curriculum under Learning Areas.</p></div></div>
                @else

                    <div class="sm-stats">
                        <div class="sm-stat"><div><p class="sm-stat-label">Overall Progress</p><p class="sm-stat-value">{{ $overall['percent'] }}%</p></div></div>
                        <div class="sm-stat"><div><p class="sm-stat-label">Lessons Delivered</p><p class="sm-stat-value">{{ $overall['units'] }} / {{ $overall['suggested'] }}</p></div></div>
                        <div class="sm-stat"><div><p class="sm-stat-label">Sub-strands Started</p><p class="sm-stat-value">{{ $overall['started'] }} / {{ $overall['total'] }}</p></div></div>
                        <div class="sm-stat"><div><p class="sm-stat-label">Lessons Missed</p><p class="sm-stat-value">{{ $overall['missed'] }}</p></div></div>
                    </div>

                    @if ($overall['unlinked'] > 0)
                        <div class="sm-note" style="margin: 0 0 20px;">{{ $overall['unlinked'] }} delivered {{ $overall['unlinked'] === 1 ? 'lesson is' : 'lessons are' }} not linked to a sub-strand, so they are not counted below. Pick a sub-strand when recording lessons.</div>
                    @endif

                    @foreach ($outline as $o)
                        @php $strand = $o['strand']; @endphp
                        <div class="sm-panel">
                            <div class="sm-strand-head">
                                <div><h3>{{ $strand->number ? $strand->number . ' ' : '' }}{{ $strand->name }}</h3><p class="sm-meta">{{ $o['units'] }} of {{ $o['suggested'] }} suggested lessons delivered</p></div>
                            </div>
                            <div class="sm-table-wrap">
                                <table class="sm-table" style="min-width: 840px;">
                                    <thead><tr><th>Sub-strand</th><th>Suggested</th><th style="min-width: 170px;">Delivered</th><th>Planned</th><th>Assessments</th><th>Evidence</th><th>Last taught</th></tr></thead>
                                    <tbody>
                                        @foreach ($o['subs'] as $s)
                                            <tr class="{{ $s['state'] === 'none' ? 'sm-muted-row' : '' }}">
                                                <td><strong>{{ trim(($s['sub']->code ?? '') . ' ' . $s['sub']->name) }}</strong></td>
                                                <td>{{ $s['suggested'] ?: '-' }}</td>
                                                <td>
                                                    <div class="sm-progress-label"><span>{{ $s['units'] }} lessons</span><span>{{ $s['state'] === 'none' ? 'Not started' : ($s['state'] === 'done' ? 'Complete' : $s['percent'] . '%') }}</span></div>
                                                    <div class="sm-cover"><span style="width: {{ $s['percent'] }}%"></span></div>
                                                </td>
                                                <td>{{ $s['planned'] ?: '-' }}</td>
                                                <td>{{ $s['assessed'] ?: '-' }}</td>
                                                <td>{{ $s['evidence'] ?: '-' }}</td>
                                                <td>{{ $s['last'] ? \Carbon\Carbon::parse($s['last'])->format('d M') : '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach

                @endif
            @endif

        </div>
    </div>
</x-app-layout>
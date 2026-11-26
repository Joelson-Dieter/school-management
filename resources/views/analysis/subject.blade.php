@php
    use App\Support\Analysis;
@endphp
<x-app-layout>
    @php
        $n         = $overall['n'] ?? 0;
        $period    = ($f['term'] ? 'Term ' . $f['term'] : 'All terms') . ', ' . $f['year'];
        $className = $f['class_id'] ? ($classes->firstWhere('id', $f['class_id'])?->name) : 'all grades';
        $totalSubs = $outline->sum(fn ($o) => $o['subs']->count());
        $assessed  = $outline->sum(fn ($o) => $o['subs']->filter(fn ($row) => $row['g'])->count());
        $reportQuery = array_filter(['term' => $f['term'], 'year' => $f['year']]);
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $subject->name }}</h1>
                    <p class="sm-subtitle">{{ $subject->level_label }} &middot; {{ $period }} &middot; {{ $className }}</p>
                </div>
                <div class="sm-header-actions no-print">
                    <a href="{{ route('analysis.index', $qs) }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        All learning areas
                    </a>
                    <button type="button" class="sm-btn" onclick="window.print()">Print</button>
                </div>
            </div>

            @if ($classes->isEmpty())
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No grades available</h3>
                        <p>There are no {{ $subject->level_short }} grades you can analyse for this learning area.</p>
                    </div>
                </div>
            @else

                @include('analysis._filters', ['action' => route('analysis.subject', $subject)])

                @if ($n === 0)

                    <div class="sm-panel">
                        <div class="sm-empty">
                            <h3>No results for this selection</h3>
                            <p>No {{ $subject->name }} results are recorded for {{ $period }} in {{ $className }}.</p>
                            <a href="{{ route('analysis.subject', ['subject' => $subject->id, 'year' => $f['year'], 'term' => '']) }}" class="sm-btn">Show all terms</a>
                        </div>
                    </div>

                @else

                    <div class="sm-stats">
                        <div class="sm-stat"><div>
                            <p class="sm-stat-label">Results</p>
                            <p class="sm-stat-value">{{ number_format($n) }}</p>
                        </div></div>
                        <div class="sm-stat"><div>
                            <p class="sm-stat-label">Learners</p>
                            <p class="sm-stat-value">{{ number_format($overall['learners']) }}</p>
                        </div></div>
                        <div class="sm-stat"><div>
                            <p class="sm-stat-label">Meeting Expectations</p>
                            <p class="sm-stat-value">{{ $overall['meeting'] }}%</p>
                        </div></div>
                        <div class="sm-stat"><div>
                            <p class="sm-stat-label">Sub-strands Assessed</p>
                            <p class="sm-stat-value">{{ $assessed }} / {{ $totalSubs }}</p>
                        </div></div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Level Distribution</h2>
                                <p>{{ $overall['assessments'] }} assessments</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            @include('analysis._bar', ['g' => $overall, 'large' => true])
                            <div class="sm-dist" style="margin-top: 18px;">
                                @foreach (Analysis::BANDS as $code => $name)
                                    <div class="sm-dist-item">
                                        <strong>{{ $overall['bands'][$code] }}</strong>
                                        <span>{{ $name }} ({{ $code }})</span>
                                        <small>{{ round($overall['bands'][$code] / $n * 100) }}%</small>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Strands and sub-strands --}}
                    @foreach ($outline as $row)
                        @php
                            $strand = $row['strand'];
                            $total  = $row['total'];
                        @endphp

                        <div class="sm-panel">
                            <div class="sm-strand-head">
                                <div>
                                    <h3>{{ $strand->number ? $strand->number . ' ' : '' }}{{ $strand->name }}</h3>
                                    <p class="sm-meta">
                                        {{ $strand->schoolClass?->name ?? 'All grades in this level' }}
                                        &middot; {{ $row['subs']->count() }} {{ $row['subs']->count() === 1 ? 'sub-strand' : 'sub-strands' }}
                                    </p>
                                </div>
                                @if ($total)
                                    @include('analysis._meeting', ['g' => $total])
                                @else
                                    <span class="sm-badge sm-badge-suspended">Not assessed yet</span>
                                @endif
                            </div>

                            <div class="sm-table-wrap">
                                <table class="sm-table" style="min-width: 860px;">
                                    <thead>
                                        <tr>
                                            <th>Sub-strand</th>
                                            <th>Lessons</th>
                                            <th>Results</th>
                                            <th>Learners</th>
                                            <th style="min-width: 190px;">Distribution</th>
                                            <th>Meeting expectations</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($row['subs'] as $item)
                                            @php $sub = $item['sub']; $g = $item['g']; @endphp
                                            @if ($g)
                                                <tr>
                                                    <td>
                                                        <strong>{{ trim(($sub->code ?? '') . ' ' . $sub->name) }}</strong>
                                                        @if ($f['class_id'] && in_array($g['status'], ['concern', 'watch'], true))
                                                            <div>
                                                                <a href="{{ route('remedial.suggest', ['pair' => $f['class_id'] . '-' . $subject->id, 'sub' => $sub->id, 'year' => $f['year'], 'term' => $f['term'] ?? '']) }}#learners"
                                                                   style="font-size: 12px; font-weight: 600; color: var(--sm-primary);">Plan support &rarr;</a>
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td>{{ $sub->suggested_lessons }}</td>
                                                    <td>{{ $g['n'] }}</td>
                                                    <td>{{ $g['learners'] }}</td>
                                                    <td>@include('analysis._bar', ['g' => $g])</td>
                                                    <td>@include('analysis._meeting', ['g' => $g])</td>
                                                </tr>
                                            @else
                                                <tr class="sm-muted-row">
                                                    <td>{{ trim(($sub->code ?? '') . ' ' . $sub->name) }}</td>
                                                    <td>{{ $sub->suggested_lessons }}</td>
                                                    <td colspan="4">Not assessed yet</td>
                                                </tr>
                                            @endif
                                        @endforeach

                                        @if ($row['strandOnly'])
                                            @php $g = $row['strandOnly']; @endphp
                                            <tr>
                                                <td><em>Assessments linked to the strand only</em></td>
                                                <td>-</td>
                                                <td>{{ $g['n'] }}</td>
                                                <td>{{ $g['learners'] }}</td>
                                                <td>@include('analysis._bar', ['g' => $g])</td>
                                                <td>@include('analysis._meeting', ['g' => $g])</td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach

                    @if ($unlinked)
                        @php $g = $unlinked; @endphp
                        <div class="sm-panel">
                            <div class="sm-panel-head">
                                <div>
                                    <h2>Not Linked to a Strand</h2>
                                    <p>Assessments created without choosing a strand</p>
                                </div>
                            </div>
                            <div class="sm-panel-body">
                                <div class="sm-meet" style="gap: 18px;">
                                    <div style="flex: 1;">@include('analysis._bar', ['g' => $g])</div>
                                    @include('analysis._meeting', ['g' => $g])
                                </div>
                                <p class="sm-hint" style="margin-top: 8px;">{{ $g['n'] }} results. Pick a strand and sub-strand when creating assessments so they show up under the right topic.</p>
                            </div>
                        </div>
                    @endif

                    <div class="sm-panel-body" style="padding: 0 0 20px;">
                        @include('analysis._legend')
                    </div>

                    {{-- Comparison and trend --}}
                    <div class="sm-dash-grid" style="margin-bottom: 24px;">

                        <div class="sm-panel" style="margin-bottom: 0;">
                            <div class="sm-panel-head">
                                <div>
                                    <h2>{{ $comparingSections ? 'Sections' : 'Grades' }} Compared</h2>
                                    <p>{{ $comparingSections ? 'Within ' . $className : 'Pick a grade above to compare its sections' }}</p>
                                </div>
                            </div>
                            <div class="sm-table-wrap">
                                <table class="sm-table" style="min-width: 560px;">
                                    <thead>
                                        <tr>
                                            <th>{{ $comparingSections ? 'Section' : 'Grade' }}</th>
                                            <th>Results</th>
                                            <th style="min-width: 160px;">Distribution</th>
                                            <th>Meeting</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($compare as $g)
                                            @php
                                                $label = $comparingSections
                                                    ? trim(($lookups['sections']->get($g['section'])?->schoolClass?->name ?? '') . ' ' . ($lookups['sections']->get($g['section'])?->name ?? ''))
                                                    : ($lookups['classes']->get($g['class'])?->name ?? 'Unknown');
                                            @endphp
                                            <tr>
                                                <td><strong>{{ $label }}</strong></td>
                                                <td>{{ $g['n'] }}</td>
                                                <td>@include('analysis._bar', ['g' => $g])</td>
                                                <td>@include('analysis._meeting', ['g' => $g])</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="sm-panel" style="margin-bottom: 0;">
                            <div class="sm-panel-head">
                                <div>
                                    <h2>Term Trend</h2>
                                    <p>{{ $f['year'] }} &middot; {{ $className }}</p>
                                </div>
                            </div>
                            <div class="sm-panel-body">
                                @forelse ($trend as $g)
                                    <div class="sm-bar-row" style="padding: 8px 0;">
                                        <div class="sm-progress-label">
                                            <strong>Term {{ $g['term'] }}</strong>
                                            <span>{{ $g['meeting'] }}% meeting &middot; {{ $g['n'] }} results</span>
                                        </div>
                                        @include('analysis._bar', ['g' => $g])
                                    </div>
                                @empty
                                    <p class="sm-meta" style="margin: 0;">No results in any term yet.</p>
                                @endforelse
                            </div>
                        </div>

                    </div>

                    {{-- Assessments behind the numbers --}}
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Assessments</h2>
                                <p>The assessments behind these figures, newest first</p>
                            </div>
                        </div>

                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 900px;">
                                <thead>
                                    <tr>
                                        <th>Assessment</th>
                                        <th>Grade</th>
                                        <th>Date</th>
                                        <th>Results</th>
                                        <th style="min-width: 170px;">Distribution</th>
                                        <th>Meeting</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($assessments as $a)
                                        @php
                                            $g = $byAssessment->get($a->id);
                                            $canOpen = $isAdmin || ($myTeacherId && $a->teacher_id === $myTeacherId);
                                        @endphp
                                        <tr>
                                            <td>
                                                @if ($canOpen)
                                                    <a href="{{ route('assessments.show', $a) }}" class="sm-name" style="text-decoration: none;">{{ $a->title }}</a>
                                                @else
                                                    <span class="sm-name">{{ $a->title }}</span>
                                                @endif
                                                <div class="sm-meta">{{ $a->subStrand ? trim(($a->subStrand->code ?? '') . ' ' . $a->subStrand->name) : 'No sub-strand' }}</div>
                                            </td>
                                            <td>{{ $a->schoolClass?->name }} {{ $a->section?->name }}</td>
                                            <td>{{ $a->assessed_on?->format('d M Y') }}</td>
                                            <td>{{ $a->results_count }}</td>
                                            <td>@if ($g) @include('analysis._bar', ['g' => $g]) @else <span class="sm-meta">-</span> @endif</td>
                                            <td>@if ($g) @include('analysis._meeting', ['g' => $g]) @else <span class="sm-meta">No results</span> @endif</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6"><div class="sm-empty" style="padding: 28px 20px;"><p>No assessments for this selection.</p></div></td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Learners --}}
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Learners Needing Support in {{ $subject->name }}</h2>
                                <p>{{ $support->count() }} flagged for this selection</p>
                            </div>
                        </div>

                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 700px;">
                                <thead>
                                    <tr>
                                        <th>Learner</th>
                                        <th>Grade</th>
                                        <th>Results</th>
                                        <th>Meeting</th>
                                        <th>Below (BE)</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($support->take(10) as $l)
                                        @php $s = $l['student']; @endphp
                                        <tr>
                                            <td>
                                                <div class="sm-name">{{ $s->full_name }}</div>
                                                <div class="sm-meta">{{ $s->admission_no }}</div>
                                            </td>
                                            <td>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}</td>
                                            <td>{{ $l['n'] }}</td>
                                            <td><strong>{{ $l['meeting'] }}%</strong></td>
                                            <td>{{ $l['below'] }}%</td>
                                            <td>
                                                <div class="sm-actions">
                                                    <a href="{{ route('reports.student', array_merge(['student' => $s->id], $reportQuery)) }}"
                                                       class="sm-btn sm-btn-sm sm-btn-outline">Report card</a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6"><div class="sm-empty" style="padding: 28px 20px;"><p>No learner is flagged in this learning area.</p></div></td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                @endif
            @endif

        </div>
    </div>
</x-app-layout>
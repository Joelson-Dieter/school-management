@php
    use App\Support\Analysis;
@endphp
<x-app-layout>
    @php
        $drill = fn ($subjectId, $extra = []) => route('analysis.subject', array_merge($qs, $extra, ['subject' => $subjectId]));

        $n            = $overall['n'] ?? 0;
        $concernCount = $topics['concern']->where('status', 'concern')->count();
        $period       = ($f['term'] ? 'Term ' . $f['term'] : 'All terms') . ', ' . $f['year'];
        $scopeName    = $f['class_id'] ? ($classes->firstWhere('id', $f['class_id'])?->name) : 'all grades';
        $reportQuery  = array_filter(['term' => $f['term'], 'year' => $f['year']]);
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Performance Analysis</h1>
                    <p class="sm-subtitle">How learners are doing against CBC expectations, by learning area and topic.</p>
                </div>
                <div class="sm-header-actions no-print">
                    <button type="button" class="sm-btn" onclick="window.print()">Print</button>
                </div>
            </div>

            @include('analysis._filters', ['action' => route('analysis.index')])

            @if ($n === 0)

                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No results to analyse</h3>
                        <p>Nothing has been recorded for {{ $period }} in {{ $scopeName }}. Record CBC assessment results, or try a different term or grade.</p>
                        <a href="{{ route('analysis.index', ['year' => $f['year'], 'term' => '']) }}" class="sm-btn">Show all terms</a>
                    </div>
                </div>

            @else

                <div class="sm-stats">
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Results Analysed</p>
                        <p class="sm-stat-value">{{ number_format($n) }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Learners Assessed</p>
                        <p class="sm-stat-value">{{ number_format($overall['learners']) }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Meeting Expectations</p>
                        <p class="sm-stat-value">{{ $overall['meeting'] }}%</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Topics Needing Attention</p>
                        <p class="sm-stat-value">{{ $concernCount }}</p>
                    </div></div>
                </div>

                {{-- Overall distribution --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Level Distribution</h2>
                            <p>{{ $period }} &middot; {{ $scopeName }} &middot; {{ number_format($overall['assessments']) }} assessments</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        @include('analysis._bar', ['g' => $overall, 'large' => true])

                        <div class="sm-dist" style="margin-top: 18px;">
                            @foreach (Analysis::BANDS as $code => $name)
                                <div class="sm-dist-item">
                                    <strong>{{ $overall['bands'][$code] }}</strong>
                                    <span>{{ $name }} ({{ $code }})</span>
                                    <small>{{ round($overall['bands'][$code] / $n * 100) }}% of results</small>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Learning areas --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Learning Areas</h2>
                            <p>Weakest first. Open one to see its strands and sub-strands.</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 940px;">
                            <thead>
                                <tr>
                                    <th>Learning area</th>
                                    <th>Results</th>
                                    <th>Learners</th>
                                    <th style="min-width: 200px;">Distribution</th>
                                    <th>Meeting expectations</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($areas as $g)
                                    @php $subject = $lookups['subjects']->get($g['subject']); @endphp
                                    <tr>
                                        <td>
                                            <a href="{{ $drill($g['subject']) }}" class="sm-name" style="text-decoration: none;">{{ $subject?->name ?? 'Unknown' }}</a>
                                            <div class="sm-meta">{{ $subject?->level_short }}</div>
                                        </td>
                                        <td>{{ $g['n'] }}</td>
                                        <td>{{ $g['learners'] }}</td>
                                        <td>@include('analysis._bar', ['g' => $g])</td>
                                        <td>@include('analysis._meeting', ['g' => $g])</td>
                                        <td>
                                            <div class="sm-actions">
                                                <a href="{{ $drill($g['subject']) }}" class="sm-btn sm-btn-sm">Details</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);">
                        @include('analysis._legend')
                    </div>
                </div>

                {{-- Topics --}}
                <div class="sm-dash-grid" style="margin-bottom: 24px;">

                    <div class="sm-panel" style="margin-bottom: 0;">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Topics Needing Attention</h2>
                                <p>Sub-strands with the lowest share of learners meeting expectations</p>
                            </div>
                        </div>

                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 640px;">
                                <thead>
                                    <tr>
                                        <th>Sub-strand</th>
                                        <th>Grade</th>
                                        <th>Results</th>
                                        <th>Meeting</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($topics['concern']->take(10) as $g)
                                        @php
                                            $sub  = $lookups['subs']->get($g['sub']);
                                            $subj = $sub ? $lookups['subjects']->get($sub->strand?->subject_id) : null;
                                            $cls  = $lookups['classes']->get($g['class']);
                                        @endphp
                                        <tr>
                                            <td>
                                                @if ($subj)
                                                    <a href="{{ $drill($subj->id, ['school_class_id' => $g['class'], 'section_id' => '']) }}"
                                                       class="sm-name" style="text-decoration: none;">{{ trim(($sub->code ?? '') . ' ' . $sub->name) }}</a>
                                                @else
                                                    <span class="sm-name">Unknown topic</span>
                                                @endif
                                                <div class="sm-meta">{{ $subj?->name }}</div>
                                                @if ($subj && $sub)
                                                    <a href="{{ route('remedial.suggest', ['pair' => $g['class'] . '-' . $subj->id, 'sub' => $sub->id, 'year' => $f['year'], 'term' => $f['term'] ?? '']) }}#learners"
                                                       style="font-size: 12px; font-weight: 600; color: var(--sm-primary);">Plan support &rarr;</a>
                                                @endif
                                            </td>
                                            <td>{{ $cls?->name }}</td>
                                            <td>{{ $g['n'] }}</td>
                                            <td>@include('analysis._meeting', ['g' => $g])</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4">
                                                <div class="sm-empty" style="padding: 32px 20px;">
                                                    <h3>Nothing flagged</h3>
                                                    <p>No sub-strand with at least {{ Analysis::MIN_RESULTS }} results is below {{ Analysis::WATCH }}% meeting expectations.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="sm-panel" style="margin-bottom: 0;">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Strongest Topics</h2>
                                <p>Where learners are doing best</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            @forelse ($topics['strong']->take(6) as $g)
                                @php
                                    $sub  = $lookups['subs']->get($g['sub']);
                                    $subj = $sub ? $lookups['subjects']->get($sub->strand?->subject_id) : null;
                                    $cls  = $lookups['classes']->get($g['class']);
                                @endphp
                                <div class="sm-kv">
                                    <span>
                                        {{ trim(($sub?->code ?? '') . ' ' . ($sub?->name ?? 'Unknown')) }}<br>
                                        <small>{{ $subj?->name }} &middot; {{ $cls?->name }}</small>
                                    </span>
                                    <span>{{ $g['meeting'] }}%</span>
                                </div>
                            @empty
                                <p class="sm-meta" style="margin: 0;">No topic has {{ Analysis::MIN_RESULTS }} or more results and {{ Analysis::WATCH }}%+ meeting expectations yet.</p>
                            @endforelse
                        </div>
                    </div>

                </div>

                {{-- Grades or sections --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>{{ $comparingSections ? 'Sections' : 'Grades' }} Compared</h2>
                            <p>{{ $comparingSections ? 'How each section of ' . $scopeName . ' is doing' : 'Pick a grade above to compare its sections' }}</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 760px;">
                            <thead>
                                <tr>
                                    <th>{{ $comparingSections ? 'Section' : 'Grade' }}</th>
                                    <th>Learners</th>
                                    <th>Results</th>
                                    <th style="min-width: 200px;">Distribution</th>
                                    <th>Meeting expectations</th>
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
                                        <td>
                                            @if ($comparingSections)
                                                <strong>{{ $label }}</strong>
                                            @else
                                                <a href="{{ route('analysis.index', array_merge($qs, ['school_class_id' => $g['class'], 'section_id' => ''])) }}"
                                                   class="sm-name" style="text-decoration: none;">{{ $label }}</a>
                                            @endif
                                        </td>
                                        <td>{{ $g['learners'] }}</td>
                                        <td>{{ $g['n'] }}</td>
                                        <td>@include('analysis._bar', ['g' => $g])</td>
                                        <td>@include('analysis._meeting', ['g' => $g])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Learners needing support --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Learners Needing Support</h2>
                            <p>
                                {{ $support->count() }} {{ $support->count() === 1 ? 'learner has' : 'learners have' }}
                                {{ Analysis::MIN_RESULTS }}+ results with under {{ Analysis::CONCERN }}% at meeting expectations or above
                            </p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 760px;">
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
                                            <div class="sm-student">
                                                <div class="sm-avatar">{{ strtoupper(substr($s->first_name, 0, 1) . substr($s->last_name, 0, 1)) }}</div>
                                                <div>
                                                    <div class="sm-name">{{ $s->full_name }}</div>
                                                    <div class="sm-meta">{{ $s->admission_no }}</div>
                                                </div>
                                            </div>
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
                                        <td colspan="6">
                                            <div class="sm-empty" style="padding: 32px 20px;">
                                                <h3>No learners flagged</h3>
                                                <p>No learner has enough results below the threshold for this selection.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($support->count() > 10)
                        <div class="sm-footer">
                            <p>Showing the 10 weakest of {{ $support->count() }}. Narrow by grade or section to see the rest.</p>
                        </div>
                    @endif
                </div>

                <div class="sm-howto">
                    <strong>How to read this page.</strong>
                    Every recorded level counts as one result. On the eight-point scale (Grade 7 and above), EE1 and EE2 count as EE, ME1 and ME2 as ME, and so on, so every grade can be compared.
                    "Meeting expectations" is the share of results at ME or EE.
                    A topic <strong>needs attention</strong> below {{ Analysis::CONCERN }}%, is on <strong>watch</strong> below {{ Analysis::WATCH }}%, and is not judged until it has {{ Analysis::MIN_RESULTS }} results.
                </div>

            @endif

        </div>
    </div>
</x-app-layout>
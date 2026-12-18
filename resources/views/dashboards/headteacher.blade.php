@php
    use App\Support\Analysis;
@endphp
<x-app-layout>
    @php
        $n       = $overall['n'] ?? 0;
        $qs      = ['year' => $year, 'term' => $term];
        $drill   = fn ($subjectId, $extra = []) => route('analysis.subject', array_merge($qs, $extra, ['subject' => $subjectId]));
        $cp      = $commentProgress;
        $pct     = fn ($part, $whole) => $whole > 0 ? (int) round($part / $whole * 100) : 0;
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            @include('dashboards._top')

            @include('dashboards._hero', [
                'subtitle' => now()->format('l, d F Y') . ' · school performance at a glance.',
                'chips'    => ["Term {$term}, {$year}", $staff . ' active teachers'],
                'action'   => ['url' => route('analysis.index'), 'label' => 'Full Analysis'],
            ])

            @if ($quiet->isNotEmpty() || $assessments['empty'] > 0)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        @if ($quiet->isNotEmpty())
                            {{ $quiet->count() }} {{ $quiet->count() === 1 ? 'grade has' : 'grades have' }} no assessments with results this term
                            ({{ $quiet->pluck('name')->take(5)->implode(', ') }}{{ $quiet->count() > 5 ? '…' : '' }}).
                        @endif
                        @if ($assessments['empty'] > 0)
                            @if ($quiet->isNotEmpty())<br>@endif
                            {{ $assessments['empty'] }} of {{ $assessments['total'] }} assessments created this term have no results recorded yet.
                        @endif
                    </div>
                </div>
            @endif
            @php $tr = \App\Support\Transport\Transport::snapshot(); @endphp
            @if ($tr['incidents'] > 0 || $tr['expired'] > 0 || $tr['blocked'] > 0)<div class="sm-alert"><div>School bus:
                @if ($tr['incidents'] > 0){{ $tr['incidents'] }} open {{ $tr['incidents'] === 1 ? 'incident' : 'incidents' }}. @endif
                @if ($tr['expired'] > 0){{ $tr['expired'] }} {{ $tr['expired'] === 1 ? 'document has' : 'documents have' }} expired. @endif
                @if ($tr['blocked'] > 0){{ $tr['blocked'] }} {{ $tr['blocked'] === 1 ? 'vehicle is' : 'vehicles are' }} blocked. @endif
                <a href="{{ route('transport.index') }}">Open Transport</a>.</div></div>@endif
            @php $corrections = \App\Models\ReportOverride::where('status', 'requested')->count(); @endphp
            @if ($corrections > 0)<div class="sm-alert"><div>{{ $corrections }} report card {{ $corrections === 1 ? 'correction is' : 'corrections are' }} waiting for your approval. <a href="{{ route('freeze.index') }}">Review</a>.</div></div>@endif
            @php $wf = \App\Support\Welfare\Welfare::snapshot(auth()->user()); @endphp
            @if ($wf['untriaged'] > 0 || $wf['overdue'] > 0 || $wf['critical'] > 0)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div>Welfare:
                        @if ($wf['untriaged'] > 0){{ $wf['untriaged'] }} {{ $wf['untriaged'] === 1 ? 'concern needs' : 'concerns need' }} reviewing. @endif
                        @if ($wf['overdue'] > 0){{ $wf['overdue'] }} case {{ $wf['overdue'] === 1 ? 'review is' : 'reviews are' }} overdue. @endif
                        @if ($wf['critical'] > 0){{ $wf['critical'] }} high-priority {{ $wf['critical'] === 1 ? 'case is' : 'cases are' }} open. @endif
                        <a href="{{ route('welfare.index') }}">Open Welfare</a>.</div>
                </div>
            @endif
            @php $fin = \App\Support\Finance::snapshot(); @endphp
            @if ($fin['pending_count'] > 0 || $fin['requisitions_new'] > 0 || $fin['payroll_submitted'] > 0 || $fin['statements_pending'] > 0)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div>
                        @if ($fin['pending_count'] > 0){{ $fin['pending_count'] }} {{ $fin['pending_count'] === 1 ? 'expense' : 'expenses' }} (KES {{ number_format($fin['pending_amount']) }}) {{ $fin['pending_count'] === 1 ? 'is' : 'are' }} waiting for your approval. <a href="{{ route('expenses.index', ['status' => 'pending']) }}">Review</a>. @endif
                        @if ($fin['assets']['disposals'] > 0)An asset disposal is waiting for your approval. <a href="{{ route('assets.index', ['status' => 'disposal_requested']) }}">Review</a>. @endif
                        @if ($fin['sponsor']['proposed'] > 0)A sponsorship is waiting for your approval.|| $fin['assets']['disposals'] > 0 <a href="{{ route('sponsor.index', ['status' => 'proposed']) }}">Review</a>. @endif
                        @if ($fin['statements_pending'] > 0)A financial statement is waiting for your approval. <a href="{{ route('statements.index') }}">Review</a>. @endif
                        @if ($fin['payroll_submitted'] > 0)A payroll is waiting for your approval. <a href="{{ route('payroll.index') }}">Review</a>. @endif
                        @if ($fin['requisitions_new'] > 0){{ $fin['requisitions_new'] }} {{ $fin['requisitions_new'] === 1 ? 'request for materials is' : 'requests for materials are' }} waiting. <a href="{{ route('requisitions.index', ['status' => 'pending']) }}">Review</a>. @endif
                    </div>
                </div>
            @endif
            @php $awaitingAnnouncements = \App\Support\Notify\AnnouncementReview::pendingCount(); @endphp
            @if ($awaitingAnnouncements > 0)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div>{{ $awaitingAnnouncements }} {{ $awaitingAnnouncements === 1 ? 'announcement is' : 'announcements are' }} waiting for your approval before parents see {{ $awaitingAnnouncements === 1 ? 'it' : 'them' }}.
                        <a href="{{ route('announce.index', ['status' => 'pending']) }}">Review {{ $awaitingAnnouncements === 1 ? 'it' : 'them' }}</a>.</div>
                </div>
            @endif
            @php $awaitingPlans = \App\Models\LessonPlan::where('status', 'submitted')->count(); @endphp
            @if ($awaitingPlans > 0)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div>{{ $awaitingPlans }} lesson {{ $awaitingPlans === 1 ? 'plan is' : 'plans are' }} waiting for your review.
                        <a href="{{ route('lessons.plans', ['status' => 'submitted']) }}">Review them</a>
                        &middot; <a href="{{ route('lessons.coverage', ['tab' => 'monitoring']) }}">This week's monitoring</a>.</div>
                </div>
            @endif
            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Meeting Expectations</p>
                    <p class="sm-stat-value">{{ $n ? $overall['meeting'] . '%' : '-' }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Results Recorded</p>
                    <p class="sm-stat-value">{{ number_format($n) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Topics Needing Attention</p>
                    <p class="sm-stat-value">{{ $concerns }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Learners Needing Support</p>
                    <p class="sm-stat-value">{{ $support->count() }}</p>
                </div></div>
            </div>

            <div class="sm-dash-grid" style="margin-bottom: 24px;">

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Learning Areas</h2>
                            <p>Term {{ $term }} &middot; weakest first</p>
                        </div>
                    </div>

                    @if ($areas->isEmpty())
                        <div class="sm-empty" style="padding: 40px 20px;">
                            <h3>No results this term yet</h3>
                            <p>Performance appears here once teachers record assessment results.</p>
                        </div>
                    @else
                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 620px;">
                                <thead>
                                    <tr>
                                        <th>Learning area</th>
                                        <th style="min-width: 170px;">Distribution</th>
                                        <th>Meeting</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($areas->take(8) as $g)
                                        @php $subject = $lookups['subjects']->get($g['subject']); @endphp
                                        <tr>
                                            <td>
                                                <a href="{{ $drill($g['subject']) }}" class="sm-name" style="text-decoration: none;">{{ $subject?->name }}</a>
                                                <div class="sm-meta">{{ $subject?->level_short }} &middot; {{ $g['n'] }} results</div>
                                            </td>
                                            <td>@include('analysis._bar', ['g' => $g])</td>
                                            <td>@include('analysis._meeting', ['g' => $g])</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);">
                            @include('analysis._legend')
                        </div>
                    @endif
                </div>

                <div>

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Attendance</h2>
                                <p>{{ $attendance['marked'] }} of {{ $attendance['sections'] }} registers taken today</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            <div class="sm-kv"><span>Today</span><span>{{ $attendance['today'] !== null ? $attendance['today'] . '%' : 'No registers yet' }}</span></div>
                            <div class="sm-kv"><span>Term {{ $term }} so far</span><span>{{ $attendance['term'] !== null ? $attendance['term'] . '%' : '-' }}</span></div>

                            @if ($attendance['lowest']->isNotEmpty())
                                <p class="sm-detail-label" style="margin: 16px 0 4px;">Lowest attendance by grade</p>
                                @foreach ($attendance['lowest'] as $classId => $rate)
                                    <div class="sm-kv">
                                        <span>{{ $lookups['classes']->get($classId)?->name ?? 'Unknown' }}</span>
                                        <span>{{ $rate }}%</span>
                                    </div>
                                @endforeach
                            @endif

                            <a href="{{ route('attendance.summary') }}" class="sm-btn sm-btn-outline" style="width: 100%; margin-top: 14px;">Attendance Summary</a>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Report Comments</h2>
                                <p>Term {{ $term }}, {{ $year }} &middot; {{ $cp['learners'] }} active learners</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            <div class="sm-progress-label"><span>Class teachers</span><span>{{ $cp['class'] }} / {{ $cp['learners'] }}</span></div>
                            <div class="sm-progress"><span style="width: {{ $pct($cp['class'], $cp['learners']) }}%"></span></div>

                            <div class="sm-progress-label" style="margin-top: 14px;"><span>Your comments</span><span>{{ $cp['head'] }} / {{ $cp['learners'] }}</span></div>
                            <div class="sm-progress"><span style="width: {{ $pct($cp['head'], $cp['learners']) }}%"></span></div>

                            <a href="{{ route('reports.comments') }}" class="sm-btn" style="width: 100%; margin-top: 16px;">Write Head Teacher Comments</a>
                        </div>
                    </div>

                </div>
            </div>

            <div class="sm-dash-grid" style="margin-bottom: 24px;">

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Topics Needing Attention</h2>
                            <p>The sub-strands learners find hardest</p>
                        </div>
                    </div>
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 560px;">
                            <thead>
                                <tr>
                                    <th>Sub-strand</th>
                                    <th>Grade</th>
                                    <th>Meeting</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($topics['concern']->take(6) as $g)
                                    @php
                                        $sub  = $lookups['subs']->get($g['sub']);
                                        $subj = $sub ? $lookups['subjects']->get($sub->strand?->subject_id) : null;
                                    @endphp
                                    <tr>
                                        <td>
                                            @if ($subj)
                                                <a href="{{ $drill($subj->id, ['school_class_id' => $g['class']]) }}" class="sm-name" style="text-decoration: none;">{{ trim(($sub->code ?? '') . ' ' . $sub->name) }}</a>
                                            @else
                                                <span class="sm-name">Unknown topic</span>
                                            @endif
                                            <div class="sm-meta">{{ $subj?->name }}</div>
                                            @if ($subj && $sub)
                                                <a href="{{ route('remedial.suggest', ['pair' => $g['class'] . '-' . $subj->id, 'sub' => $sub->id, 'year' => $year, 'term' => $term]) }}#learners"
                                                   style="font-size: 12px; font-weight: 600; color: var(--sm-primary);">Plan support &rarr;</a>
                                            @endif
                                        </td>
                                        <td>{{ $lookups['classes']->get($g['class'])?->name }}</td>
                                        <td>@include('analysis._meeting', ['g' => $g])</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3">
                                            <div class="sm-empty" style="padding: 32px 20px;">
                                                <h3>Nothing flagged</h3>
                                                <p>No topic with {{ Analysis::MIN_RESULTS }}+ results is below {{ Analysis::WATCH }}% meeting expectations.</p>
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
                            <h2>Learners Needing Support</h2>
                            <p>{{ $support->count() }} flagged this term</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        @forelse ($support->take(6) as $l)
                            @php $s = $l['student']; @endphp
                            <div class="sm-kv">
                                <span>
                                    <a href="{{ route('reports.student', ['student' => $s->id, 'term' => $term, 'year' => $year]) }}"
                                       style="color: var(--sm-primary); font-weight: 600; text-decoration: none;">{{ $s->full_name }}</a><br>
                                    <small>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }} &middot; {{ $l['n'] }} results</small>
                                </span>
                                <span>{{ $l['meeting'] }}% meeting</span>
                            </div>
                        @empty
                            <p class="sm-meta" style="margin: 0;">No learner is currently flagged.</p>
                        @endforelse

                        @if ($support->count() > 6)
                            <a href="{{ route('analysis.index', $qs) }}" class="sm-btn sm-btn-outline" style="width: 100%; margin-top: 14px;">See all {{ $support->count() }}</a>
                        @endif
                    </div>
                </div>

            </div>

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Grades at a Glance</h2>
                        <p>Performance and attendance for Term {{ $term }}</p>
                    </div>
                </div>
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 860px;">
                        <thead>
                            <tr>
                                <th>Grade</th>
                                <th>Assessments</th>
                                <th>Learners</th>
                                <th style="min-width: 190px;">Distribution</th>
                                <th>Meeting</th>
                                <th>Attendance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($grades as $g)
                                @php $att = $attendance['byClass']->get($g['class']); @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('analysis.index', array_merge($qs, ['school_class_id' => $g['class']])) }}" class="sm-name" style="text-decoration: none;">
                                            {{ $lookups['classes']->get($g['class'])?->name }}
                                        </a>
                                    </td>
                                    <td>{{ $g['assessments'] }}</td>
                                    <td>{{ $g['learners'] }}</td>
                                    <td>@include('analysis._bar', ['g' => $g])</td>
                                    <td>@include('analysis._meeting', ['g' => $g])</td>
                                    <td>{{ $att !== null ? $att . '%' : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="sm-empty" style="padding: 32px 20px;">
                                            <h3>No results recorded this term</h3>
                                            <p>Grades appear here once assessments have results.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @php $remedial = \App\Support\Remedial::overview(); @endphp
            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div class="sm-panel-head-row">
                        <div>
                            <h2>Remedial Support</h2>
                            <p>{{ $remedial['running'] }} running &middot; {{ $remedial['planned'] }} planned &middot; {{ $remedial['supported'] }} learners in support &middot; {{ $remedial['improved'] }} improved this year</p>
                        </div>
                        <a href="{{ route('remedial.groups') }}" class="sm-btn sm-btn-sm sm-btn-light">All Groups</a>
                    </div>
                </div>
                <div class="sm-panel-body">
                    @if ($remedial['gaps']->isEmpty())
                        <p class="sm-meta" style="margin: 0;">Every topic that needs attention has a support group, or none is flagged.</p>
                    @else
                        <p class="sm-detail-label" style="margin-bottom: 6px;">Topics needing attention with no support group</p>
                        @foreach ($remedial['gaps']->take(5) as $g)
                            <div class="sm-kv">
                                <span>
                                    {{ trim(($g['sub_model']?->code ?? '') . ' ' . ($g['sub_model']?->name ?? 'Unknown')) }}<br>
                                    <small>{{ $g['subject_model']?->name }} &middot; {{ $g['class_model']?->name }} &middot; {{ $g['meeting'] }}% meeting</small>
                                </span>
                                @if ($g['subject_model'])
                                    <a href="{{ route('remedial.suggest', ['pair' => $g['class'] . '-' . $g['subject_model']->id, 'sub' => $g['sub'], 'year' => $remedial['year'], 'term' => $remedial['term']]) }}#learners"
                                       class="sm-btn sm-btn-sm">Plan support</a>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
            @php
                [$rpTerm, $rpYear] = \App\Support\FeeBilling::defaultPeriod();
                $rp = \App\Support\ReportRelease::overview($rpTerm, $rpYear)->filter(fn ($r) => $r['learners'] > 0);
                $rpReady = $rp->filter(fn ($r) => ! $r['published'] && in_array($r['state'], ['ready', 'warn'], true))->count();
            @endphp
            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div class="sm-panel-head-row">
                        <div>
                            <h2>Report Cards</h2>
                            <p>Term {{ $rpTerm }}, {{ $rpYear }} &middot; {{ $rp->where('published', true)->count() }} of {{ $rp->count() }} grades published</p>
                        </div>
                        <a href="{{ route('reports.release', ['term' => $rpTerm, 'year' => $rpYear]) }}" class="sm-btn sm-btn-sm sm-btn-light">Publish Report Cards</a>
                    </div>
                </div>
                <div class="sm-panel-body">
                    @if ($rpReady > 0)
                        <p class="sm-meta" style="margin: 0;">{{ $rpReady }} {{ $rpReady === 1 ? 'grade has' : 'grades have' }} results and can be published.</p>
                    @elseif ($rp->isNotEmpty() && $rp->where('published', true)->count() === $rp->count())
                        <p class="sm-meta" style="margin: 0;">Every grade is published for this term.</p>
                    @else
                        <p class="sm-meta" style="margin: 0;">No grade is ready yet. Results are still being recorded.</p>
                    @endif
                </div>
            </div>
            <div class="sm-quick sm-quick-4">
                <a href="{{ route('analysis.index') }}" class="sm-quick-item"><h3>Performance Analysis</h3><p>Topics, grades and learners</p></a>
                <a href="{{ route('reports.index') }}" class="sm-quick-item"><h3>Report Cards</h3><p>View and print</p></a>
                <a href="{{ route('reports.comments') }}" class="sm-quick-item"><h3>Head Teacher Comments</h3><p>Write this term's remarks</p></a>
                <a href="{{ route('attendance.summary') }}" class="sm-quick-item"><h3>Attendance</h3><p>Summary by section</p></a>
            </div>

        </div>
    </div>
</x-app-layout>
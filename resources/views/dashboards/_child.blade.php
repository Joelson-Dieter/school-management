@php
    use App\Support\Cbc;
    use App\Support\Money;

    $att  = $o['attendance'];
    $card = $o['card'];
@endphp

<div class="sm-stats">
    <div class="sm-stat"><div>
        <p class="sm-stat-label">Attendance (Term {{ $o['term'] }})</p>
        <p class="sm-stat-value">{{ $att['rate'] !== null ? $att['rate'] . '%' : '-' }}</p>
    </div></div>
    <div class="sm-stat"><div>
        <p class="sm-stat-label">Days Absent</p>
        <p class="sm-stat-value">{{ $att['absent'] }}</p>
    </div></div>
    <div class="sm-stat"><div>
        <p class="sm-stat-label">Overall Level</p>
        <p class="sm-stat-value">{{ $card['level'] ?? '-' }}</p>
    </div></div>
    <div class="sm-stat"><div>
        <p class="sm-stat-label">Learning Areas Assessed</p>
        <p class="sm-stat-value">{{ $card['assessed'] ?? 0 }}</p>
    </div></div>
</div>

<div class="sm-dash-grid" style="margin-bottom: 24px;">

    @include('dashboards._lessons', [
        'lessons'  => $o['lessons'],
        'dayLabel' => $o['dayLabel'],
        'isToday'  => $o['isToday'],
        'mode'     => 'child',
    ])

    <div class="sm-panel">
        <div class="sm-panel-head">
            <div>
                <h2>{{ $student->first_name }}'s Class</h2>
                <p>{{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}</p>
            </div>
        </div>
        <div class="sm-panel-body">
            <div class="sm-kv"><span>Admission no</span><span>{{ $student->admission_no }}</span></div>
            <div class="sm-kv"><span>Class teacher</span><span>{{ $student->section?->classTeacher?->user?->name ?? 'Not assigned' }}</span></div>

            <div class="sm-stack" style="margin-top: 18px;">
                <a href="{{ route('portal.report', $student) }}" class="sm-btn">Report Card</a>
                @php $newReport = \App\Support\ReportRelease::recentFor($student); @endphp
                <a href="{{ $newReport ? route('portal.report', [$student, 'term' => $newReport->term, 'year' => $newReport->year]) : route('portal.report', $student) }}" class="sm-btn">
                    Report Card
                    @if ($newReport)<span class="sm-badge sm-badge-light" style="margin: 0 0 0 6px; padding: 1px 8px; font-size: 11px;">New</span>@endif
                </a>
                <a href="{{ route('portal.timetable', $student) }}" class="sm-btn sm-btn-outline">Weekly Timetable</a>
                @if ($showFees)
                    <a href="{{ route('portal.fees', $student) }}" class="sm-btn sm-btn-outline">Fee Statement</a>
                                    @include('portal._transport_card', ['student' => $student])
                @endif
            </div>
        </div>
    </div>

</div>

<div class="sm-dash-grid">

    <div class="sm-panel">
        <div class="sm-panel-head">
            <div>
                <h2>Latest Results</h2>
                <p>Most recent CBC assessments</p>
            </div>
        </div>

        <div class="sm-table-wrap">
            <table class="sm-table" style="min-width: 560px;">
                <thead>
                    <tr>
                        <th>Learning area</th>
                        <th>Assessment</th>
                        <th>Date</th>
                        <th>Level</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($o['results'] as $r)
                        @php $info = Cbc::ratingInfo($r->level); @endphp
                        <tr>
                            <td><strong>{{ $r->assessment?->subject?->name }}</strong></td>
                            <td>
                                {{ $r->assessment?->title }}
                                @if ($r->assessment?->subStrand)
                                    <div class="sm-meta">{{ $r->assessment->subStrand->name }}</div>
                                @endif
                            </td>
                            <td>{{ $r->assessment?->assessed_on?->format('d M') }}</td>
                            <td>
                                <span class="sm-badge {{ Cbc::badgeClass($r->level) }}" title="{{ $info['label'] ?? '' }}">{{ $r->level }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="sm-empty" style="padding: 36px 20px;">
                                    <h3>No results yet</h3>
                                    <p>Results appear here once teachers record them.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="sm-panel">
            <div class="sm-panel-head">
                <div>
                    <h2>Attendance</h2>
                    <p>Term {{ $o['term'] }}, {{ $o['year'] }} &middot; {{ $att['marked'] }} {{ $att['marked'] === 1 ? 'day' : 'days' }} recorded</p>
                </div>
            </div>
            <div class="sm-panel-body">
                <div class="sm-dist">
                    <div class="sm-dist-item"><strong>{{ $att['present'] }}</strong><span>Present</span></div>
                    <div class="sm-dist-item"><strong>{{ $att['late'] }}</strong><span>Late</span></div>
                    <div class="sm-dist-item"><strong>{{ $att['absent'] }}</strong><span>Absent</span></div>
                    <div class="sm-dist-item"><strong>{{ $att['excused'] }}</strong><span>Excused</span></div>
                </div>

                @if ($o['missed']->isNotEmpty())
                    <p class="sm-detail-label" style="margin: 18px 0 4px;">Recent absences and late arrivals</p>
                    @foreach ($o['missed'] as $m)
                        <div class="sm-kv">
                            <span>{{ \Carbon\Carbon::parse($m->date)->format('D, d M') }}</span>
                            <span>{{ ucfirst($m->status) }}</span>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
        @if ($showFees)
            @include('portal._support_card', ['student' => $student])
        @endif
        @if ($showFees && $o['fees'])
            @php $fees = $o['fees']; @endphp
            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Fees</h2>
                        <p>Outstanding balance</p>
                    </div>
                </div>
                <div class="sm-panel-body">
                    <p class="sm-big">{{ Money::format($fees['balance']) }}</p>

                    <div style="margin-top: 14px;">
                        @if ($fees['balance'] <= 0)
                            <span class="sm-badge sm-badge-graduated">Fully paid</span>
                        @elseif ($fees['overdue'])
                            <span class="sm-badge sm-badge-active">Overdue</span>
                        @else
                            <span class="sm-badge sm-badge-transferred">Balance due</span>
                        @endif
                    </div>

                    <div style="margin-top: 14px;">
                        @if ($fees['balance'] > 0 && $fees['nextDue'])
                            <div class="sm-kv"><span>Due date</span><span>{{ $fees['nextDue']->format('d M Y') }}</span></div>
                        @endif
                        @if ($fees['last'])
                            <div class="sm-kv">
                                <span>Last payment</span>
                                <span>{{ Money::format($fees['last']->amount, false) }} on {{ $fees['last']->paid_on->format('d M') }}</span>
                            </div>
                        @endif
                    </div>
                    @if ($fees['balance'] > 0)
                        @include('fees._mpesa_how', ['student' => $student])
                    @endif
                    <a href="{{ route('portal.fees', $student) }}" class="sm-btn sm-btn-outline" style="width: 100%; margin-top: 14px;">
                        View Fee Statement
                    </a>
                </div>
            </div>
        @endif
    </div>

</div>
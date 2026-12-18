@php
    use App\Support\Cbc;
    use App\Support\ReportCard;

    [$termFrom, $termTo] = ReportCard::termDates($term, $year);
    $att = $card['attendance'];
@endphp

<div class="sm-report">

    <div class="sm-report-head">
        <div>
            <h2>{{ config('app.name', 'School Management') }}</h2>
            <p>Learner Progress Report &middot; Competency Based Curriculum</p>
        </div>
        <div class="sm-right">
            <h2 style="font-size: 16px;">Term {{ $term }}, {{ $year }}</h2>
            <p>{{ $class->level ? Cbc::SHORT_LEVELS[$class->level] : '' }}</p>
        </div>
    </div>

    <div class="sm-report-body">

        <div class="sm-report-info">
            <div>
                <p class="sm-detail-label">Learner</p>
                <p class="sm-detail-value">{{ $student->full_name }}</p>
            </div>
            <div>
                <p class="sm-detail-label">Admission no</p>
                <p class="sm-detail-value">{{ $student->admission_no }}</p>
            </div>
            <div>
                <p class="sm-detail-label">Grade</p>
                <p class="sm-detail-value">{{ $class->name }} {{ $student->section?->name }}</p>
            </div>
            <div>
                <p class="sm-detail-label">Date printed</p>
                <p class="sm-detail-value">{{ now()->format('d M Y') }}</p>
            </div>
        </div>

        @if (empty($card['subjects']))
            <p class="sm-meta">No learning areas or assessments have been recorded for this grade yet.</p>
        @else
            <table class="sm-report-table">
                <thead>
                    <tr>
                        <th style="width: 30%;">Learning area</th>
                        <th>Assessments</th>
                        <th>Average points</th>
                        <th>Level</th>
                        <th style="width: 32%;">Teacher's remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($card['subjects'] as $row)
                        <tr>
                            <td><strong>{{ $row['subject']->name }}</strong></td>
                            @if ($row['assessed'])
                                <td>{{ $row['count'] }}</td>
                                <td>{{ $row['average'] }}</td>
                                <td>
                                    <span class="sm-badge {{ Cbc::badgeClass($row['level']) }}">{{ $row['level'] }}</span>
                                </td>
                                <td>{{ $row['remark'] }}</td>
                            @else
                                <td colspan="4" class="sm-meta">Not assessed this term</td>
                            @endif
                        </tr>

                        @if ($row['assessed'])
                            @foreach ($row['strands'] as $strand)
                                <tr class="sm-report-sub">
                                    <td colspan="2">{{ $strand['name'] }}</td>
                                    <td>{{ $strand['average'] }}</td>
                                    <td>
                                        <span class="sm-badge {{ Cbc::badgeClass($strand['level']) }}"
                                              style="padding: 2px 9px; font-size: 11px;">{{ $strand['level'] }}</span>
                                    </td>
                                    <td>{{ $strand['count'] }} {{ $strand['count'] === 1 ? 'assessment' : 'assessments' }}</td>
                                </tr>
                            @endforeach
                        @endif
                    @endforeach
                </tbody>
            </table>

            @if ($card['assessed'] > 0)
                <div class="sm-report-total">
                    <div>
                        <strong>{{ $card['total'] }} / {{ $card['max'] }}</strong>
                        <span>Total points ({{ $card['assessed'] }} learning {{ $card['assessed'] === 1 ? 'area' : 'areas' }})</span>
                    </div>
                    <div>
                        <strong>{{ $card['average'] }}</strong>
                        <span>Average points</span>
                    </div>
                    <div>
                        <strong>{{ $card['level'] }}</strong>
                        <span>Overall level</span>
                    </div>
                </div>
            @endif
        @endif

        {{-- Attendance --}}
        <div style="margin-top: 24px;">
            <p class="sm-detail-label">
                Attendance &middot; {{ $termFrom->format('d M') }} to {{ $termTo->format('d M Y') }}
            </p>

            @if ($att['marked'] === 0)
                <p class="sm-meta" style="margin: 4px 0 0;">No attendance has been recorded for this term.</p>
            @else
                <div class="sm-report-total" style="margin-top: 8px;">
                    <div style="min-width: 110px;">
                        <strong>{{ $att['marked'] }}</strong>
                        <span>Days marked</span>
                    </div>
                    <div style="min-width: 110px;">
                        <strong>{{ $att['present'] }}</strong>
                        <span>Present</span>
                    </div>
                    <div style="min-width: 110px;">
                        <strong>{{ $att['late'] }}</strong>
                        <span>Late</span>
                    </div>
                    <div style="min-width: 110px;">
                        <strong>{{ $att['absent'] }}</strong>
                        <span>Absent</span>
                    </div>
                    <div style="min-width: 110px;">
                        <strong>{{ $att['excused'] }}</strong>
                        <span>Excused</span>
                    </div>
                    <div style="min-width: 110px;">
                        <strong>{{ $att['rate'] }}%</strong>
                        <span>Attendance rate</span>
                    </div>
                </div>
            @endif
        </div>
        {{-- Learning evidence and extra support --}}
        @include('reports._evidence', ['card' => $card, 'student' => $student])
        @php $revisionNote = \App\Support\Freeze\Freeze::revisionNote((int) $class->id, (int) $term, (int) $year); @endphp
        @if ($revisionNote)<p class="sm-meta" style="margin: 0 0 10px;">{{ $revisionNote }}</p>@endif
        {{-- Comments --}}
        <div class="sm-comments">
            <div class="sm-comment">
                <p class="sm-detail-label">Class teacher's comment</p>
                @if (filled($card['comments']['class_teacher']))
                    <p class="sm-comment-text">{{ $card['comments']['class_teacher'] }}</p>
                @else
                    <div class="sm-comment-blank"></div>
                    <div class="sm-comment-blank"></div>
                @endif
            </div>

            <div class="sm-comment">
                <p class="sm-detail-label">Head teacher's comment</p>
                @if (filled($card['comments']['head_teacher']))
                    <p class="sm-comment-text">{{ $card['comments']['head_teacher'] }}</p>
                @else
                    <div class="sm-comment-blank"></div>
                    <div class="sm-comment-blank"></div>
                @endif
            </div>
        </div>

        <div class="sm-key">
            @foreach ($ratings as $code => $rating)
                <span><strong>{{ $code }}</strong> {{ $rating['label'] }} ({{ $rating['range'] }}, {{ $rating['points'] }} pts)</span>
            @endforeach
        </div>

        <div class="sm-sign">
                        <div>
                Class teacher's signature
                @if ($student->section?->classTeacher?->user?->name)
                    <br><strong style="color: var(--sm-text);">{{ $student->section->classTeacher->user->name }}</strong>
                @endif
            </div>
            <div>Head teacher's signature &amp; stamp</div>
            <div>Parent / guardian's signature</div>
        </div>

    </div>
</div>
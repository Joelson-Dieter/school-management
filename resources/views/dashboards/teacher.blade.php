<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            @include('dashboards._top')

            @if (! $teacher)
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No teacher profile found</h3>
                        <p>Your login is not linked to a teacher record. Please ask the administrator to check your account.</p>
                    </div>
                </div>
            @else

                @php
                    $chips = [$teacher->staff_no, $classCount . ' ' . ($classCount === 1 ? 'class' : 'classes')];
                    if ($classSection) {
                        array_unshift($chips, 'Class teacher: ' . $classSection->schoolClass?->name . ' ' . $classSection->name);
                    }
                    $pending = $registers->where('done', false)->count();
                @endphp

                @include('dashboards._hero', [
                    'subtitle' => now()->format('l, d F Y') . ($isToday ? '' : ' · enjoy the weekend'),
                    'chips'    => $chips,
                    'action'   => ['url' => route('assessments.create'), 'label' => 'New Assessment'],
                ])

                <div class="sm-stats">
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">{{ $isToday ? 'Lessons Today' : 'Lessons Monday' }}</p>
                        <p class="sm-stat-value">{{ $lessons->count() }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">My Classes</p>
                        <p class="sm-stat-value">{{ $classCount }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Registers To Take</p>
                        <p class="sm-stat-value">{{ $pending }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Awaiting Results</p>
                        <p class="sm-stat-value">{{ $awaiting }}</p>
                    </div></div>
                </div>

                <div class="sm-dash-grid" style="margin-bottom: 24px;">

                    @include('dashboards._lessons', [
                        'lessons'  => $lessons,
                        'dayLabel' => $dayLabel,
                        'isToday'  => $isToday,
                        'mode'     => 'teacher',
                    ])

                    <div>

                        <div class="sm-panel">
                            <div class="sm-panel-head">
                                <div>
                                    <h2>Registers</h2>
                                    <p>{{ $isToday ? 'Sections to mark today' : 'No registers on weekends' }}</p>
                                </div>
                            </div>

                            @forelse ($registers as $r)
                                <div class="sm-todo {{ $r['done'] ? 'is-done' : '' }}">
                                    <div class="sm-todo-icon">
                                        @if ($r['done'])
                                            <svg fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        @endif
                                    </div>
                                    <div class="sm-todo-text">
                                        <strong>{{ $r['section']->schoolClass?->name }} {{ $r['section']->name }}</strong>
                                        <span>{{ $r['mine'] ? 'Your class' : 'You teach here today' }}{{ $r['done'] ? ' · taken' : '' }}</span>
                                    </div>
                                    <a href="{{ route('attendance.index', ['section_id' => $r['section']->id, 'date' => today()->format('Y-m-d')]) }}"
                                       class="sm-btn sm-btn-sm {{ $r['done'] ? 'sm-btn-outline' : '' }}">
                                        {{ $r['done'] ? 'Review' : 'Take' }}
                                    </a>
                                </div>
                            @empty
                                <div class="sm-empty" style="padding: 32px 20px;">
                                    <h3>Nothing to mark</h3>
                                    <p>{{ $isToday ? 'You have no sections to register today.' : 'Registers are taken on school days.' }}</p>
                                </div>
                            @endforelse
                        </div>

                        @if ($classSection)
                            <div class="sm-panel">
                                <div class="sm-panel-head">
                                    <div>
                                        <h2>My Class</h2>
                                        <p>{{ $classSection->schoolClass?->name }} {{ $classSection->name }} &middot; {{ $classSection->students_count }} learners</p>
                                    </div>
                                </div>
                                <div class="sm-panel-body">
                                    @if ($classAttendance && $classAttendance['taken'])
                                        <div class="sm-dist">
                                            <div class="sm-dist-item"><strong>{{ $classAttendance['present'] }}</strong><span>Present</span></div>
                                            <div class="sm-dist-item"><strong>{{ $classAttendance['late'] }}</strong><span>Late</span></div>
                                            <div class="sm-dist-item"><strong>{{ $classAttendance['absent'] }}</strong><span>Absent</span></div>
                                        </div>
                                    @else
                                        <p class="sm-meta" style="margin: 0 0 4px;">Today's register has not been taken yet.</p>
                                    @endif

                                    <div class="sm-stack" style="margin-top: 16px;">
                                        <a href="{{ route('reports.comments', ['school_class_id' => $classSection->school_class_id, 'section_id' => $classSection->id]) }}"
                                           class="sm-btn sm-btn-outline">Write Report Comments</a>
                                        <a href="{{ route('reports.index', ['school_class_id' => $classSection->school_class_id, 'section_id' => $classSection->id]) }}"
                                           class="sm-btn sm-btn-outline">Report Cards</a>
                                    </div>
                                </div>
                            </div>
                        @endif

                    </div>
                </div>

                <div class="sm-dash-grid" style="margin-bottom: 24px;">

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>My Classes and Learning Areas</h2>
                                <p>What you teach</p>
                            </div>
                        </div>
                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 480px;">
                                <thead>
                                    <tr>
                                        <th>Grade</th>
                                        <th>Section</th>
                                        <th>Learning area</th>
                                        <th>Lessons / week</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($assignments as $a)
                                        <tr>
                                            <td><strong>{{ $a->schoolClass?->name }}</strong></td>
                                            <td>{{ $a->section?->name ?? 'All sections' }}</td>
                                            <td>{{ $a->subject?->name }}</td>
                                            <td>{{ $a->subject?->lessons_per_week }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4">
                                                <div class="sm-empty" style="padding: 32px 20px;">
                                                    <h3>No assignments yet</h3>
                                                    <p>The administrator will assign you to classes and learning areas.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Recent Assessments</h2>
                                <p>Your latest five</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            @forelse ($recent as $a)
                                <div class="sm-kv">
                                    <span>
                                        <a href="{{ route('assessments.show', $a) }}" style="color: var(--sm-primary); font-weight: 600; text-decoration: none;">{{ $a->title }}</a><br>
                                        <small>{{ $a->schoolClass?->name }} {{ $a->section?->name }} · {{ $a->subject?->name }}</small>
                                    </span>
                                    <span>
                                        @if ($a->results_count === 0)
                                            <span class="sm-badge sm-badge-transferred">No results</span>
                                        @else
                                            {{ $a->results_count }} recorded
                                        @endif
                                    </span>
                                </div>
                            @empty
                                <p class="sm-meta" style="margin: 0;">You have not created any assessments yet.</p>
                            @endforelse
                        </div>
                    </div>

                </div>

                <div class="sm-quick sm-quick-4">
                    <a href="{{ route('attendance.index') }}" class="sm-quick-item">
                        <h3>Take Attendance</h3>
                        <p>Mark today's register</p>
                    </a>
                    <a href="{{ route('assessments.create') }}" class="sm-quick-item">
                        <h3>New Assessment</h3>
                        <p>Record CBC results</p>
                    </a>
                    <a href="{{ route('timetable.teacher') }}" class="sm-quick-item">
                        <h3>My Timetable</h3>
                        <p>Your full week</p>
                    </a>
                    <a href="{{ route('reports.index') }}" class="sm-quick-item">
                        <h3>Report Cards</h3>
                        <p>View and print</p>
                    </a>
                </div>

            @endif

        </div>
    </div>
</x-app-layout>
<x-app-layout>
    @php
        $prev = $monday->copy()->subWeek()->toDateString();
        $next = $monday->copy()->addWeek()->toDateString();
        $keep = array_filter(['teacher_id' => $teacher?->id]);
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Week Planner</h1>
                    <p class="sm-subtitle">
                        {{ $monday->format('d M') }} to {{ $monday->copy()->addDays(4)->format('d M Y') }}
                        @if ($teacher) &middot; {{ $teacher->user?->name }} @endif
                    </p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('lessons.week', $keep + ['week' => $prev]) }}" class="sm-btn sm-btn-outline">&larr; Previous</a>
                    <a href="{{ route('lessons.week', $keep) }}" class="sm-btn sm-btn-outline">This Week</a>
                    <a href="{{ route('lessons.week', $keep + ['week' => $next]) }}" class="sm-btn sm-btn-outline">Next &rarr;</a>
                    @if (\App\Support\LessonKit::teacher())
                        <a href="{{ route('lessons.plans.create') }}" class="sm-btn">New Lesson Plan</a>
                    @endif
                </div>
            </div>

            @include('lessons._nav')
            @include('fees._alerts')

            @if ($leader)
                <form method="GET" action="{{ route('lessons.week') }}" class="sm-panel">
                    <input type="hidden" name="week" value="{{ $monday->toDateString() }}">
                    <div class="sm-filters" style="grid-template-columns: 1fr auto;">
                        <select name="teacher_id" class="sm-input">
                            <option value="">Select a teacher</option>
                            @foreach ($teachers as $t)
                                <option value="{{ $t->id }}" @selected($teacher && $teacher->id === $t->id)>{{ $t->user?->name }} ({{ $t->staff_no }})</option>
                            @endforeach
                        </select>
                        <button type="submit" class="sm-btn">Show Week</button>
                    </div>
                </form>
            @endif

            @if (! $teacher)
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>Choose a teacher</h3>
                        <p>Pick a teacher above to see their lessons for the week.</p>
                    </div>
                </div>
            @else

                <div class="sm-stats">
                    <div class="sm-stat"><div><p class="sm-stat-label">Timetabled Lessons</p><p class="sm-stat-value">{{ $stats['lessons'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Planned</p><p class="sm-stat-value">{{ $stats['planned'] }} / {{ $stats['lessons'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Delivered</p><p class="sm-stat-value">{{ $stats['delivered'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Not Delivered</p><p class="sm-stat-value">{{ $stats['missed'] }}</p></div></div>
                </div>

                @if ($stats['lessons'] === 0)
                    <div class="sm-alert">
                        <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                        <div>No lessons are timetabled for this teacher. The planner follows the timetable. You can still write plans and records from the other tabs.</div>
                    </div>
                @endif

                @foreach ($days as $day)
                    @php $date = $day['date']; $isToday = $date->isToday(); $past = $date->lte(today()); @endphp

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div class="sm-panel-head-row">
                                <div>
                                    <h2>{{ $date->format('l, d F') }}</h2>
                                    <p>{{ $day['rows']->count() }} {{ $day['rows']->count() === 1 ? 'lesson' : 'lessons' }}</p>
                                </div>
                                @if ($isToday)<span class="sm-badge sm-badge-light" style="margin-top: 0;">Today</span>@endif
                            </div>
                        </div>

                        @forelse ($day['rows'] as $row)
                            @php
                                $e = $row['entry']; $plan = $row['plan']; $record = $row['record'];
                                $params = [
                                    'subject_id' => $e->subject_id, 'school_class_id' => $e->section->school_class_id,
                                    'section_id' => $e->section_id, 'time_slot_id' => $e->time_slot_id, 'date' => $date->toDateString(),
                                ];
                            @endphp

                            <div class="sm-lesson-row {{ $isToday ? '' : '' }}">
                                <div class="sm-lesson-time">{{ substr($e->timeSlot->start_time, 0, 5) }}<small>{{ substr($e->timeSlot->end_time, 0, 5) }}</small></div>

                                <div class="sm-lesson-main">
                                    <strong>{{ $e->section->schoolClass?->name }} {{ $e->section->name }} &middot; {{ $e->subject?->name }}</strong>
                                    <span>
                                        @if ($plan)
                                            {{ $plan->title }}{{ $plan->subStrand ? ' (' . $plan->subStrand->name . ')' : '' }}
                                        @else
                                            No lesson plan yet
                                        @endif
                                    </span>
                                </div>

                                <div style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                                    @if ($plan)
                                        @php [$pl, $pb] = $plan->statusMeta(); @endphp
                                        <span class="sm-badge {{ $pb }}">{{ $pl }}</span>
                                    @endif
                                    @if ($record)
                                        @php [$rl, $rb] = $record->statusMeta(); @endphp
                                        <span class="sm-badge {{ $rb }}">{{ $rl }}</span>
                                    @elseif ($past)
                                        <span class="sm-badge sm-badge-suspended">Not recorded</span>
                                    @endif
                                </div>

                                @if (! $leader || \App\Support\LessonKit::teacher()?->id === $teacher->id)
                                    <div class="sm-actions">
                                        @if ($plan)
                                            <a href="{{ route('lessons.plans.show', $plan) }}" class="sm-btn sm-btn-sm sm-btn-outline">Plan</a>
                                        @else
                                            <a href="{{ route('lessons.plans.create', $params) }}" class="sm-btn sm-btn-sm sm-btn-outline">Plan</a>
                                        @endif

                                        @if ($record)
                                            <a href="{{ route('lessons.records.edit', $record) }}" class="sm-btn sm-btn-sm">Record</a>
                                        @elseif ($past)
                                            <a href="{{ route('lessons.records.create', $plan ? ['plan' => $plan->id] : $params) }}" class="sm-btn sm-btn-sm">Record</a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="sm-empty" style="padding: 28px 20px;"><p>No lessons timetabled on this day.</p></div>
                        @endforelse
                    </div>
                @endforeach

                @if ($extra->isNotEmpty())
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Other Plans This Week</h2>
                                <p>Plans that do not match a timetabled slot</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            @foreach ($extra as $p)
                                @php [$pl, $pb] = $p->statusMeta(); @endphp
                                <div class="sm-kv">
                                    <span>
                                        <a href="{{ route('lessons.plans.show', $p) }}" style="color: var(--sm-primary); font-weight: 600; text-decoration: none;">{{ $p->title }}</a><br>
                                        <small>{{ $p->lesson_date->format('D, d M') }} &middot; {{ $p->subject?->name }}</small>
                                    </span>
                                    <span class="sm-badge {{ $pb }}">{{ $pl }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            @endif

        </div>
    </div>
</x-app-layout>
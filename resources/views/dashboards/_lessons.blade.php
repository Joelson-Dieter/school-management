<div class="sm-panel">
    <div class="sm-panel-head">
        <div>
            <h2>{{ $isToday ? "Today's Lessons" : $dayLabel . "'s Lessons" }}</h2>
            <p>
                {{ $isToday ? now()->format('l, d F Y') : 'No school today, so here is the next school day' }}
                @if ($lessons->isNotEmpty())
                    &middot; {{ $lessons->count() }} {{ $lessons->count() === 1 ? 'lesson' : 'lessons' }}
                @endif
            </p>
        </div>
    </div>

    @forelse ($lessons as $row)
        @php
            $e = $row['entry'];
            $state = $row['state'];
        @endphp
        <div class="sm-lesson-row {{ $state === 'now' ? 'is-now' : '' }} {{ $state === 'done' ? 'is-done' : '' }}">
            <div class="sm-lesson-time">
                {{ substr($e->timeSlot->start_time, 0, 5) }}
                <small>{{ substr($e->timeSlot->end_time, 0, 5) }}</small>
            </div>

            <div class="sm-lesson-main">
                @if ($mode === 'teacher')
                    <strong>{{ $e->section?->schoolClass?->name }} {{ $e->section?->name }}</strong>
                    <span>{{ $e->subject?->name }}{{ $e->room ? ' · Room ' . $e->room : '' }}</span>
                @else
                    <strong>{{ $e->subject?->name }}</strong>
                    <span>{{ $e->teacher?->user?->name }}{{ $e->room ? ' · Room ' . $e->room : '' }}</span>
                @endif
            </div>
            @if ($mode === 'teacher' && $isToday)
                @php
                    $lp = [
                        'subject_id' => $e->subject_id, 'school_class_id' => $e->section?->school_class_id,
                        'section_id' => $e->section_id, 'time_slot_id' => $e->time_slot_id, 'date' => today()->toDateString(),
                    ];
                @endphp
                <div class="sm-actions" style="gap: 6px;">
                    <a href="{{ route('lessons.plans.create', $lp) }}" class="sm-btn sm-btn-sm sm-btn-outline">Plan</a>
                    <a href="{{ route('lessons.records.create', $lp) }}" class="sm-btn sm-btn-sm">Record</a>
                </div>
            @endif
            @if ($state === 'now')
                <span class="sm-badge sm-badge-active">Now</span>
            @elseif ($state === 'next')
                <span class="sm-badge sm-badge-graduated">Next</span>
            @endif
        </div>
    @empty
        <div class="sm-empty" style="padding: 40px 20px;">
            <h3>No lessons scheduled</h3>
            <p>{{ $isToday ? 'Nothing is timetabled for today.' : 'Nothing is timetabled for ' . $dayLabel . '.' }}</p>
        </div>
    @endforelse
</div>
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Teacher Timetable</h1>
                    <p class="sm-subtitle">
                        @if ($isAdmin)
                            A teacher's lessons across every section.
                        @else
                            Your weekly lessons across every section.
                        @endif
                    </p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('timetable.index') }}" class="sm-btn sm-btn-outline">By Section</a>
                    @if ($teacher)
                        <button type="button" class="sm-btn" onclick="window.print()">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            Print
                        </button>
                    @endif
                </div>
            </div>

            @if ($isAdmin)
                <form method="GET" action="{{ route('timetable.teacher') }}" class="sm-panel no-print">
                    <div class="sm-filters" style="grid-template-columns: 1.6fr auto;">
                        <select name="teacher_id" required class="sm-input">
                            <option value="">Select teacher</option>
                            @foreach ($teachers as $t)
                                <option value="{{ $t->id }}" @selected($teacher && $teacher->id === $t->id)>
                                    {{ $t->user?->name }} ({{ $t->staff_no }})
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="sm-btn">Show Timetable</button>
                    </div>
                </form>
            @endif

            @if (! $teacher)
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>Choose a teacher</h3>
                        <p>Pick a teacher above to see their week.</p>
                    </div>
                </div>
            @elseif ($slots->where('is_break', false)->isEmpty())
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No periods set up</h3>
                        <p>The administrator needs to set up the school day's periods first.</p>
                    </div>
                </div>
            @else
                <div class="sm-stats no-print" style="grid-template-columns: repeat(3, 1fr);">
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Lessons Scheduled</p>
                        <p class="sm-stat-value">{{ $entries->count() }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Expected from Assignments</p>
                        <p class="sm-stat-value">{{ $expected }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Still to Schedule</p>
                        <p class="sm-stat-value">{{ max(0, $expected - $entries->count()) }}</p>
                    </div></div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>{{ $teacher->user?->name }}</h2>
                            <p>{{ $teacher->staff_no }} &middot; Monday to Friday</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-tt">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    @foreach ($days as $dayName)
                                        <th>{{ $dayName }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($slots as $slot)
                                    @if ($slot->is_break)
                                        <tr class="sm-tt-break">
                                            <td>{{ $slot->label }}</td>
                                            <td colspan="{{ count($days) }}">{{ $slot->name }}</td>
                                        </tr>
                                    @else
                                        <tr>
                                            <td class="sm-tt-slot">
                                                <strong>{{ $slot->name }}</strong>
                                                <span>{{ $slot->label }}</span>
                                            </td>
                                            @foreach ($days as $day => $dayName)
                                                @php $entry = $entries->get($day . '-' . $slot->id); @endphp
                                                <td>
                                                    @if ($entry)
                                                        <div class="sm-lesson">
                                                            <strong>{{ $entry->section?->schoolClass?->name }} {{ $entry->section?->name }}</strong>
                                                            <span>{{ $entry->subject?->name }}</span>
                                                            @if ($entry->room)
                                                                <span>Room {{ $entry->room }}</span>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <div class="sm-lesson-empty">Free</div>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
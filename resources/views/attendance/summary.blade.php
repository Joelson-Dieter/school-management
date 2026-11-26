<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Attendance Summary</h1>
                    <p class="sm-subtitle">Days present, late, absent and excused for each learner.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('attendance.index', array_filter(['section_id' => $section?->id])) }}"
                       class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Take Attendance
                    </a>
                    @if ($section)
                        <button type="button" class="sm-btn" onclick="window.print()">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            Print
                        </button>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('attendance.summary') }}" class="sm-panel no-print">
                <div class="sm-filters" style="grid-template-columns: 1.6fr 1fr 1fr auto;">
                    <select name="section_id" required class="sm-input">
                        <option value="">Select grade and section</option>
                        @foreach ($sections as $s)
                            <option value="{{ $s->id }}" @selected($section && $section->id === $s->id)>
                                {{ $s->schoolClass?->name }} - {{ $s->name }}
                            </option>
                        @endforeach
                    </select>

                    <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="sm-input" title="From">
                    <input type="date" name="to" value="{{ $to->format('Y-m-d') }}"
                           max="{{ today()->format('Y-m-d') }}" class="sm-input" title="To">

                    <button type="submit" class="sm-btn">Show</button>
                </div>
            </form>

            @if (! $section)
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>Choose a section</h3>
                        <p>Pick a section and a date range to see attendance totals.</p>
                    </div>
                </div>
            @else
                <div class="sm-stats">
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Days Recorded</p>
                        <p class="sm-stat-value">{{ $stats['days'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Average Attendance</p>
                        <p class="sm-stat-value">{{ $stats['average'] !== null ? $stats['average'] . '%' : '-' }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Total Absences</p>
                        <p class="sm-stat-value">{{ number_format($stats['absences']) }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Learners Below 75%</p>
                        <p class="sm-stat-value">{{ $stats['low'] }}</p>
                    </div></div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>{{ $section->schoolClass?->name }} - {{ $section->name }}</h2>
                            <p>{{ $from->format('d M Y') }} to {{ $to->format('d M Y') }} &middot; late counts as present in the rate</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table">
                            <thead>
                                <tr>
                                    <th>Learner</th>
                                    <th>Present</th>
                                    <th>Late</th>
                                    <th>Absent</th>
                                    <th>Excused</th>
                                    <th>Days Marked</th>
                                    <th>Attendance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $row)
                                    @php
                                        $rate = $row['rate'];
                                        $badge = match (true) {
                                            $rate === null => 'sm-badge-suspended',
                                            $rate >= 90    => 'sm-badge-active',
                                            $rate >= 75    => 'sm-badge-graduated',
                                            $rate >= 50    => 'sm-badge-transferred',
                                            default        => 'sm-badge-suspended',
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="sm-student">
                                                <div class="sm-avatar">
                                                    {{ strtoupper(substr($row['student']->first_name, 0, 1) . substr($row['student']->last_name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <div class="sm-name">{{ $row['student']->full_name }}</div>
                                                    <div class="sm-meta">{{ $row['student']->admission_no }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ $row['present'] }}</td>
                                        <td>{{ $row['late'] }}</td>
                                        <td>{{ $row['absent'] }}</td>
                                        <td>{{ $row['excused'] }}</td>
                                        <td>{{ $row['marked'] }}</td>
                                        <td>
                                            <span class="sm-badge {{ $badge }}">{{ $rate !== null ? $rate . '%' : 'No data' }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="sm-empty">
                                                <h3>No active learners in this section</h3>
                                                <p>Add students to this section first.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
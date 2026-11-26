<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Attendance</h1>
                    <p class="sm-subtitle">Take the daily register for a section.</p>
                </div>
                <a href="{{ route('attendance.summary', array_filter(['section_id' => $section?->id])) }}"
                   class="sm-btn sm-btn-outline">View Summary</a>
            </div>

            @if (session('success'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        Please fix the following {{ $errors->count() === 1 ? 'error' : 'errors' }}:
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            {{-- Day overview --}}
            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Sections Marked</p>
                    <p class="sm-stat-value">{{ $stats['marked'] }} / {{ $stats['sections'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Present</p>
                    <p class="sm-stat-value">{{ number_format($stats['present']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Late</p>
                    <p class="sm-stat-value">{{ number_format($stats['late']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Absent</p>
                    <p class="sm-stat-value">{{ number_format($stats['absent']) }}</p>
                </div></div>
            </div>

            {{-- Pick section and date --}}
            <form method="GET" action="{{ route('attendance.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.6fr 1fr auto;">
                    <select name="section_id" required class="sm-input">
                        <option value="">Select grade and section</option>
                        @foreach ($sections as $s)
                            <option value="{{ $s->id }}" @selected($section && $section->id === $s->id)>
                                {{ $s->schoolClass?->name }} - {{ $s->name }}
                            </option>
                        @endforeach
                    </select>

                    <input type="date" name="date" value="{{ $date->format('Y-m-d') }}"
                           max="{{ today()->format('Y-m-d') }}" required class="sm-input">

                    <button type="submit" class="sm-btn">Open Register</button>
                </div>
            </form>

            @if ($sections->isEmpty())
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No sections available</h3>
                        <p>You have no classes assigned yet, or no sections have been created.</p>
                    </div>
                </div>
            @elseif (! $section)
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>Choose a section</h3>
                        <p>Pick a grade, section and date above to open the register.</p>
                    </div>
                </div>
            @else
                @if ($date->isWeekend())
                    <div class="sm-alert">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                        <div>{{ $date->format('l, d M Y') }} is a weekend. Only save a register if school was in session.</div>
                    </div>
                @endif

                @if ($attendance)
                    <div class="sm-alert">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        <div>
                            This register was taken{{ $attendance->taker ? ' by ' . $attendance->taker->name : '' }}
                            on {{ $attendance->updated_at->format('d M Y, H:i') }}. Saving again will update it.
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('attendance.store') }}" class="sm-panel">
                    @csrf
                    <input type="hidden" name="section_id" value="{{ $section->id }}">
                    <input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}">

                    <div class="sm-panel-head">
                        <div class="sm-panel-head-row">
                            <div>
                                <h2>{{ $section->schoolClass?->name }} - {{ $section->name }}</h2>
                                <p>{{ $date->format('l, d F Y') }} &middot; {{ $students->count() }} {{ $students->count() === 1 ? 'learner' : 'learners' }}</p>
                            </div>
                            @if ($students->isNotEmpty())
                                <button type="button" id="markAllPresent" class="sm-btn sm-btn-sm sm-btn-light">
                                    Mark all present
                                </button>
                            @endif
                        </div>
                    </div>

                    @if ($students->isNotEmpty())
                        <div class="sm-panel-body" style="padding-bottom: 8px;">
                            <div class="sm-dist">
                                @foreach (\App\Models\AttendanceRecord::STATUSES as $key => $label)
                                    <div class="sm-dist-item">
                                        <strong data-count="{{ $key }}">0</strong>
                                        <span>{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="sm-table-wrap">
                        <table class="sm-table">
                            <thead>
                                <tr>
                                    <th>Learner</th>
                                    <th>Status</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($students as $student)
                                    @php
                                        $current = old("records.{$student->id}.status", $records->get($student->id)?->status ?? 'present');
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="sm-student">
                                                <div class="sm-avatar">
                                                    {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <div class="sm-name">{{ $student->full_name }}</div>
                                                    <div class="sm-meta">{{ $student->admission_no }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="sm-seg">
                                                @foreach (\App\Models\AttendanceRecord::STATUSES as $key => $label)
                                                    <label>
                                                        <input type="radio" name="records[{{ $student->id }}][status]"
                                                               value="{{ $key }}" @checked($current === $key)>
                                                        <span>{{ $label }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td>
                                            <input type="text" name="records[{{ $student->id }}][remarks]" maxlength="255"
                                                   value="{{ old("records.{$student->id}.remarks", $records->get($student->id)?->remarks) }}"
                                                   placeholder="Optional note" class="sm-input sm-remarks">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3">
                                            <div class="sm-empty">
                                                <h3>No active learners in this section</h3>
                                                <p>Add students to this section first.</p>
                                                <a href="{{ route('students.create') }}" class="sm-btn">Add Student</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($students->isNotEmpty())
                        <div class="sm-form-footer">
                            <a href="{{ route('attendance.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                            <button type="submit" class="sm-btn">
                                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                {{ $attendance ? 'Update Register' : 'Save Register' }}
                            </button>
                        </div>
                    @endif
                </form>
            @endif

        </div>
    </div>

    <script>
        (function () {
            var counters = document.querySelectorAll('[data-count]');
            if (!counters.length) return;

            function tally() {
                var totals = { present: 0, absent: 0, late: 0, excused: 0 };
                document.querySelectorAll('.sm-seg input:checked').forEach(function (input) {
                    totals[input.value]++;
                });
                counters.forEach(function (el) { el.textContent = totals[el.dataset.count]; });
            }

            document.querySelectorAll('.sm-seg input').forEach(function (input) {
                input.addEventListener('change', tally);
            });

            var markAll = document.getElementById('markAllPresent');
            if (markAll) {
                markAll.addEventListener('click', function () {
                    document.querySelectorAll('.sm-seg input[value="present"]').forEach(function (input) {
                        input.checked = true;
                    });
                    tally();
                });
            }

            tally();
        })();
    </script>
</x-app-layout>
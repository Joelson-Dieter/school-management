<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Timetable</h1>
                    <p class="sm-subtitle">Weekly lessons for each section. Teacher and room clashes are blocked automatically.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('timetable.teacher') }}" class="sm-btn sm-btn-outline">By Teacher</a>
                    @if ($isAdmin)
                        <a href="{{ route('periods.index') }}" class="sm-btn sm-btn-outline">Periods</a>
                    @endif
                    @if ($section && $slots->where('is_break', false)->isNotEmpty())
                        @if ($canEdit)
                            <a href="{{ route('timetable.index', ['section_id' => $section->id, 'view' => 1]) }}"
                               class="sm-btn sm-btn-outline">View / Print</a>
                        @else
                            @if ($isAdmin)
                                <a href="{{ route('timetable.index', ['section_id' => $section->id]) }}"
                                   class="sm-btn sm-btn-outline">Edit</a>
                            @endif
                            <button type="button" class="sm-btn" onclick="window.print()">
                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                                Print
                            </button>
                        @endif
                    @endif
                </div>
            </div>

            @if (session('success'))
                <div class="sm-alert no-print">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="sm-alert no-print">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        The timetable was not saved. Please fix the following:
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form method="GET" action="{{ route('timetable.index') }}" class="sm-panel no-print">
                <div class="sm-filters" style="grid-template-columns: 1.6fr auto;">
                    <select name="section_id" required class="sm-input">
                        <option value="">Select grade and section</option>
                        @foreach ($sections as $s)
                            <option value="{{ $s->id }}" @selected($section && $section->id === $s->id)>
                                {{ $s->schoolClass?->name }} - {{ $s->name }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="sm-btn">Open Timetable</button>
                </div>
            </form>

            @if ($sections->isEmpty())
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No sections yet</h3>
                        <p>Create classes and sections first.</p>
                        <a href="{{ route('classes.index') }}" class="sm-btn">Classes &amp; Sections</a>
                    </div>
                </div>
            @elseif ($slots->where('is_break', false)->isEmpty())
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No periods set up</h3>
                        <p>Define the school day's lessons and breaks before building timetables.</p>
                        @if ($isAdmin)
                            <a href="{{ route('periods.index') }}" class="sm-btn">Set Up Periods</a>
                        @else
                            <p>Ask the administrator to set up the periods.</p>
                        @endif
                    </div>
                </div>
            @elseif (! $section)
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>Choose a section</h3>
                        <p>Pick a grade and section above to open its timetable.</p>
                    </div>
                </div>
            @else

                {{-- Overview --}}
                <div class="sm-stats no-print">
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Lessons Placed</p>
                        <p class="sm-stat-value">{{ $stats['placed'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Free Slots</p>
                        <p class="sm-stat-value">{{ $stats['free'] }} / {{ $stats['capacity'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Lessons Required</p>
                        <p class="sm-stat-value">{{ $stats['required'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Teachers</p>
                        <p class="sm-stat-value">{{ $stats['teachers'] }}</p>
                    </div></div>
                </div>

                @if ($pairs->isEmpty())
                    <div class="sm-alert no-print">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                        <div>
                            No teachers are assigned to {{ $section->schoolClass?->name }} {{ $section->name }} yet, so there is
                            nothing to place.
                            @if ($isAdmin)
                                <a href="{{ route('assignments.create') }}">Assign teachers</a> first.
                            @endif
                        </div>
                    </div>
                @endif

                @if ($canEdit)
                    <form method="POST" action="{{ route('timetable.save') }}" class="sm-panel">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="section_id" value="{{ $section->id }}">
                @else
                    <div class="sm-panel">
                @endif

                    <div class="sm-panel-head">
                        <div>
                            <h2>{{ $section->schoolClass?->name }} - {{ $section->name }}</h2>
                            <p>
                                Class teacher: {{ $section->classTeacher?->user?->name ?? 'Not assigned' }}
                                &middot; Monday to Friday
                            </p>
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
                                                @php
                                                    $entry   = $entries->get($day . '-' . $slot->id);
                                                    $current = old("cells.{$day}.{$slot->id}", $entry ? $entry->subject_id . ':' . $entry->teacher_id : '');
                                                @endphp
                                                <td>
                                                    @if ($canEdit)
                                                        <select name="cells[{{ $day }}][{{ $slot->id }}]"
                                                                class="sm-input sm-cell"
                                                                data-day="{{ $day }}" data-slot="{{ $slot->id }}">
                                                            <option value="">-</option>
                                                            @foreach ($pairs as $p)
                                                                <option value="{{ $p['key'] }}" data-teacher="{{ $p['teacher_id'] }}"
                                                                        @selected($current === $p['key'])>{{ $p['label'] }}</option>
                                                            @endforeach
                                                            @if ($current !== '' && ! $pairs->contains('key', $current))
                                                                <option value="{{ $current }}" selected>
                                                                    (no longer assigned)
                                                                    {{ $entry ? $entry->subject?->name . ' - ' . $entry->teacher?->user?->name : '' }}
                                                                </option>
                                                            @endif
                                                        </select>
                                                        <input type="text" name="rooms[{{ $day }}][{{ $slot->id }}]"
                                                               value="{{ old("rooms.{$day}.{$slot->id}", $entry?->room) }}"
                                                               maxlength="50" placeholder="Room (optional)"
                                                               class="sm-input sm-room"
                                                               data-day="{{ $day }}" data-slot="{{ $slot->id }}">
                                                    @elseif ($entry)
                                                        <div class="sm-lesson">
                                                            <strong>{{ $entry->subject?->name }}</strong>
                                                            <span>{{ $entry->teacher?->user?->name }}</span>
                                                            @if ($entry->room)
                                                                <span>Room {{ $entry->room }}</span>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <div class="sm-lesson-empty">-</div>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                @if ($canEdit)
                        <div class="sm-form-footer">
                            <a href="{{ route('timetable.index', ['section_id' => $section->id]) }}"
                               class="sm-btn sm-btn-outline">Discard Changes</a>
                            <button type="submit" class="sm-btn" @disabled($pairs->isEmpty())>
                                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                Save Timetable
                            </button>
                        </div>
                    </form>
                @else
                    </div>
                @endif

                {{-- Lessons per week --}}
                @if (count($summary))
                    <div class="sm-panel no-print">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Lessons per Week</h2>
                                <p>Placed compared with the lessons required for each learning area.</p>
                            </div>
                        </div>
                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 560px;">
                                <thead>
                                    <tr>
                                        <th>Learning Area</th>
                                        <th>Teacher</th>
                                        <th>Placed / Required</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($summary as $row)
                                        @php
                                            $badge = match (true) {
                                                $row['placed'] === $row['required'] => 'sm-badge-active',
                                                $row['placed'] > $row['required']   => 'sm-badge-suspended',
                                                default                             => 'sm-badge-graduated',
                                            };
                                        @endphp
                                        <tr data-sum-key="{{ $row['key'] }}" data-required="{{ $row['required'] }}">
                                            <td><strong>{{ $row['subject'] }}</strong></td>
                                            <td>{{ $row['teacher'] }}</td>
                                            <td>
                                                <span class="sm-badge {{ $badge }}" data-badge>
                                                    <span data-placed>{{ $row['placed'] }}</span> / {{ $row['required'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

            @endif

        </div>
    </div>

    @if ($canEdit && $section)
        <script>
            (function () {
                var busy = @json($busy);
                var roomBusy = @json($roomBusy);

                // Grey out teachers already teaching another section at this time
                document.querySelectorAll('select.sm-cell').forEach(function (sel) {
                    var taken = ((busy[sel.dataset.day] || {})[sel.dataset.slot]) || {};

                    Array.prototype.forEach.call(sel.options, function (o) {
                        var teacher = o.dataset.teacher;
                        if (teacher && taken[teacher] && !o.selected) {
                            o.disabled = true;
                            o.textContent += ' (busy: ' + taken[teacher] + ')';
                        }
                    });
                });

                // Warn when a room is already used elsewhere
                document.querySelectorAll('input.sm-room').forEach(function (input) {
                    var taken = ((roomBusy[input.dataset.day] || {})[input.dataset.slot]) || {};

                    function check() {
                        var hit = taken[input.value.trim().toLowerCase()];
                        input.classList.toggle('sm-input-error', !!hit);
                        input.title = hit ? 'Room already used by ' + hit : '';
                    }

                    input.addEventListener('input', check);
                    check();
                });

                // Live lessons-per-week counts
                function recount() {
                    var counts = {};
                    document.querySelectorAll('select.sm-cell').forEach(function (s) {
                        if (s.value) counts[s.value] = (counts[s.value] || 0) + 1;
                    });

                    document.querySelectorAll('[data-sum-key]').forEach(function (row) {
                        var placed = counts[row.dataset.sumKey] || 0;
                        var required = parseInt(row.dataset.required, 10);
                        row.querySelector('[data-placed]').textContent = placed;
                        row.querySelector('[data-badge]').className = 'sm-badge ' +
                            (placed === required ? 'sm-badge-active' : (placed > required ? 'sm-badge-suspended' : 'sm-badge-graduated'));
                    });
                }

                document.querySelectorAll('select.sm-cell').forEach(function (s) {
                    s.addEventListener('change', recount);
                });
                recount();
            })();
        </script>
    @endif
</x-app-layout>
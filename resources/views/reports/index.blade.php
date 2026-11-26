<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Report Cards</h1>
                    <p class="sm-subtitle">Learner progress reports built from CBC assessment results.</p>
                </div>
                @if ($class && $students->isNotEmpty())
                    <div class="sm-header-actions">
                        <a href="{{ route('reports.comments', request()->only(['school_class_id', 'section_id', 'term', 'year'])) }}"
                           class="sm-btn sm-btn-outline">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15H9v-2.8l8.6-8.6z" />
                            </svg>
                            Write comments
                        </a>
                        <a href="{{ route('reports.class', request()->only(['school_class_id', 'section_id', 'term', 'year'])) }}"
                           class="sm-btn">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            Print all report cards
                        </a>
                    </div>
                @endif
            </div>

            <form method="GET" action="{{ route('reports.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.4fr 1fr .8fr .8fr auto;">
                    <select name="school_class_id" id="school_class_id" required class="sm-input">
                        <option value="">Select grade</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}" @selected($class && $class->id === $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>

                    <select name="section_id" id="section_id" class="sm-input">
                        <option value="">All sections</option>
                        @foreach ($classes as $c)
                            @foreach ($c->sections as $section)
                                <option value="{{ $section->id }}" data-class="{{ $c->id }}"
                                    @selected((int) request('section_id') === $section->id)>
                                    {{ $c->name }} - {{ $section->name }}
                                </option>
                            @endforeach
                        @endforeach
                    </select>

                    <select name="term" class="sm-input">
                        @foreach ([1, 2, 3] as $t)
                            <option value="{{ $t }}" @selected($term === $t)>Term {{ $t }}</option>
                        @endforeach
                    </select>

                    <input type="number" name="year" value="{{ $year }}" min="2020" max="2100" class="sm-input">

                    <button type="submit" class="sm-btn">Show</button>
                </div>
            </form>

            @if (! $class)
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>Choose a grade</h3>
                        <p>
                            @if ($classes->isEmpty())
                                You have no classes assigned yet.
                            @else
                                Pick a grade, term and year to see its learners' report cards.
                            @endif
                        </p>
                    </div>
                </div>
            @else
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>{{ $class->name }} &middot; Term {{ $term }}, {{ $year }}</h2>
                            <p>
                                {{ $students->count() }} {{ $students->count() === 1 ? 'learner' : 'learners' }}
                                &middot; {{ $report['scale'] === 8 ? 'Eight-point scale (EE1 to BE2)' : 'Four-level scale (EE, ME, AE, BE)' }}
                            </p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table">
                            <thead>
                                <tr>
                                    <th>Learner</th>
                                    <th>Admission No</th>
                                    <th>Learning Areas Assessed</th>
                                    <th>Total Points</th>
                                    <th>Overall Level</th>
                                    <th>Comments</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($students as $student)
                                    @php
                                        $card = $report['cards'][$student->id];
                                        $hasClass = filled($card['comments']['class_teacher']);
                                        $hasHead  = filled($card['comments']['head_teacher']);
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="sm-student">
                                                <div class="sm-avatar">
                                                    {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <div class="sm-name">{{ $student->full_name }}</div>
                                                    <div class="sm-meta">{{ $class->name }} {{ $student->section?->name }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><strong>{{ $student->admission_no }}</strong></td>
                                        <td>{{ $card['assessed'] }}</td>
                                        <td>
                                            @if ($card['assessed'])
                                                {{ $card['total'] }} / {{ $card['max'] }}
                                            @else
                                                <span class="sm-meta">No results</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($card['level'])
                                                <span class="sm-badge {{ \App\Support\Cbc::badgeClass($card['level']) }}">{{ $card['level'] }}</span>
                                            @else
                                                <span class="sm-meta">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="sm-badge {{ $hasClass ? 'sm-badge-active' : 'sm-badge-suspended' }}"
                                                  title="Class teacher comment">Class {{ $hasClass ? '✓' : '–' }}</span>
                                            <span class="sm-badge {{ $hasHead ? 'sm-badge-active' : 'sm-badge-suspended' }}"
                                                  title="Head teacher comment">Head {{ $hasHead ? '✓' : '–' }}</span>
                                        </td>
                                        <td>
                                            <div class="sm-actions">
                                                <a href="{{ route('reports.student', ['student' => $student, 'term' => $term, 'year' => $year]) }}"
                                                   class="sm-btn sm-btn-sm">View report</a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="sm-empty">
                                                <h3>No active learners found</h3>
                                                <p>Add students to this grade, or change the section.</p>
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

    <script>
        (function () {
            var cls = document.getElementById('school_class_id');
            var sec = document.getElementById('section_id');

            function sync() {
                Array.prototype.forEach.call(sec.options, function (o) {
                    if (!o.value) return;
                    var hide = !!cls.value && o.dataset.class !== cls.value;
                    o.hidden = hide;
                    o.disabled = hide;
                });
                if (sec.selectedOptions[0] && sec.selectedOptions[0].disabled) sec.value = '';
            }

            cls.addEventListener('change', sync);
            sync();
        })();
    </script>
</x-app-layout>
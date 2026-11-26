@php
    use App\Models\RemedialMember;
    use App\Support\Analysis;
    use App\Support\Cbc;
    use App\Support\Remedial;

    $qs = ['pair' => $picked, 'year' => $year, 'term' => $term ?? '', 'all' => $showAll ? 1 : null];
    $mode = old('mode', $groups->isNotEmpty() ? 'existing' : 'new');
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Remedial Support</h1>
                    <p class="sm-subtitle">Find the learners who need help in a sub-strand, from assessments, evidence and flagged lessons.</p>
                </div>
                <a href="{{ route('remedial.groups') }}" class="sm-btn sm-btn-outline">Support Groups</a>
            </div>

            @include('lessons._nav')
            @include('remedial._nav')
            @include('fees._alerts')

            <form method="GET" action="{{ route('remedial.suggest') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 2fr .7fr .8fr auto auto;">
                    <select name="pair" required class="sm-input">
                        <option value="">Select a grade and learning area</option>
                        @foreach ($pairs as $p)
                            @php $key = $p->school_class_id . '-' . $p->subject_id; @endphp
                            <option value="{{ $key }}" @selected($picked === $key)>{{ $p->schoolClass->name }} &middot; {{ $p->subject->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="year" value="{{ $year }}" min="2020" max="2100" class="sm-input">
                    <select name="term" class="sm-input">
                        <option value="">All terms</option>
                        @foreach ([1, 2, 3] as $t)<option value="{{ $t }}" @selected($term === $t)>Term {{ $t }}</option>@endforeach
                    </select>
                    <label class="sm-check"><input type="checkbox" name="all" value="1" @checked($showAll)> Show all sub-strands</label>
                    <button type="submit" class="sm-btn">Show</button>
                </div>
            </form>

            @if (! $current)

                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>{{ $picked !== '' ? 'That grade and learning area is not available' : 'Choose a grade and learning area' }}</h3>
                        <p>
                            @if ($picked !== '')
                                Either no teacher is assigned to it, or it is not one of yours.
                            @elseif ($pairs->isEmpty())
                                No teacher has been assigned to a class yet.
                            @else
                                You will see the sub-strands where learners need help, and who they are.
                            @endif
                        </p>
                    </div>
                </div>

            @else

                <div class="sm-stats">
                    <div class="sm-stat"><div><p class="sm-stat-label">Topics Needing Support</p><p class="sm-stat-value">{{ $stats['topics'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Learners Flagged</p><p class="sm-stat-value">{{ $stats['learners'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Lessons Flagged for Follow-up</p><p class="sm-stat-value">{{ $stats['lessons'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Support Groups Running</p><p class="sm-stat-value">{{ $stats['groups'] }}</p></div></div>
                </div>

                {{-- Topics --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Topics: {{ $current->schoolClass->name }} &middot; {{ $current->subject->name }}</h2>
                            <p>Class performance from the Performance Analysis, with flagged lessons and learners. Pick a topic to see who needs support.</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 980px;">
                            <thead>
                                <tr>
                                    <th>Sub-strand</th>
                                    <th style="min-width: 180px;">Class performance</th>
                                    <th>Meeting expectations</th>
                                    <th>Flagged lessons</th>
                                    <th>Learners flagged</th>
                                    <th>Groups</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($topics as $t)
                                    @php $isSel = $topic && $topic['sub']->id === $t['sub']->id; @endphp
                                    <tr class="{{ $isSel ? 'sm-sel-row' : '' }}">
                                        <td>
                                            <strong>{{ trim(($t['sub']->code ?? '') . ' ' . $t['sub']->name) }}</strong>
                                            <div class="sm-meta">{{ $t['strand']->number ? $t['strand']->number . ' ' : '' }}{{ $t['strand']->name }}</div>
                                        </td>
                                        <td>@if ($t['perf']) @include('analysis._bar', ['g' => $t['perf']]) @else <span class="sm-meta">Not assessed yet</span> @endif</td>
                                        <td>@if ($t['perf']) @include('analysis._meeting', ['g' => $t['perf']]) @else <span class="sm-meta">-</span> @endif</td>
                                        <td>
                                            {{ $t['flagged_lessons'] ?: '-' }}
                                            @if ($t['last_flagged'])<div class="sm-meta">last {{ $t['last_flagged']->format('d M') }}</div>@endif
                                        </td>
                                        <td>
                                            @if ($t['learners'])
                                                <strong>{{ $t['learners'] }}</strong>
                                                @if ($t['high'])<div class="sm-meta">{{ $t['high'] }} high priority</div>@endif
                                            @else - @endif
                                        </td>
                                        <td>{{ $t['groups'] ?: '-' }}</td>
                                        <td>
                                            <a href="{{ route('remedial.suggest', $qs + ['sub' => $t['sub']->id]) }}#learners"
                                               class="sm-btn sm-btn-sm {{ $isSel ? '' : 'sm-btn-outline' }}">{{ $isSel ? 'Selected' : 'Learners' }}</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="sm-empty">
                                                <h3>Nothing needs support right now</h3>
                                                <p>No sub-strand here has learners below expectations, lessons flagged for follow-up, or weak class results.
                                                   Tick <strong>Show all sub-strands</strong> to see every topic.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Learners in the chosen topic --}}
                <div id="learners"></div>

                @if ($subId = request('sub'))
                    @if (! $topic)
                        <div class="sm-alert"><div>That sub-strand is not part of this learning area.</div></div>
                    @else
                        <form method="POST" action="{{ route('remedial.groups.store') }}">
                            @csrf
                            <input type="hidden" name="school_class_id" value="{{ $current->school_class_id }}">
                            <input type="hidden" name="subject_id" value="{{ $current->subject_id }}">
                            <input type="hidden" name="sub_strand_id" value="{{ $topic['sub']->id }}">
                            <input type="hidden" name="year" value="{{ $year }}">
                            <input type="hidden" name="term" value="{{ $term }}">

                            <div class="sm-panel">
                                <div class="sm-panel-head">
                                    <div class="sm-panel-head-row">
                                        <div>
                                            <h2>Learners Needing Support: {{ trim(($topic['sub']->code ?? '') . ' ' . $topic['sub']->name) }}</h2>
                                            <p>{{ $learners->count() }} {{ $learners->count() === 1 ? 'learner' : 'learners' }} flagged, highest priority first</p>
                                        </div>
                                        <label class="sm-check" style="color: #fff;"><input type="checkbox" id="pickAll"> Tick all</label>
                                    </div>
                                </div>

                                @error('students') <div class="sm-panel-body" style="padding-bottom: 0;"><p class="sm-error">{{ $message }}</p></div> @enderror

                                <div class="sm-table-wrap">
                                    <table class="sm-table" style="min-width: 960px;">
                                        <thead>
                                            <tr>
                                                <th style="width: 44px;"></th>
                                                <th>Learner</th>
                                                <th>Priority</th>
                                                <th>Latest</th>
                                                <th>What was found</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($learners as $l)
                                                @php
                                                    $s = $l['student'];
                                                    $grp = $inGroup->get($l['student_id']);
                                                    [$pl, $pb] = RemedialMember::PRIORITIES[$l['priority']];
                                                @endphp
                                                <tr>
                                                    <td>
                                                        <input type="checkbox" name="students[]" value="{{ $l['student_id'] }}" class="pick"
                                                               style="width: 17px; height: 17px; accent-color: var(--sm-primary);"
                                                               @checked(! $grp && in_array($l['priority'], ['high', 'medium'], true)) @disabled((bool) $grp)>
                                                    </td>
                                                    <td>
                                                        <div class="sm-name">{{ $s->full_name }}</div>
                                                        <div class="sm-meta">{{ $s->admission_no }} &middot; {{ $s->section?->name }}</div>
                                                        @if ($grp)<div class="sm-meta"><span class="sm-badge sm-badge-graduated">In "{{ $grp->group?->name }}"</span></div>@endif
                                                    </td>
                                                    <td>
                                                        <span class="sm-badge {{ $pb }}">{{ $pl }}</span>
                                                        <div class="sm-meta">{{ $l['score'] }} points</div>
                                                    </td>
                                                    <td>
                                                        @if ($l['latest'])
                                                            <span class="sm-badge {{ Cbc::badgeClass($l['latest']) }}">{{ $l['latest'] }}</span>
                                                            <div class="sm-meta">{{ $l['latest_src'] }}, {{ \Carbon\Carbon::parse($l['latest_at'])->format('d M') }}</div>
                                                        @else
                                                            <span class="sm-meta">Not assessed</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if ($l['assess'])
                                                            <span class="sm-sig">Assessments:
                                                                @foreach ($l['assess'] as $lv)<span class="sm-badge {{ Cbc::badgeClass($lv) }}">{{ $lv }}</span>@endforeach
                                                            </span>
                                                        @endif
                                                        @if ($l['evidence'])
                                                            <span class="sm-sig">Evidence:
                                                                @foreach ($l['evidence'] as $lv)<span class="sm-badge {{ Cbc::badgeClass($lv) }}">{{ $lv }}</span>@endforeach
                                                            </span>
                                                        @endif
                                                        @if ($l['missed'])
                                                            <span class="sm-sig"><b>Absent for {{ $l['missed'] }}</b> flagged {{ $l['missed'] === 1 ? 'lesson' : 'lessons' }}</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="5">
                                                        <div class="sm-empty" style="padding: 32px 20px;">
                                                            <h3>No learner is flagged in this topic</h3>
                                                            <p>Nobody has results or evidence below expectations, or a missed flagged lesson, that they have not since recovered from.
                                                               You can still start a group from the Support Groups page.</p>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            @if ($learners->isNotEmpty())
                                <div class="sm-panel">
                                    <div class="sm-panel-head"><div><h2>Create or Join a Support Group</h2><p>For the learners you ticked above</p></div></div>
                                    <div class="sm-panel-body">

                                        @if ($groups->isNotEmpty())
                                            <div class="sm-seg" style="margin-bottom: 18px;">
                                                <label><input type="radio" name="mode" value="new" @checked($mode === 'new')><span>Start a new group</span></label>
                                                <label><input type="radio" name="mode" value="existing" @checked($mode === 'existing')><span>Add to an existing group</span></label>
                                            </div>
                                        @else
                                            <input type="hidden" name="mode" value="new">
                                        @endif

                                        <div id="existingBox" style="display: none; max-width: 480px;">
                                            <label class="sm-label">Group</label>
                                            <select name="group_id" class="sm-input @error('group_id') sm-input-error @enderror">
                                                @foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->name }} ({{ $g->status === 'active' ? 'running' : 'planned' }})</option>@endforeach
                                            </select>
                                            @error('group_id') <p class="sm-error">{{ $message }}</p> @enderror
                                        </div>

                                        <div id="newBox">
                                            <div class="sm-form-grid">
                                                <div class="sm-field sm-field-half">
                                                    <label for="name" class="sm-label">Group name</label>
                                                    <input type="text" id="name" name="name" maxlength="150" value="{{ old('name') }}"
                                                           placeholder="{{ $current->subject->name }} support: {{ $topic['sub']->name }}" class="sm-input">
                                                </div>

                                                @if ($leader)
                                                    <div class="sm-field">
                                                        <label for="teacher_id" class="sm-label">Run by</label>
                                                        <select id="teacher_id" name="teacher_id" class="sm-input @error('teacher_id') sm-input-error @enderror">
                                                            @foreach ($teachers as $t)
                                                                <option value="{{ $t->id }}" @selected((int) old('teacher_id', $current->teacher_id) === $t->id)>{{ $t->user?->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        @error('teacher_id') <p class="sm-error">{{ $message }}</p> @enderror
                                                    </div>
                                                @endif

                                                <div class="sm-field">
                                                    <label for="schedule" class="sm-label">When and where</label>
                                                    <input type="text" id="schedule" name="schedule" maxlength="200" value="{{ old('schedule') }}" placeholder="Tuesdays 4:00 pm, Room 3" class="sm-input">
                                                </div>

                                                <div class="sm-field">
                                                    <label for="start_date" class="sm-label">Start date</label>
                                                    <input type="date" id="start_date" name="start_date" value="{{ old('start_date') }}" class="sm-input @error('start_date') sm-input-error @enderror">
                                                    @error('start_date') <p class="sm-error">{{ $message }}</p> @enderror
                                                </div>

                                                <div class="sm-field">
                                                    <label for="review_date" class="sm-label">Review date</label>
                                                    <input type="date" id="review_date" name="review_date" value="{{ old('review_date') }}" class="sm-input @error('review_date') sm-input-error @enderror">
                                                    @error('review_date')<p class="sm-error">{{ $message }}</p>@else<p class="sm-hint">When you will re-assess.</p>@enderror
                                                </div>

                                                <div class="sm-field sm-field-wide">
                                                    <label for="goal" class="sm-label">Goal</label>
                                                    <textarea id="goal" name="goal" rows="2" maxlength="1000" class="sm-input" placeholder="e.g. Every learner reaches ME in this sub-strand by the end of the term">{{ old('goal') }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="sm-form-footer">
                                        <button type="submit" class="sm-btn">
                                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                            Save Support Group
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </form>
                    @endif
                @endif

                <div class="sm-howto">
                    <strong>How learners are chosen.</strong>
                    For each sub-strand, a learner is flagged when they have results at <strong>AE or BE</strong> in assessments or learner evidence, or were <strong>absent on a lesson you flagged for follow-up</strong>,
                    and have not done well (ME or EE) since.
                    Points: BE in an assessment {{ Remedial::W_BE_ASSESSMENT }}, AE {{ Remedial::W_AE_ASSESSMENT }}; BE in evidence {{ Remedial::W_BE_EVIDENCE }}, AE {{ Remedial::W_AE_EVIDENCE }};
                    each missed flagged lesson {{ Remedial::W_MISSED_LESSON }} (up to {{ Remedial::MAX_MISSED }}).
                    <strong>High</strong> is {{ Remedial::HIGH }}+ points or a latest level of BE, <strong>Medium</strong> is {{ Remedial::MEDIUM }}+.
                    Class performance uses the Performance Analysis thresholds: under {{ Analysis::CONCERN }}% meeting expectations needs attention, under {{ Analysis::WATCH }}% is on watch.
                </div>

            @endif

        </div>
    </div>

    <script>
        (function () {
            var all = document.getElementById('pickAll');
            if (all) all.addEventListener('change', function () { document.querySelectorAll('.pick:not(:disabled)').forEach(function (b) { b.checked = all.checked; }); });

            var existing = document.getElementById('existingBox'), fresh = document.getElementById('newBox');
            function mode() {
                var picked = document.querySelector('input[name="mode"]:checked');
                var value = picked ? picked.value : 'new';
                if (existing) existing.style.display = value === 'existing' ? '' : 'none';
                if (fresh) fresh.style.display = value === 'new' ? '' : 'none';
            }
            document.querySelectorAll('input[name="mode"]').forEach(function (r) { r.addEventListener('change', mode); });
            mode();

            if (location.hash === '#learners') {
                var target = document.getElementById('learners');
                if (target) target.scrollIntoView();
            }
        })();
    </script>
</x-app-layout>
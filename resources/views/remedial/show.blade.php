@php
    use App\Models\RemedialMember;
    use App\Support\Cbc;
    use App\Support\Remedial;

    [$label, $badge] = $group->statusMeta();
    $open = $group->isOpen();
    $arrow = fn ($from, $to) => ($a = Remedial::rank($from)) !== null && ($b = Remedial::rank($to)) !== null
        ? ($b > $a ? ['up', '&uarr; Up'] : ($b < $a ? ['down', '&darr; Down'] : ['same', '&rarr; Same']))
        : null;
    $analysisQuery = array_filter(['year' => $group->year, 'term' => $group->term, 'school_class_id' => $group->school_class_id]);
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $group->name }}</h1>
                    <p class="sm-subtitle">
                        <span class="sm-badge {{ $badge }}">{{ $label }}</span>
                        &nbsp;{{ $group->classLabel() }} &middot; {{ $group->subject?->name }}
                        @if ($group->subStrand) &middot; {{ $group->subStrand->name }} @endif
                        &middot; run by {{ $group->teacher?->user?->name ?? 'no one yet' }}
                    </p>
                </div>
                <div class="sm-header-actions no-print">
                    <a href="{{ route('remedial.groups') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                        All Groups
                    </a>
                    @if ($canEdit)
                        @if ($group->status === 'planned')
                            <form method="POST" action="{{ route('remedial.groups.status', $group) }}">@csrf<input type="hidden" name="action" value="start"><button type="submit" class="sm-btn">Start Group</button></form>
                        @endif
                        @if ($open)
                            <form method="POST" action="{{ route('remedial.groups.status', $group) }}" onsubmit="return confirm('Cancel this group?')">@csrf<input type="hidden" name="action" value="cancel"><button type="submit" class="sm-btn sm-btn-outline">Cancel Group</button></form>
                        @else
                            <form method="POST" action="{{ route('remedial.groups.status', $group) }}">@csrf<input type="hidden" name="action" value="reopen"><button type="submit" class="sm-btn sm-btn-outline">Reopen</button></form>
                        @endif
                    @endif
                    <button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print</button>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div><p class="sm-stat-label">Learners</p><p class="sm-stat-value">{{ $stats['members'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Sessions Held</p><p class="sm-stat-value">{{ $stats['sessions'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Attendance</p><p class="sm-stat-value">{{ $stats['rate'] !== null ? $stats['rate'] . '%' : '-' }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Improving</p><p class="sm-stat-value">{{ $stats['improved'] }}</p></div></div>
            </div>

            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>About This Group</h2></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-kv"><span>Goal</span><span>{{ $group->goal ?: '-' }}</span></div>
                        <div class="sm-kv"><span>When and where</span><span>{{ $group->schedule ?: '-' }}</span></div>
                        <div class="sm-kv"><span>Started</span><span>{{ $group->start_date?->format('d M Y') ?? '-' }}</span></div>
                        <div class="sm-kv"><span>Review date</span><span>{{ $group->review_date?->format('d M Y') ?? '-' }}</span></div>
                        @if ($group->closing_note)<div class="sm-note" style="margin-top: 14px;">{{ $group->closing_note }}</div>@endif

                        @if ($canEdit)
                            <details class="no-print" style="margin-top: 16px;">
                                <summary class="sm-panel-summary" style="padding: 0; background: none; color: var(--sm-primary);">Edit details</summary>
                                <form method="POST" action="{{ route('remedial.groups.update', $group) }}" style="margin-top: 14px;">
                                    @csrf @method('PUT')
                                    <div class="sm-field" style="margin-bottom: 12px;"><label class="sm-label">Name</label><input type="text" name="name" required maxlength="150" value="{{ old('name', $group->name) }}" class="sm-input"></div>
                                    @if ($leader)
                                        <div class="sm-field" style="margin-bottom: 12px;">
                                            <label class="sm-label">Run by</label>
                                            <select name="teacher_id" class="sm-input">@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected($group->teacher_id === $t->id)>{{ $t->user?->name }}</option>@endforeach</select>
                                        </div>
                                    @endif
                                    <div class="sm-field" style="margin-bottom: 12px;"><label class="sm-label">When and where</label><input type="text" name="schedule" maxlength="200" value="{{ old('schedule', $group->schedule) }}" class="sm-input"></div>
                                    <div class="sm-grid-2" style="margin-bottom: 12px;">
                                        <div class="sm-field"><label class="sm-label">Start date</label><input type="date" name="start_date" value="{{ old('start_date', $group->start_date?->format('Y-m-d')) }}" class="sm-input"></div>
                                        <div class="sm-field"><label class="sm-label">Review date</label><input type="date" name="review_date" value="{{ old('review_date', $group->review_date?->format('Y-m-d')) }}" class="sm-input @error('review_date') sm-input-error @enderror">@error('review_date')<p class="sm-error">{{ $message }}</p>@enderror</div>
                                    </div>
                                    <div class="sm-field" style="margin-bottom: 14px;"><label class="sm-label">Goal</label><textarea name="goal" rows="2" maxlength="1000" class="sm-input">{{ old('goal', $group->goal) }}</textarea></div>
                                    <button type="submit" class="sm-btn">Save Details</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>The Topic in the Analysis</h2><p>Class performance in this sub-strand</p></div></div>
                    <div class="sm-panel-body">
                        @if ($topic)
                            @include('analysis._bar', ['g' => $topic, 'large' => true])
                            <div style="margin-top: 12px;">@include('analysis._meeting', ['g' => $topic])</div>
                            <p class="sm-hint" style="margin-top: 8px;">{{ $topic['n'] }} results from {{ $topic['learners'] }} learners, for {{ $group->term ? 'Term ' . $group->term : 'all terms' }} {{ $group->year }}.</p>
                            @if ($group->subject_id)
                                <a href="{{ route('analysis.subject', ['subject' => $group->subject_id] + $analysisQuery) }}" class="sm-btn sm-btn-sm sm-btn-outline no-print" style="margin-top: 12px;">Open in Performance Analysis</a>
                            @endif
                        @else
                            <p class="sm-meta" style="margin: 0;">{{ $group->sub_strand_id ? 'No class results recorded for this topic in that period yet.' : 'This group is not tied to a sub-strand.' }}</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Members --}}
            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Learners</h2>
                        <p>Where each learner started, and their latest result since the group began</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 1000px;">
                        <thead>
                            <tr>
                                <th>Learner</th>
                                <th>Priority</th>
                                <th>Why they joined</th>
                                <th>Progress</th>
                                <th>Attendance</th>
                                <th>Status</th>
                                <th class="no-print"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $r)
                                @php
                                    $m = $r['member']; $s = $m->student;
                                    [$pl, $pb] = $m->priorityMeta(); [$sl, $sb] = $m->statusMeta();
                                    $mv = $r['standing'] ? $arrow($m->baseline_level, $r['standing']['level']) : null;
                                @endphp
                                <tr style="{{ $m->status === 'dropped' ? 'opacity: .55;' : '' }}">
                                    <td><div class="sm-name">{{ $s->full_name }}</div><div class="sm-meta">{{ $s->admission_no }} &middot; {{ $s->section?->name }}</div></td>
                                    <td><span class="sm-badge {{ $pb }}">{{ $pl }}</span></td>
                                    <td class="sm-reason">{{ $m->reason ?: '-' }}</td>
                                    <td>
                                        @if ($m->baseline_level)<span class="sm-badge {{ Cbc::badgeClass($m->baseline_level) }}">{{ $m->baseline_level }}</span>@else<span class="sm-meta">no level</span>@endif
                                        &rarr;
                                        @if ($r['standing'])
                                            <span class="sm-badge {{ Cbc::badgeClass($r['standing']['level']) }}">{{ $r['standing']['level'] }}</span>
                                            @if ($mv)<span class="sm-trend {{ $mv[0] }}">{!! $mv[1] !!}</span>@endif
                                            <div class="sm-meta">{{ $r['standing']['src'] }}, {{ \Carbon\Carbon::parse($r['standing']['at'])->format('d M') }}</div>
                                        @else
                                            <span class="sm-meta">not re-assessed yet</span>
                                        @endif
                                    </td>
                                    <td>{{ $r['total'] ? $r['present'] . ' / ' . $r['total'] : '-' }}</td>
                                    <td>
                                        <span class="sm-badge {{ $sb }}">{{ $sl }}</span>
                                        @if ($m->outcome_note)<div class="sm-meta">{{ $m->outcome_note }}</div>@endif
                                    </td>
                                    <td class="no-print">
                                        @if ($canEdit && $m->status !== 'dropped' && $open)
                                            <form method="POST" action="{{ route('remedial.groups.members.remove', [$group, $m]) }}" onsubmit="return confirm('Remove {{ addslashes($s->first_name) }} from the group?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Remove</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7"><div class="sm-empty" style="padding: 28px;"><p>No learners in this group yet.</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($canEdit && $open && $available->isNotEmpty())
                    <details class="no-print" style="border-top: 1px solid var(--sm-border);">
                        <summary class="sm-panel-summary">Add learners from the class</summary>
                        <form method="POST" action="{{ route('remedial.groups.members', $group) }}" class="sm-inline-form" style="border-bottom: none;">
                            @csrf
                            <div class="sm-chipset" style="max-height: 220px; overflow-y: auto;">
                                @foreach ($available as $a)
                                    <label><input type="checkbox" name="students[]" value="{{ $a->id }}">{{ $a->full_name }} <small style="color: var(--sm-muted);">{{ $a->section?->name }}</small></label>
                                @endforeach
                            </div>
                            <div class="sm-inline-actions"><button type="submit" class="sm-btn">Add Selected</button></div>
                        </form>
                    </details>
                @endif
            </div>
            {{-- Materials and costs --}}
            @if ($canEdit)
                @php
                    $costs = \App\Support\Finance::linked('remedial_group_id', $group->id);
                    $finance = auth()->user()->hasAnyRole(['admin', 'headteacher', 'bursar']);
                @endphp
                <div class="sm-panel no-print">
                    <div class="sm-panel-head">
                        <div class="sm-panel-head-row">
                            <div><h2>Materials and Costs</h2><p>Requests and spending for this group{{ $finance && $costs['total'] > 0 ? ': KES ' . number_format($costs['total'], 2) . ' so far' : '' }}</p></div>
                            <a href="{{ route('requisitions.create', ['remedial_group' => $group->id]) }}" class="sm-btn sm-btn-sm sm-btn-light">Request Materials</a>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        @if ($finance)
                            @foreach (\App\Models\Income::where('remedial_group_id', $group->id)->where('status', '!=', 'cancelled')->get() as $fund)
                                <div class="sm-kv"><span><a href="{{ route('income.show', $fund) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $fund->title }}</a><br><small>Funding · {{ $fund->number }}</small></span><span>KES {{ number_format((float) $fund->amount, 2) }}</span></div>
                            @endforeach
                        @endif
                        @forelse ($costs['requisitions'] as $q)
                            <div class="sm-kv"><span><a href="{{ route('requisitions.show', $q) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $q->title }}</a><br><small>{{ $q->number }}</small></span><span>{{ $q->statusMeta()[0] }}</span></div>
                        @empty
                        @endforelse
                        @if ($finance)
                            @foreach ($costs['expenses'] as $e)
                                <div class="sm-kv"><span><a href="{{ route('expenses.show', $e) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $e->description }}</a><br><small>{{ $e->number }} · {{ $e->expense_date->format('d M Y') }}</small></span><span>KES {{ number_format((float) $e->amount, 2) }}</span></div>
                            @endforeach
                        @endif
                        @if ($costs['requisitions']->isEmpty() && (! $finance || $costs['expenses']->isEmpty()))
                            <p class="sm-meta" style="margin: 0;">Nothing has been requested or spent for this group yet.</p>
                        @endif
                    </div>
                </div>
            @endif
            {{-- Parents --}}
            @if ($canEdit)
                @php $notices = \App\Support\Notify\SupportNotices::overview($group); @endphp

                <div class="sm-panel no-print">
                    <div class="sm-panel-head">
                        <div class="sm-panel-head-row">
                            <div>
                                <h2>Parents</h2>
                                <p>Parents are told when the group starts, and get a short progress note when it finishes. They can also find it under Extra Support on their child's page. Nothing shown to parents includes marks, levels or other learners.</p>
                            </div>
                            @if ($open && $notices['enabled'] && $notices['pending'] > 0)
                                @php $notifyLearnerLabel = $notices['pending'] === 1 ? 'learner' : 'learners'; @endphp
                                <form method="POST" action="{{ route('remedial.groups.notify', $group) }}"
                                      data-confirm-message="{{ 'Tell the parents of ' . $notices['pending'] . ' ' . $notifyLearnerLabel . ' about this support group now?' }}"
                                      onsubmit="return confirm(this.dataset.confirmMessage)">
                                    @csrf
                                    <button type="submit" class="sm-btn sm-btn-sm sm-btn-light">Tell Parents Now ({{ $notices['pending'] }})</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @unless ($notices['enabled'])
                        <div class="sm-panel-body" style="padding-bottom: 0;">
                            <div class="sm-note" style="margin: 0;">
                                Support group messages are switched off.
                                @role('admin') <a href="{{ route('notify.settings') }}" style="color: var(--sm-primary); font-weight: 600;">Switch them on in Notification Settings</a>. @endrole
                            </div>
                        </div>
                    @endunless

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 820px;">
                            <thead>
                                <tr>
                                    <th>Learner</th>
                                    <th>Can be reached by</th>
                                    <th>When the group starts</th>
                                    <th>Progress note</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($notices['rows'] as $n)
                                    @php $reach = $n['sms'] + $n['email']; @endphp
                                    <tr>
                                        <td><div class="sm-name">{{ $n['student']->full_name }}</div><div class="sm-meta">{{ $n['student']->admission_no }}</div></td>
                                        <td>
                                            @if ($reach === 0)
                                                <span class="sm-badge sm-badge-active">No contact</span>
                                            @else
                                                {{ $n['sms'] ? $n['sms'] . ' SMS' : '' }}{{ $n['sms'] && $n['email'] ? ' + ' : '' }}{{ $n['email'] ? $n['email'] . ' email' : '' }}
                                            @endif
                                        </td>
                                        <td>
                                            <span class="sm-badge {{ $n['joined']['badge'] }}">{{ $n['joined']['label'] }}</span>
                                            @if ($n['joined']['at'])<div class="sm-meta">{{ $n['joined']['at']->format('d M, H:i') }}</div>@endif
                                        </td>
                                        <td>
                                            <span class="sm-badge {{ $n['progress']['badge'] }}">{{ $n['progress']['label'] }}</span>
                                            @if ($n['progress']['at'])<div class="sm-meta">{{ $n['progress']['at']->format('d M, H:i') }}</div>@endif
                                        </td>
                                        <td>
                                            @if ($open && $notices['enabled'] && $reach > 0)
                                                <form method="POST" action="{{ route('remedial.groups.members.notify', [$group, $n['member']]) }}">
                                                    @csrf
                                                    <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">{{ $n['joined']['code'] === 'none' ? 'Tell' : 'Resend' }}</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5"><div class="sm-empty" style="padding: 24px;"><p>No learners in this group yet.</p></div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($notices['rows']->isNotEmpty() && $notices['reachable'] < $notices['rows']->count())
                        <div class="sm-footer">
                            <p>{{ $notices['rows']->count() - $notices['reachable'] }} {{ $notices['rows']->count() - $notices['reachable'] === 1 ? 'learner has' : 'learners have' }} no parent contact. Phone those families, or add a mobile number on the parent account.</p>
                        </div>
                    @endif
                </div>
            @endif
            {{-- Sessions --}}
            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>Sessions</h2><p>{{ $sessions->count() }} held</p></div></div>

                @if ($canEdit && $open && $rows->where('member.status', '!=', 'dropped')->isNotEmpty())
                    <details class="no-print" {{ $sessions->isEmpty() ? 'open' : '' }} style="border-bottom: 1px solid var(--sm-border);">
                        <summary class="sm-panel-summary">Record a session</summary>
                        <form method="POST" action="{{ route('remedial.groups.sessions', $group) }}" class="sm-inline-form" style="border-bottom: none;">
                            @csrf
                            <div class="sm-grid-2" style="grid-template-columns: 1fr 140px;">
                                <div class="sm-field"><label class="sm-label">Date</label><input type="date" name="session_date" required max="{{ today()->format('Y-m-d') }}" value="{{ old('session_date', today()->format('Y-m-d')) }}" class="sm-input @error('session_date') sm-input-error @enderror">@error('session_date')<p class="sm-error">{{ $message }}</p>@enderror</div>
                                <div class="sm-field"><label class="sm-label">Minutes</label><input type="number" name="minutes" min="10" max="240" required value="{{ old('minutes', 40) }}" class="sm-input"></div>
                            </div>
                            <div class="sm-field" style="margin: 12px 0;"><label class="sm-label">What was done</label><textarea name="activity" rows="2" maxlength="3000" class="sm-input" placeholder="Activities, materials and the part of the topic revisited">{{ old('activity') }}</textarea></div>
                            <div class="sm-field" style="margin-bottom: 12px;"><label class="sm-label">Notes</label><textarea name="notes" rows="2" maxlength="3000" class="sm-input" placeholder="What learners found hard, what to do next">{{ old('notes') }}</textarea></div>
                            <p class="sm-detail-label" style="margin-bottom: 8px;">Who attended</p>
                            <div class="sm-chipset">
                                @foreach ($rows->where('member.status', '!=', 'dropped') as $r)
                                    <label><input type="checkbox" name="present[]" value="{{ $r['member']->student_id }}" checked>{{ $r['member']->student->full_name }}</label>
                                @endforeach
                            </div>
                            <div class="sm-inline-actions"><button type="submit" class="sm-btn">Save Session</button></div>
                        </form>
                    </details>
                @endif

                @forelse ($sessions as $s)
                    @php $here = $s->students->where('pivot.present', 1)->count(); @endphp
                    <div class="sm-board-item">
                        <div style="display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                            <h3 style="font-size: 15px;">{{ $s->session_date->format('l, d M Y') }} <span class="sm-meta">&middot; {{ $s->minutes }} min &middot; {{ $here }} of {{ $s->students->count() }} present</span></h3>
                            @if ($canEdit)
                                <form method="POST" action="{{ route('remedial.groups.sessions.delete', [$group, $s]) }}" class="no-print" onsubmit="return confirm('Delete this session?')">@csrf @method('DELETE')<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Delete</button></form>
                            @endif
                        </div>
                        @if ($s->activity)<p class="sm-board-text" style="margin-top: 6px;">{{ $s->activity }}</p>@endif
                        @if ($s->notes)<p class="sm-board-text" style="margin-top: 6px; color: var(--sm-muted);">{{ $s->notes }}</p>@endif
                        <p class="sm-meta" style="margin: 8px 0 0;">Absent: {{ $s->students->where('pivot.present', 0)->map(fn ($x) => $x->first_name)->implode(', ') ?: 'none' }}</p>
                    </div>
                @empty
                    <div class="sm-panel-body"><p class="sm-meta" style="margin: 0;">No sessions recorded yet.</p></div>
                @endforelse
            </div>

            {{-- Outcomes --}}
            @if ($canEdit && $rows->where('member.status', '!=', 'dropped')->isNotEmpty())
                <form method="POST" action="{{ route('remedial.groups.outcomes', $group) }}" class="sm-panel no-print">
                    @csrf
                    <div class="sm-panel-head">
                        <div>
                            <h2>{{ $group->status === 'completed' ? 'Outcomes' : 'Finish the Group' }}</h2>
                            <p>
                                Re-assess the learners first
                                @if ($canAssess && $assignment)
                                    (<a href="{{ route('assessments.create', ['assignment' => $assignment]) }}" style="color: #fff; text-decoration: underline;">create an assessment</a>)
                                @endif
                                . The outcomes below are suggested from the latest results since the group began.
                            </p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 760px;">
                            <thead><tr><th>Learner</th><th>Progress</th><th style="width: 200px;">Outcome</th><th>Note</th></tr></thead>
                            <tbody>
                                @foreach ($rows->where('member.status', '!=', 'dropped') as $r)
                                    @php
                                        $m = $r['member'];
                                        $chosen = old("outcome.{$m->id}", $m->status !== 'supported' ? $m->status : ($r['suggestion'] ?? 'supported'));
                                    @endphp
                                    <tr>
                                        <td><div class="sm-name">{{ $m->student->full_name }}</div></td>
                                        <td>
                                            @if ($m->baseline_level)<span class="sm-badge {{ Cbc::badgeClass($m->baseline_level) }}">{{ $m->baseline_level }}</span>@else<span class="sm-meta">-</span>@endif
                                            &rarr;
                                            @if ($r['standing'])<span class="sm-badge {{ Cbc::badgeClass($r['standing']['level']) }}">{{ $r['standing']['level'] }}</span>@else<span class="sm-meta">not re-assessed</span>@endif
                                        </td>
                                        <td>
                                            <select name="outcome[{{ $m->id }}]" class="sm-input">
                                                <option value="supported" @selected($chosen === 'supported')>Still in support</option>
                                                <option value="improved" @selected($chosen === 'improved')>Improved</option>
                                                <option value="same" @selected($chosen === 'same')>No change</option>
                                                <option value="needs_more" @selected($chosen === 'needs_more')>Needs more help</option>
                                            </select>
                                        </td>
                                        <td><input type="text" name="note[{{ $m->id }}]" maxlength="300" value="{{ old("note.{$m->id}", $m->outcome_note) }}" class="sm-input" placeholder="Optional"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @php $notices = $notices ?? \App\Support\Notify\SupportNotices::overview($group); @endphp
                    <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);">
                        <label class="sm-check">
                            <input type="checkbox" name="send_notes" value="1"
                                   @checked(old('send_notes', $notices['enabled'] && $group->status !== 'completed')) @disabled(! $notices['enabled'])>
                            Send parents a short progress note by SMS and email ({{ $notices['reachable'] }} of {{ $notices['rows']->count() }} {{ $notices['rows']->count() === 1 ? 'learner' : 'learners' }} can be reached)
                        </label>
                        <label class="sm-check" style="margin-top: 10px;">
                            <input type="checkbox" name="show_portal" value="1"
                                   @checked(old('show_portal', $notices['enabled'] && ($group->status !== 'completed' || (bool) $group->share_progress))) @disabled(! $notices['enabled'])>
                            Show the progress note on the parent portal, so parents can find it again
                        </label>
                        <div class="sm-field" style="margin-top: 12px;">
                            <label class="sm-label">A line for parents (optional, in the email and on the portal)</label>
                            <textarea name="parent_note" rows="2" maxlength="300" class="sm-input" placeholder="e.g. Thank you for supporting the sessions. Please keep encouraging reading practice at home.">{{ old('parent_note', $group->parent_note) }}</textarea>
                        </div>
                        <p class="sm-hint">The note tells each parent how their child got on in plain words, and how many sessions they attended. It never includes marks or levels.</p>

                    </div>
                    <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);">
                        <div class="sm-field">
                            <label class="sm-label">Closing note</label>
                            <textarea name="closing_note" rows="2" maxlength="3000" class="sm-input" placeholder="What worked, and what the class teacher should keep doing">{{ old('closing_note', $group->closing_note) }}</textarea>
                        </div>
                    </div>

                    <div class="sm-form-footer">
                        <button type="submit" class="sm-btn" onclick="return confirm('Record these outcomes and close the group?')">{{ $group->status === 'completed' ? 'Update Outcomes' : 'Complete Group' }}</button>
                    </div>
                </form>
            @endif

        </div>
    </div>
</x-app-layout>
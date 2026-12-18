@php
    use App\Support\Money;
    [$ll, $lb] = $case->levelMeta(); [$pl, $pb] = $case->priorityMeta(); [$sl, $sb] = $case->statusMeta();
    $s = $student; $age = $s->date_of_birth?->age;
@endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">

        <div class="sm-header">
            <div><h1 class="sm-title">{{ $case->number }}: {{ $s->full_name }}</h1>
                <p class="sm-subtitle"><span class="sm-badge {{ $lb }}">{{ $ll }}</span> <span class="sm-badge {{ $pb }}">{{ $pl }}</span> <span class="sm-badge {{ $sb }}">{{ $sl }}</span> &nbsp;{{ $case->categoryLabel() }} · {{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}{{ $age ? ' · age ' . $age : '' }}</p></div>
            <div class="sm-header-actions no-print">
                <a href="{{ route('cases.index') }}" class="sm-btn sm-btn-outline">All Cases</a>
                <a href="{{ route('welfare.profile', $s) }}" class="sm-btn sm-btn-outline">Welfare Profile</a>
                @if ($isTop)<a href="{{ route('cases.pdf', $case) }}" target="_blank" class="sm-btn sm-btn-outline">Summary PDF</a>@endif
            </div>
        </div>

        @include('fees._alerts')

        @if ($case->level === 'safeguarding')
            <div class="sm-alert"><div><strong>Safeguarding case. Strictly confidential.</strong> Do not discuss with the family or anyone outside the case team unless the safeguarding lead decides it is safe. Record facts, not opinions. If a child is in immediate danger, contact the police or Childline Kenya on 116.</div></div>
        @endif

        @if ($case->status === 'closed')
            <div class="sm-note" style="margin: 0 0 22px;"><strong>Closed on {{ $case->closed_on?->format('d M Y') }}</strong> by {{ $case->closer?->name }}: {{ config('welfare.outcomes.' . $case->outcome, $case->outcome) }}.<br>{{ $case->outcome_note }}
                @if ($isTop || (int) $case->owner_id === (int) auth()->id())
                    <form method="POST" action="{{ route('cases.reopen', $case) }}" style="margin-top: 10px; display: flex; gap: 8px;" class="no-print">@csrf<input type="text" name="reason" required maxlength="500" placeholder="Why is it being reopened?" class="sm-input"><button type="submit" class="sm-btn sm-btn-outline">Reopen</button></form>@endif</div>
        @endif

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div>
                {{-- Summary --}}
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>Summary</h2><p>Opened {{ $case->opened_on->format('d M Y') }}{{ $case->concern ? ' from ' . $case->concern->number : '' }} · next review {{ $case->review_on?->format('d M Y') ?? 'none' }}</p></div></div>
                    <div class="sm-panel-body"><p class="sm-board-text" style="white-space: pre-line; margin: 0;">{{ $case->summary }}</p>
                        @if ($case->teacher_guidance)<div class="sm-note" style="margin-top: 14px;"><strong>Guidance shown to the learner's teachers{{ $case->guidance_until ? ' until ' . $case->guidance_until->format('d M Y') : '' }}:</strong><br>{{ $case->teacher_guidance }}</div>@endif</div>
                    @if ($manages && $case->status !== 'closed')
                        <details class="no-print" style="border-top: 1px solid var(--sm-border);"><summary class="sm-panel-summary">Edit summary, level, priority and guidance</summary>
                            <form method="POST" action="{{ route('cases.update', $case) }}" class="sm-inline-form" style="border-bottom: none;">@csrf @method('PUT')
                                <div class="sm-grid-2">
                                    <div class="sm-field"><label class="sm-label">Priority</label><select name="priority" class="sm-input">@foreach (\App\Models\WelfareCase::PRIORITIES as $k => [$l])<option value="{{ $k }}" @selected($case->priority === $k)>{{ $l }}</option>@endforeach</select></div>
                                    <div class="sm-field"><label class="sm-label">Level</label><select name="level" class="sm-input">@foreach (\App\Models\WelfareCase::LEVELS as $k => [$l])<option value="{{ $k }}" @selected($case->level === $k)>{{ $l }}</option>@endforeach</select><p class="sm-hint">Only the headteacher or safeguarding lead can lower it.</p></div>
                                    <div class="sm-field"><label class="sm-label">Status</label><select name="status" class="sm-input"><option value="open" @selected($case->status === 'open')>Open</option><option value="monitoring" @selected($case->status === 'monitoring')>Monitoring</option></select></div>
                                    <div class="sm-field"><label class="sm-label">Next review</label><input type="date" name="review_on" value="{{ $case->review_on?->format('Y-m-d') }}" class="sm-input"></div>
                                    <div class="sm-field sm-field-full"><label class="sm-label">Summary</label><textarea name="summary" rows="5" required maxlength="6000" class="sm-input">{{ $case->summary }}</textarea></div>
                                    <div class="sm-field sm-field-full"><label class="sm-label">Classroom guidance</label><textarea name="teacher_guidance" rows="3" maxlength="1500" class="sm-input">{{ $case->teacher_guidance }}</textarea></div>
                                    <div class="sm-field"><label class="sm-label">Guidance shown until</label><input type="date" name="guidance_until" value="{{ $case->guidance_until?->format('Y-m-d') }}" class="sm-input"></div>
                                </div>
                                <div class="sm-inline-actions"><button type="submit" class="sm-btn">Save</button></div></form></details>
                    @endif
                </div>

                {{-- Add a note --}}
                @if ($manages && $case->status !== 'closed')
                    <form method="POST" enctype="multipart/form-data" action="{{ route('cases.entries', $case) }}" class="sm-panel no-print">@csrf
                        <div class="sm-panel-head"><div><h2>Add to the Record</h2><p>Notes cannot be changed after saving. Write facts, with the date and who was there.</p></div></div>
                        <div class="sm-panel-body"><div class="sm-form-grid">
                            <div class="sm-field"><label class="sm-label">Type</label><select name="type" class="sm-input">@foreach (config('welfare.entry_types') as $k => $l)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $l }}</option>@endforeach</select></div>
                            <div class="sm-field"><label class="sm-label">Date</label><input type="date" name="occurred_on" max="{{ today()->format('Y-m-d') }}" value="{{ old('occurred_on', today()->format('Y-m-d')) }}" class="sm-input"></div>
                            <div class="sm-field"><label class="sm-label">Minutes (optional)</label><input type="number" name="minutes" min="1" max="600" value="{{ old('minutes') }}" class="sm-input"></div>
                            <div class="sm-field sm-field-full"><label class="sm-label">Note <span>*</span></label><textarea name="body" rows="5" required maxlength="6000" class="sm-input @error('body') sm-input-error @enderror">{{ old('body') }}</textarea>@error('body') <p class="sm-error">{{ $message }}</p> @enderror</div>
                            <div class="sm-field sm-field-full"><label class="sm-label">Documents (photos or PDFs, optional)</label><input type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,image/*,application/pdf" class="sm-input @error('files.*') sm-input-error @enderror" style="height: auto; padding: 9px 12px;">@error('files.*') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        </div></div>
                        <div class="sm-form-footer"><button type="submit" class="sm-btn">Add to the Record</button></div>
                    </form>
                @endif

                {{-- Timeline --}}
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>The Record</h2><p>Newest first. {{ $case->entries->count() }} {{ $case->entries->count() === 1 ? 'entry' : 'entries' }}</p></div></div>
                    @forelse ($case->entries as $e)
                        <div class="sm-board-item" style="padding: 16px 24px;">
                            <div style="display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap;"><strong>{{ $e->typeLabel() }}</strong><span class="sm-meta">{{ $e->occurred_on->format('D d M Y') }}{{ $e->minutes ? ' · ' . $e->minutes . ' min' : '' }} · {{ $e->author?->name ?? 'Unknown' }}</span></div>
                            <p class="sm-board-text" style="white-space: pre-line; margin: 6px 0 0;">{{ $e->body }}</p>
                            @if ($e->files->isNotEmpty())<div style="margin-top: 8px; display: flex; gap: 8px; flex-wrap: wrap;">@foreach ($e->files as $f)<a href="{{ route('cases.file', $f) }}" target="_blank" rel="noopener" class="sm-btn sm-btn-sm sm-btn-outline">{{ $f->isImage() ? 'Photo' : 'PDF' }}: {{ \Illuminate\Support\Str::limit($f->original_name, 28) }}</a>@endforeach</div>@endif
                        </div>
                    @empty<div class="sm-panel-body"><p class="sm-meta" style="margin: 0;">Nothing has been recorded yet.</p></div>@endforelse
                </div>
            </div>

            <div>
                {{-- Snapshot --}}
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>The Learner</h2></div></div><div class="sm-panel-body">
                    <div class="sm-kv"><span>Admission no</span><span>{{ $s->admission_no }}</span></div>
                    <div class="sm-kv"><span>Guardian</span><span>{{ $s->guardian_name }} · {{ $s->guardian_phone }}</span></div>
                    <div class="sm-kv"><span>Absent, last 30 days</span><span class="{{ $absences >= config('welfare.absence_threshold') ? 'sm-over' : '' }}">{{ $absences }} {{ $absences === 1 ? 'day' : 'days' }}</span></div>
                    @if ($groups->isNotEmpty())<div class="sm-kv"><span>Support groups</span><span>{{ $groups->implode(', ') }}</span></div>@endif
                    @if ($finance !== null)<div class="sm-kv"><span>Fees owed</span><span>{{ Money::format($finance) }}</span></div>@endif
                    @if ($profile && $profile->hasMedicalAlert())<div class="sm-alert" style="margin: 12px 0 0;"><div><strong>Medical alert.</strong> {{ collect([$profile->allergies, $profile->conditions, $profile->medication])->filter()->implode(' · ') }}</div></div>@endif
                    @if ($profile?->vulnerable)<p class="sm-meta" style="margin: 10px 0 0;">Marked as a vulnerable child{{ $profile->orphan_status !== 'none' ? ' · ' . ($profile->orphan_status === 'double' ? 'orphan' : 'single orphan') : '' }}.</p>@endif
                    @if ($others > 0)<p class="sm-meta" style="margin: 10px 0 0;">{{ $others }} other {{ $others === 1 ? 'case' : 'cases' }} on this learner (that you may or may not see).</p>@endif
                </div></div>

                {{-- Team --}}
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Case Team</h2></div></div><div class="sm-panel-body">
                    <div class="sm-kv"><span>Owner</span><span>{{ $case->owner?->name ?? 'None' }}</span></div>
                    @foreach ($case->team as $t)<div class="sm-kv"><span>Team</span><span>{{ $t->name }}</span></div>@endforeach
                    @if ($isTop || (int) $case->owner_id === (int) auth()->id())
                        <details class="no-print" style="margin-top: 12px;"><summary class="sm-panel-summary" style="padding: 0; background: none; color: var(--sm-primary);">Change the team</summary>
                            <form method="POST" action="{{ route('cases.team', $case) }}" style="margin-top: 10px;">@csrf
                                <div class="sm-field" style="margin-bottom: 8px;"><label class="sm-label">Owner</label><select name="owner_id" class="sm-input">@foreach ($team as $t)<option value="{{ $t->id }}" @selected((int) $case->owner_id === $t->id)>{{ $t->name }}</option>@endforeach</select></div>
                                <div style="max-height: 180px; overflow-y: auto; margin-bottom: 8px;">@foreach ($team as $t)<label class="sm-check" style="display: flex; padding: 3px 0;"><input type="checkbox" name="team[]" value="{{ $t->id }}" @checked($case->team->contains('id', $t->id))> {{ $t->name }}</label>@endforeach</div>
                                <button type="submit" class="sm-btn sm-btn-sm">Save Team</button></form></details>
                    @endif
                </div></div>

                {{-- Actions --}}
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Actions</h2></div></div><div class="sm-panel-body">
                    @forelse ($case->actions as $a)
                        <div class="sm-kv" style="{{ $a->status !== 'open' ? 'opacity: .55;' : '' }}"><span>{{ $a->title }}<br><small>{{ $a->assignee?->name }}{{ $a->due_on ? ' · due ' . $a->due_on->format('d M') : '' }}{{ $a->status === 'done' ? ' · done ' . $a->done_at?->format('d M') : ($a->status === 'cancelled' ? ' · cancelled' : '') }}</small></span>
                            <span class="{{ $a->isOverdue() ? 'sm-over' : '' }}">@if ($a->status === 'open' && ($manages || (int) $a->assigned_to === (int) auth()->id()))<form method="POST" action="{{ route('cases.actions.done', $a) }}" class="no-print">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Done</button></form>@endif</span></div>
                    @empty<p class="sm-meta" style="margin: 0 0 10px;">No actions yet.</p>@endforelse
                    @if ($manages && $case->status !== 'closed')
                        <form method="POST" action="{{ route('cases.actions', $case) }}" class="no-print" style="margin-top: 12px; display: grid; gap: 8px;">@csrf
                            <input type="text" name="title" required maxlength="200" placeholder="What needs to be done?" class="sm-input">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;"><select name="assigned_to" class="sm-input">@foreach ($team as $t)<option value="{{ $t->id }}" @selected((int) auth()->id() === $t->id)>{{ $t->name }}</option>@endforeach</select><input type="date" name="due_on" min="{{ today()->format('Y-m-d') }}" class="sm-input"></div>
                            <button type="submit" class="sm-btn sm-btn-sm">Add Action</button></form>
                    @endif
                </div></div>

                {{-- Referrals --}}
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Referrals to Outside Agencies</h2></div></div><div class="sm-panel-body">
                    @forelse ($case->referrals as $r)
                        <div class="sm-kv"><span><strong>{{ $r->agency }}</strong><br><small>{{ $r->typeLabel() }} · {{ $r->referred_on->format('d M Y') }}{{ $r->reference ? ' · ref ' . $r->reference : '' }}<br>{{ $r->contact_person }} {{ $r->contact_phone }}</small>@if ($r->notes)<br><small>{{ $r->notes }}</small>@endif</span><span><span class="sm-badge sm-badge-transferred">{{ \App\Models\WelfareReferral::STATUSES[$r->status] ?? $r->status }}</span></span></div>
                        @if ($manages)<details class="no-print" style="margin: 0 0 10px;"><summary style="cursor: pointer; font-size: 12px; color: var(--sm-primary);">Update</summary>
                            <form method="POST" action="{{ route('cases.referrals.update', $r) }}" style="display: grid; gap: 6px; margin-top: 6px;">@csrf @method('PUT')
                                @include('welfare.cases._referral_fields', ['r' => $r])<button type="submit" class="sm-btn sm-btn-sm">Save</button></form></details>@endif
                    @empty<p class="sm-meta" style="margin: 0 0 10px;">No referrals.</p>@endforelse
                    @if ($manages && $case->status !== 'closed')
                        <details class="no-print"><summary class="sm-panel-summary" style="padding: 0; background: none; color: var(--sm-primary);">Record a referral</summary>
                            <form method="POST" action="{{ route('cases.referrals', $case) }}" style="display: grid; gap: 6px; margin-top: 8px;">@csrf @include('welfare.cases._referral_fields', ['r' => null])<button type="submit" class="sm-btn sm-btn-sm">Save Referral</button></form></details>
                    @endif
                </div></div>

                @if ($case->level === 'safeguarding')
                    <div class="sm-panel"><div class="sm-panel-head"><div><h2>Helplines</h2></div></div><div class="sm-panel-body">@foreach ($helplines as $h)<div class="sm-kv"><span>{{ $h['name'] }}</span><span><strong>{{ $h['number'] }}</strong></span></div>@endforeach</div></div>
                @endif

                {{-- Close --}}
                @if ($canClose && $case->status !== 'closed')
                    <form method="POST" action="{{ route('cases.close', $case) }}" class="sm-panel no-print" onsubmit="return confirm('Close this case? It stays on record.')">@csrf
                        <div class="sm-panel-head"><div><h2>Close the Case</h2></div></div>
                        <div class="sm-panel-body">
                            <div class="sm-field" style="margin-bottom: 8px;"><label class="sm-label">Outcome</label><select name="outcome" class="sm-input">@foreach (config('welfare.outcomes') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                            <div class="sm-field"><label class="sm-label">Why, and what support remains</label><textarea name="note" rows="3" required maxlength="3000" class="sm-input @error('note') sm-input-error @enderror"></textarea>@error('note') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        </div>
                        <div class="sm-form-footer"><button type="submit" class="sm-btn sm-btn-outline">Close Case</button></div>
                    </form>
                @endif
            </div>
        </div>
    </div></div>
</x-app-layout>
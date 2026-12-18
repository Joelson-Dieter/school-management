<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $f->schoolClass->name }}: Term {{ $f->term }}, {{ $f->year }}</h1><p class="sm-subtitle">{!! $f->isActive() ? '<span class="sm-badge sm-badge-active">Frozen</span>' : '<span class="sm-badge sm-badge-suspended">Freeze lifted</span>' !!} &nbsp;Revision {{ $f->revision }} · {{ $f->learners }} learners · frozen {{ $f->frozen_at->format('d M Y') }} ({{ $f->source === 'publish' ? 'on publishing' : 'by hand' }}{{ $f->freezer ? ', ' . $f->freezer->name : '' }}) · attendance sealed to {{ $f->data_through->format('d M Y') }}</p></div><a href="{{ route('freeze.index', ['term' => $f->term, 'year' => $f->year]) }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')

        @unless ($f->integrity_ok)<div class="sm-alert"><div><strong>The marks, comments or attendance no longer match the seal.</strong> They changed outside an approved correction. Look at the audit log to find out how.@if ($isAdmin) If the current data is right, you can accept it below.@endif</div></div>@endunless

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div>
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>The Seal</h2><p>A fingerprint of the marks, comments and attendance</p></div></div><div class="sm-panel-body">
                    <div class="sm-kv"><span>Fingerprint</span><span style="font-family: monospace; font-size: 12px;">{{ substr($f->fingerprint, 0, 24) }}...</span></div>
                    <div class="sm-kv"><span>Last checked</span><span>{{ $f->last_verified_at?->format('d M Y, H:i') ?? 'Never' }} · {{ $f->integrity_ok ? 'matches' : 'does not match' }}</span></div>
                    <div class="sm-kv"><span>Last corrected</span><span>{{ $f->last_changed_at?->format('d M Y') ?? 'Never' }}</span></div>
                    <div class="sm-kv"><span>Published to parents</span><span>{{ $published ? 'Yes' : 'No' }}</span></div>
                    @if ($isApprover && $f->isActive())<form method="POST" action="{{ route('freeze.verify', $f) }}" style="margin-top: 12px;">@csrf<button type="submit" class="sm-btn sm-btn-outline">Check the Seal Now</button></form>@endif
                </div></div>

                @if ($isAdmin && $f->isActive())
                    <details class="sm-panel"><summary class="sm-panel-summary">Administrator tools</summary><div class="sm-inline-form" style="border-bottom: none; display: grid; gap: 10px;">
                        <form method="POST" action="{{ route('freeze.rebaseline', $f) }}" style="display: grid; gap: 6px;">@csrf<label class="sm-label">Accept the current data as correct</label><input type="text" name="reason" required minlength="10" maxlength="300" placeholder="What did you find, and why is the current data right?" class="sm-input"><button type="submit" class="sm-btn sm-btn-outline" onclick="return confirm('Seal the data as it is now? This is recorded in the audit log.')">Accept and Seal Again</button></form>
                        @unless ($published)<form method="POST" action="{{ route('freeze.lift', $f) }}" style="display: grid; gap: 6px;">@csrf<label class="sm-label">Lift this freeze (not published, applied by mistake)</label><input type="text" name="reason" required minlength="10" maxlength="300" placeholder="Why?" class="sm-input"><button type="submit" class="sm-btn sm-btn-outline" onclick="return confirm('Lift the freeze?')">Lift the Freeze</button></form>@endunless
                    </div></details>
                @endif
            </div>

            <div>
                @if ($canRequest && ! $hasOpen)
                    <form method="POST" action="{{ route('freeze.request', $f) }}" class="sm-panel">@csrf
                        <div class="sm-panel-head"><div><h2>Request a Correction</h2><p>The headteacher or an administrator must approve it before anything can change.</p></div></div>
                        <div class="sm-panel-body"><div class="sm-form-grid">
                            <div class="sm-field sm-field-full"><label class="sm-label">What is wrong, and what will you correct? <span>*</span></label><textarea name="reason" rows="4" required minlength="15" maxlength="1500" class="sm-input @error('reason') sm-input-error @enderror">{{ old('reason') }}</textarea>@error('reason') <p class="sm-error">{{ $message }}</p> @enderror</div>
                            <div class="sm-field sm-field-full"><label class="sm-label">What needs to change <span>*</span></label><div style="display: flex; gap: 18px; flex-wrap: wrap;"><label class="sm-check"><input type="checkbox" name="marks" value="1" @checked(old('marks'))> Marks and assessments</label><label class="sm-check"><input type="checkbox" name="comments" value="1" @checked(old('comments'))> Comments</label><label class="sm-check"><input type="checkbox" name="attendance" value="1" @checked(old('attendance'))> Attendance</label></div>@error('marks') <p class="sm-error">{{ $message }}</p> @enderror</div>
                            <div class="sm-field sm-field-half"><label class="sm-label">For</label><select name="student_id" class="sm-input"><option value="">The whole grade</option>@foreach ($students as $s)<option value="{{ $s->id }}" @selected((int) old('student_id') === $s->id)>{{ $s->first_name }} {{ $s->last_name }} ({{ $s->admission_no }})</option>@endforeach</select>@error('student_id') <p class="sm-error">{{ $message }}</p> @enderror<p class="sm-hint">One learner limits the correction to that learner's own marks, comments and attendance.</p></div>
                            <div class="sm-field"><label class="sm-label">Window (days)</label><input type="number" name="days" min="1" max="{{ config('freeze.max_days') }}" value="{{ old('days', config('freeze.default_days')) }}" class="sm-input"></div>
                        </div></div>
                        <div class="sm-form-footer"><button type="submit" class="sm-btn">Ask for Approval</button></div></form>
                @elseif ($hasOpen)<div class="sm-note">A correction is already open or waiting for this grade. Open it from the list below.</div>@endif
            </div>
        </div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Corrections</h2></div></div><div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;">
            <thead><tr><th>Requested</th><th>By</th><th>What</th><th>For</th><th>Status</th><th class="sm-num">Changes</th><th></th></tr></thead>
            <tbody>@forelse ($overrides as $o)@php [$l, $b] = $o->statusMeta(); @endphp<tr><td>{{ $o->requested_at->format('d M Y') }}</td><td>{{ $o->requester?->name }}</td><td>{{ $o->scopeLabel() }}</td><td>{{ $o->student?->full_name ?? 'Whole grade' }}</td><td><span class="sm-badge {{ $b }}">{{ $l }}</span></td><td class="sm-num">{{ $o->changes_count }}</td><td><a href="{{ route('freeze.override', $o) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>
            @empty<tr><td colspan="7"><div class="sm-empty" style="padding: 24px;"><p>No corrections have been made to this term.</p></div></td></tr>@endforelse</tbody></table></div></div>

        @if ($changes->total() > 0)
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Every Change Since the Freeze</h2></div></div><div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;"><thead><tr><th>When</th><th>Who</th><th>What</th><th>Was</th><th>Now</th></tr></thead>
                <tbody>@foreach ($changes as $c)<tr><td>{{ $c->created_at->format('d M Y H:i') }}</td><td>{{ $c->user?->name }}</td><td>{{ $c->summary }}</td><td class="sm-meta">{{ collect($c->old_values ?? [])->map(fn ($v, $k) => "$k: " . ($v ?? '-'))->implode('; ') ?: '-' }}</td><td class="sm-meta">{{ collect($c->new_values ?? [])->map(fn ($v, $k) => "$k: " . ($v ?? '-'))->implode('; ') ?: '-' }}</td></tr>@endforeach</tbody></table></div>
                @if ($changes->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $changes->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $changes->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $changes->currentPage() }} of {{ $changes->lastPage() }}</span><a href="{{ $changes->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $changes->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif</div>
        @endif
    </div></div>
</x-app-layout>
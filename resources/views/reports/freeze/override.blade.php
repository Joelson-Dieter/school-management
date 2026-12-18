@php [$sl, $sb] = $o->statusMeta(); $f = $o->freeze; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Correction: {{ $f->schoolClass->name }}, Term {{ $f->term }} {{ $f->year }}</h1><p class="sm-subtitle"><span class="sm-badge {{ $sb }}">{{ $sl }}</span> &nbsp;{{ $o->scopeLabel() }} · {{ $o->student?->full_name ?? 'whole grade' }} · requested by {{ $o->requester?->name }} on {{ $o->requested_at->format('d M Y') }}</p></div>
            <div class="sm-header-actions"><a href="{{ route('freeze.show', $f) }}" class="sm-btn sm-btn-outline">The Grade</a>@if ($o->changes_count > 0 || $changes->total() > 0)<a href="{{ route('freeze.override.export', $o) }}" class="sm-btn sm-btn-outline">Export Changes CSV</a>@endif</div></div>
        @include('fees._alerts')

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Why</h2></div></div><div class="sm-panel-body"><p style="white-space: pre-line; margin: 0;">{{ $o->reason }}</p></div></div>

        @if ($o->status === 'requested')
            <div class="sm-steps-2" style="margin-bottom: 24px;">
                @if ($isApprover)
                    <form method="POST" action="{{ route('freeze.override.approve', $o) }}" class="sm-panel" style="margin-bottom: 0;">@csrf<div class="sm-panel-body"><p style="margin: 0 0 10px;">Approving opens a window of {{ $o->days }} {{ $o->days === 1 ? 'day' : 'days' }} for {{ $o->requester?->name }}. Every change is recorded.</p><input type="text" name="note" maxlength="300" placeholder="Note (optional)" class="sm-input" style="margin-bottom: 10px;"><button type="submit" class="sm-btn" style="width: 100%;">Approve</button></div></form>
                    <form method="POST" action="{{ route('freeze.override.reject', $o) }}" class="sm-panel" style="margin-bottom: 0;">@csrf<div class="sm-panel-body"><input type="text" name="note" required maxlength="300" placeholder="Why is it not approved?" class="sm-input" style="margin-bottom: 10px;"><button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Do Not Approve</button></div></form>
                @else<div class="sm-note" style="grid-column: 1 / -1;">Waiting for the headteacher or an administrator.@if ($mine)<form method="POST" action="{{ route('freeze.override.cancel', $o) }}" style="margin-top: 10px;">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Cancel the Request</button></form>@endif</div>@endif
            </div>
        @elseif ($o->status === 'approved')
            <div class="sm-note" style="margin: 0 0 22px;"><strong>Open until {{ $o->expires_at->format('d M Y, H:i') }}.</strong> Approved by {{ $o->decider?->name }}. {{ $o->decision_note }} {{ $o->integrity_ok === false ? 'Warning: the data had already changed outside a correction before this window opened.' : '' }}
                <br>Make the changes in the usual places (marks, comments or attendance). Everything you change in the allowed scope is recorded here. When you are done:
                <form method="POST" action="{{ route('freeze.override.close', $o) }}" style="margin-top: 10px; display: flex; gap: 8px;">@csrf<input type="text" name="note" maxlength="500" placeholder="What was done (optional)" class="sm-input"><button type="submit" class="sm-btn" onclick="return confirm('Finish the correction and freeze the report cards again?')">Finish and Freeze Again</button></form></div>
        @elseif (in_array($o->status, ['closed', 'expired'], true))
            <div class="sm-note" style="margin: 0 0 22px;"><strong>{{ $o->status === 'expired' ? 'Expired' : 'Finished' }} {{ $o->closed_at?->format('d M Y, H:i') }}.</strong> {{ $o->changes_count }} {{ $o->changes_count === 1 ? 'change' : 'changes' }} to {{ $o->learners_count }} {{ $o->learners_count === 1 ? 'learner' : 'learners' }}. {{ $o->close_note }}</div>
        @elseif ($o->status === 'rejected')<div class="sm-note" style="margin: 0 0 22px;"><strong>Not approved by {{ $o->decider?->name }}.</strong> {{ $o->decision_note }}</div>@endif

        @if ($changes->total() > 0)
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Changes Made</h2><p>{{ $changes->total() }} recorded</p></div></div><div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;"><thead><tr><th>When</th><th>Who</th><th>What</th><th>Was</th><th>Now</th></tr></thead>
                <tbody>@foreach ($changes as $c)<tr><td>{{ $c->created_at->format('d M H:i') }}</td><td>{{ $c->user?->name }}</td><td>{{ $c->summary }}</td><td class="sm-meta">{{ collect($c->old_values ?? [])->map(fn ($v, $k) => "$k: " . ($v ?? '-'))->implode('; ') ?: '-' }}</td><td class="sm-meta">{{ collect($c->new_values ?? [])->map(fn ($v, $k) => "$k: " . ($v ?? '-'))->implode('; ') ?: '-' }}</td></tr>@endforeach</tbody></table></div>
                @if ($changes->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $changes->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $changes->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $changes->currentPage() }} of {{ $changes->lastPage() }}</span><a href="{{ $changes->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $changes->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif</div>
        @endif
    </div></div>
</x-app-layout>
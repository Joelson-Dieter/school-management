@php use App\Support\Money; [$label, $badge] = $s->statusMeta(); $welfare = \App\Support\Welfare\Access::team(auth()->user()); @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $s->number }}: {{ $s->student->full_name }}</h1>
            <p class="sm-subtitle"><span class="sm-badge {{ $badge }}">{{ $label }}</span> &nbsp;<a href="{{ route('sponsor.programmes.show', $s->programme) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $s->programme->name }}</a> · {{ $s->programme->sponsor->name }} · {{ $s->student->section?->schoolClass?->name }} {{ $s->student->section?->name }}</p></div>
            <a href="{{ route('sponsor.index') }}" class="sm-btn sm-btn-outline">Sponsorship</a></div>
        @include('donors._nav')
        @include('fees._alerts')

        @if ($s->status === 'proposed')
            <div class="sm-alert"><div><strong>Waiting for approval.</strong> Proposed by {{ $s->proposer?->name }}.{{ $s->consent_given ? '' : ' The family\'s agreement has not been recorded, so it cannot be approved yet.' }}</div></div>
            @if ($canApprove)
                <div class="sm-steps-2" style="margin-bottom: 24px;">
                    <form method="POST" action="{{ route('sponsor.approve', $s) }}" class="sm-panel" style="margin-bottom: 0;">@csrf<div class="sm-panel-body"><p style="margin: 0 0 12px;">Approving makes the sponsorship active{{ in_array('feeding', $s->coversList() ?? []) ? '' : '' }}. Meals-covering sponsorships also set the learner to sponsored meals.</p><button type="submit" class="sm-btn" style="width: 100%;">Approve</button></div></form>
                    <form method="POST" action="{{ route('sponsor.decline', $s) }}" class="sm-panel" style="margin-bottom: 0;">@csrf<div class="sm-panel-body"><input type="text" name="reason" required maxlength="200" placeholder="Why is it declined?" class="sm-input" style="margin-bottom: 10px;"><button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Decline</button></div></form>
                </div>
            @endif
        @endif

        <div class="sm-stats" style="grid-template-columns: repeat(3, 1fr);">
            <div class="sm-stat"><div><p class="sm-stat-label">Sponsor Pays Each Term</p><p class="sm-stat-value" style="font-size: 22px;">{{ $s->fee_percent ? $s->fee_percent . '% of fees' : 'KES ' . number_format($s->amount_per_term, 2) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Covers</p><p class="sm-stat-value" style="font-size: 18px;">{{ collect(array_filter(explode(',', (string) $s->covers)))->map(fn ($c) => \App\Models\SponsorshipProgramme::COVERS[$c] ?? $c)->implode(', ') ?: $s->programme->coversLabel() }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Learner's Fee Balance (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($balance, false) }}</p></div></div>
        </div>

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div>
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Terms</h2><p>From Term {{ $s->from_term }}, {{ $s->from_year }}{{ $s->to_year ? ' to Term ' . $s->to_term . ', ' . $s->to_year : ' with no end date' }}</p></div></div>
                    <div class="sm-table-wrap"><table class="sm-table" style="min-width: 520px;"><thead><tr><th>Term</th><th class="sm-num">Due</th><th class="sm-num">Paid</th><th class="sm-num">Owed</th><th>Status</th></tr></thead>
                        <tbody>@forelse ($s->terms as $t)<tr><td>Term {{ $t->term }}, {{ $t->year }}</td><td class="sm-num">{{ Money::format($t->due, false) }}</td><td class="sm-num">{{ Money::format($t->applied, false) }}</td><td class="sm-num {{ $t->outstanding() > 0 ? 'sm-over' : '' }}">{{ Money::format($t->outstanding(), false) }}</td><td>{{ ucfirst($t->status) }}</td></tr>@empty<tr><td colspan="5"><div class="sm-empty" style="padding: 24px;"><p>No dues yet. Generate this term's dues under Dues and Payments.</p></div></td></tr>@endforelse</tbody></table></div></div>

                @if ($canManage)
                    <form method="POST" action="{{ route('sponsor.note', $s) }}" class="sm-panel">@csrf
                        <div class="sm-panel-head"><div><h2>Note for the Sponsor Report</h2><p>A short, kind update. It appears in the sponsor's report only if the family agreed to share progress.</p></div></div>
                        <div class="sm-panel-body"><div class="sm-form-grid"><div class="sm-field"><label class="sm-label">Term</label><select name="term" class="sm-input">@foreach ([1, 2, 3] as $t)<option value="{{ $t }}">Term {{ $t }}</option>@endforeach</select></div><div class="sm-field"><label class="sm-label">Year</label><input type="number" name="year" min="2020" max="2100" value="{{ now()->year }}" class="sm-input"></div>
                            <div class="sm-field sm-field-full"><label class="sm-label">Note</label><textarea name="note" rows="3" required maxlength="1500" class="sm-input"></textarea></div></div>
                            @foreach ($s->updates as $u)<div class="sm-kv"><span><strong>Term {{ $u->term }}, {{ $u->year }}</strong><br><small>{{ $u->note }} · {{ $u->writer?->name }}</small></span></div>@endforeach</div>
                        <div class="sm-form-footer"><button type="submit" class="sm-btn">Save Note</button></div></form>
                @endif
            </div>

            <div>
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>The Family's Agreement</h2></div></div><div class="sm-panel-body">
                    <div class="sm-kv"><span>Agreed</span><span>{{ $s->consent_given ? 'Yes, ' . $s->consent_on?->format('d M Y') . ' (' . $s->consent_by . ')' : 'Not recorded' }}</span></div>
                    <div class="sm-kv"><span>Sponsor sees the learner as</span><span>{{ $s->alias() }}</span></div>
                    <div class="sm-kv"><span>Progress shared</span><span>{{ $s->share_progress ? 'Yes' : 'No' }}</span></div>
                    @if ($welfare && $s->selection_note)<div class="sm-note" style="margin-top: 12px;"><strong>Why this learner (confidential):</strong><br>{{ $s->selection_note }}</div>@endif

                    @if ($canManage && in_array($s->status, ['proposed', 'active', 'suspended'], true))
                        <details style="margin-top: 14px;"><summary class="sm-panel-summary" style="padding: 0; background: none; color: var(--sm-primary);">Change agreement or amount</summary>
                            <form method="POST" action="{{ route('sponsor.update', $s) }}" style="display: grid; gap: 8px; margin-top: 10px;">@csrf @method('PUT')
                                <label class="sm-check"><input type="checkbox" name="consent_given" value="1" @checked($s->consent_given)> The family has agreed</label>
                                <input type="date" name="consent_on" max="{{ today()->format('Y-m-d') }}" value="{{ $s->consent_on?->format('Y-m-d') }}" class="sm-input"><input type="text" name="consent_by" maxlength="120" value="{{ $s->consent_by }}" placeholder="Who agreed" class="sm-input">
                                <select name="identity" class="sm-input"><option value="code" @selected($s->identity === 'code')>Code only</option><option value="initials" @selected($s->identity === 'initials')>Initials</option><option value="first_name" @selected($s->identity === 'first_name')>First name</option></select>
                                <label class="sm-check"><input type="checkbox" name="share_progress" value="1" @checked($s->share_progress)> Share attendance and progress</label>
                                <input type="number" name="amount_per_term" min="0" step="0.01" value="{{ $s->amount_per_term }}" class="sm-input" placeholder="Amount each term"><input type="number" name="fee_percent" min="0" max="100" step="0.01" value="{{ $s->fee_percent }}" class="sm-input" placeholder="Or % of fees">
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;"><select name="to_term" class="sm-input"><option value="">No end</option>@foreach ([1, 2, 3] as $t)<option value="{{ $t }}" @selected($s->to_term === $t)>Term {{ $t }}</option>@endforeach</select><input type="number" name="to_year" min="2020" max="2100" value="{{ $s->to_year }}" class="sm-input" placeholder="Year"></div>
                                @error('share_progress') <p class="sm-error">{{ $message }}</p> @enderror<button type="submit" class="sm-btn sm-btn-sm">Save</button></form></details>
                    @endif
                </div></div>

                @if ($canManage && in_array($s->status, ['active', 'suspended'], true))
                    <div class="sm-panel"><div class="sm-panel-body">
                        <form method="POST" action="{{ route('sponsor.suspend', $s) }}" style="margin-bottom: 14px;">@csrf<button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">{{ $s->status === 'active' ? 'Suspend' : 'Resume' }} the Sponsorship</button></form>
                        <form method="POST" action="{{ route('sponsor.end', $s) }}" onsubmit="return confirm('End this sponsorship?')">@csrf<input type="text" name="reason" required maxlength="200" placeholder="Why is it ending?" class="sm-input" style="margin-bottom: 8px;"><button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">End the Sponsorship</button></form>
                    </div></div>
                @endif
                @if ($s->ended_on)<div class="sm-note">Ended {{ $s->ended_on->format('d M Y') }}: {{ $s->end_reason }}</div>@endif
            </div>
        </div>
    </div></div>
</x-app-layout>
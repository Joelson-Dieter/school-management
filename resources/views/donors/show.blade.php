@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header">
            <div><h1 class="sm-title">{{ $donor->name }}</h1><p class="sm-subtitle">{{ $types[$donor->type] ?? $donor->type }}{{ $donor->town ? ' · ' . $donor->town : '' }} · manager {{ $donor->manager?->name ?? 'none' }}{{ $donor->isAnonymous() ? ' · anonymous in board reports' : '' }}{{ $donor->tags ? ' · ' . $donor->tags : '' }}</p></div>
            <div class="sm-header-actions"><a href="{{ route('donors.index') }}" class="sm-btn sm-btn-outline">All Donors</a>
                @if ($canManage)<a href="{{ route('pledges.create', ['donor' => $donor->id]) }}" class="sm-btn sm-btn-outline">Record a Pledge</a><a href="{{ route('income.create', ['payer' => $donor->id]) }}" class="sm-btn sm-btn-outline">Record a Gift</a><a href="{{ route('donors.edit', $donor) }}" class="sm-btn">Edit</a>@endif</div>
        </div>

        @include('donors._nav')
        @include('fees._alerts')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Given, All Time (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($totals['total'], false) }}</p><p class="sm-meta" style="margin: 2px 0 0;">{{ $totals['gifts'] }} {{ $totals['gifts'] === 1 ? 'gift' : 'gifts' }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">This Year (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($totals['this_year'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Pledged, Not Yet Received (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($totals['pledged'], false) }}</p><p class="sm-meta" style="margin: 2px 0 0;">{{ $totals['overdue'] }} overdue</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Last Gift</p><p class="sm-stat-value" style="font-size: 20px;">{{ $totals['last'] ? \Carbon\Carbon::parse($totals['last'])->format('d M Y') : 'None' }}</p></div></div>
        </div>

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div>
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Contact</h2></div></div><div class="sm-panel-body">
                    <div class="sm-kv"><span>Contact person</span><span>{{ $donor->contact_person ?: '-' }}</span></div><div class="sm-kv"><span>Phone</span><span>{{ $donor->phone ?: '-' }}</span></div><div class="sm-kv"><span>Email</span><span>{{ $donor->email ?: '-' }}</span></div>
                    <div class="sm-kv"><span>Address</span><span>{{ collect([$donor->address, $donor->town])->filter()->implode(', ') ?: '-' }}</span></div>
                    <div class="sm-kv"><span>Prefers</span><span>{{ ucfirst($donor->preferred_contact) }}{{ $donor->updates_consent ? ' · agreed to updates' : ' · has not agreed to updates' }}</span></div>
                    @if ($donor->notes)<div class="sm-note" style="margin-top: 12px;">{{ $donor->notes }}</div>@endif
                </div></div>

                <div class="sm-panel"><div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>Recent Gifts</h2></div>
                    @if ($canManage)<a href="{{ route('donors.statement', [$donor, 'year' => now()->year]) }}" target="_blank" class="sm-btn sm-btn-sm sm-btn-light">{{ now()->year }} Statement PDF</a>@endif</div></div>
                    <div class="sm-table-wrap"><table class="sm-table" style="min-width: 520px;"><thead><tr><th>Date</th><th>For</th><th class="sm-num">Amount</th><th></th></tr></thead>
                        <tbody>@forelse ($gifts as $g)<tr><td>{{ $g->received_on->format('d M Y') }}<div class="sm-meta">{{ $g->number }}</div></td><td>{{ \Illuminate\Support\Str::limit($g->income?->title, 40) }}</td><td class="sm-num">{{ Money::format($g->amount, false) }}</td>
                            <td>@if ($canManage)<details><summary class="sm-btn sm-btn-sm sm-btn-outline" style="cursor: pointer;">Thank</summary>
                                <form method="POST" action="{{ route('donors.thanks', $donor) }}" style="margin-top: 8px; width: 280px;">@csrf<input type="hidden" name="receipt_id" value="{{ $g->id }}"><textarea name="message" rows="3" required class="sm-input">Thank you for your generous gift. It makes a real difference to our learners.</textarea>
                                    <button type="submit" class="sm-btn sm-btn-sm" style="margin-top: 6px;">Email Thank You</button> <a href="{{ route('donors.statement', [$donor, 'receipt' => $g->id, 'year' => $g->received_on->year]) }}" target="_blank" class="sm-btn sm-btn-sm sm-btn-outline" style="margin-top: 6px;">Letter PDF</a></form></details>@endif</td></tr>
                        @empty<tr><td colspan="4"><div class="sm-empty" style="padding: 24px;"><p>No gifts recorded yet.</p></div></td></tr>@endforelse</tbody></table></div></div>

                @if ($funds->isNotEmpty())
                    <div class="sm-panel"><div class="sm-panel-head"><div><h2>Restricted Gifts</h2><p>Money given for a stated purpose, and what is left</p></div></div><div class="sm-panel-body">
                        @foreach ($funds as $f)<div class="sm-kv"><span><a href="{{ route('income.show', $f['income']) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $f['income']->title }}</a><br><small>{{ $f['income']->purpose }}</small></span><span>{{ Money::format($f['left']) }} left</span></div>@endforeach</div></div>
                @endif
            </div>

            <div>
                @if ($pledges->isNotEmpty())
                    <div class="sm-panel"><div class="sm-panel-head"><div><h2>Pledges</h2></div></div><div class="sm-panel-body">
                        @foreach ($pledges as $p)@php [$pl, $pb] = $p->statusMeta(); @endphp<div class="sm-kv"><span><a href="{{ route('pledges.show', $p) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $p->number }}</a><br><small>{{ $p->title }}</small></span><span>{{ Money::format($p->total) }}<br><span class="sm-badge {{ $pb }}">{{ $pl }}</span></span></div>@endforeach</div></div>
                @endif
                @if ($sponsored->isNotEmpty())
                    <div class="sm-panel"><div class="sm-panel-head"><div><h2>Sponsored Learners</h2></div></div><div class="sm-panel-body">
                        @foreach ($sponsored as $s)<div class="sm-kv"><span><a href="{{ route('sponsor.show', $s) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $s->number }}</a><br><small>{{ $s->programme->name }} · {{ $s->alias() }}</small></span><span>{{ $s->statusMeta()[0] }}</span></div>@endforeach</div></div>
                @endif

                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Conversations and Follow-ups</h2></div></div><div class="sm-panel-body">
                    @if ($canManage)
                        <form method="POST" action="{{ route('donors.comm', $donor) }}" style="display: grid; gap: 8px; margin-bottom: 16px;">@csrf
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;"><select name="type" class="sm-input">@foreach (\App\Models\DonorCommunication::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select><input type="date" name="occurred_on" required max="{{ today()->format('Y-m-d') }}" value="{{ today()->format('Y-m-d') }}" class="sm-input"></div>
                            <textarea name="summary" rows="2" required maxlength="3000" placeholder="What was said or done?" class="sm-input"></textarea>
                            <div style="display: grid; grid-template-columns: 1fr auto; gap: 8px; align-items: center;"><div><label class="sm-label" style="margin: 0;">Follow up on (optional)</label><input type="date" name="follow_up_on" min="{{ today()->format('Y-m-d') }}" class="sm-input"></div><button type="submit" class="sm-btn" style="align-self: end;">Save</button></div>
                        </form>
                    @endif
                    @forelse ($comms as $c)
                        <div class="sm-kv"><span><strong>{{ $c->typeLabel() }}</strong> · {{ $c->occurred_on->format('d M Y') }}<br><small>{{ $c->summary }}<br>{{ $c->creator?->name }}</small>@if ($c->follow_up_on)<br><small class="{{ ! $c->follow_up_done && $c->follow_up_on->lte(today()) ? 'sm-over' : '' }}">Follow up {{ $c->follow_up_on->format('d M') }}{{ $c->follow_up_done ? ' (done)' : '' }}</small>@endif</span>
                            <span>@if ($canManage && $c->follow_up_on)<form method="POST" action="{{ route('donors.comm.done', $c) }}">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">{{ $c->follow_up_done ? 'Reopen' : 'Done' }}</button></form>@endif</span></div>
                    @empty<p class="sm-meta" style="margin: 0;">Nothing recorded yet.</p>@endforelse
                </div></div>
            </div>
        </div>
    </div></div>
</x-app-layout>
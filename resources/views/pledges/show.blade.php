@php use App\Support\Money; [$label, $badge] = $pledge->statusMeta(); @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $pledge->number }}: {{ $pledge->title }}</h1><p class="sm-subtitle"><span class="sm-badge {{ $badge }}">{{ $label }}</span> &nbsp;<a href="{{ route('donors.show', $pledge->payer) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $pledge->payer->name }}</a> · {{ \App\Models\Pledge::FREQUENCIES[$pledge->frequency] ?? '' }}{{ $pledge->campaign ? ' · ' . $pledge->campaign->name : '' }}</p></div>
            <div class="sm-header-actions"><a href="{{ route('pledges.index') }}" class="sm-btn sm-btn-outline">All Pledges</a>@if ($canManage && $pledge->status !== 'cancelled' && $s['outstanding'] > 0)<form method="POST" action="{{ route('pledges.remind', $pledge) }}">@csrf<button type="submit" class="sm-btn sm-btn-outline">Email a Reminder</button></form>@endif</div></div>
        @include('donors._nav')
        @include('fees._alerts')

        <div class="sm-stats" style="grid-template-columns: repeat(3, 1fr);">
            <div class="sm-stat"><div><p class="sm-stat-label">Promised (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($s['promised'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Received (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($s['received'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Outstanding (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($s['outstanding'], false) }}</p></div></div>
        </div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Instalments</h2><p>Each is an expected payment in Other Income. Record the money there when it arrives.</p></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;"><thead><tr><th>#</th><th>Due</th><th class="sm-num">Amount</th><th class="sm-num">Received</th><th>Status</th><th></th></tr></thead>
                <tbody>@foreach ($s['incomes'] as $i)@php [$il, $ib] = $i->statusMeta(); @endphp<tr style="{{ $i->status === 'cancelled' ? 'opacity: .55;' : '' }}"><td>{{ $i->instalment_no }}</td><td class="{{ $i->isOverdue() ? 'sm-over' : '' }}">{{ $i->due_date?->format('d M Y') }}</td><td class="sm-num">{{ Money::format($i->amount, false) }}</td><td class="sm-num">{{ Money::format($i->received ?? 0, false) }}</td><td><span class="sm-badge {{ $ib }}">{{ $il }}</span></td>
                    <td><a href="{{ route('income.show', $i) }}" class="sm-btn sm-btn-sm {{ $canReceive && in_array($i->status, ['expected', 'partial'], true) ? '' : 'sm-btn-outline' }}">{{ $canReceive && in_array($i->status, ['expected', 'partial'], true) ? 'Receive' : 'Open' }}</a></td></tr>@endforeach</tbody></table></div></div>

        @if ($canManage && $pledge->status === 'active')
            <form method="POST" action="{{ route('pledges.cancel', $pledge) }}" class="sm-panel no-print" onsubmit="return confirm('Cancel this pledge? Instalments not yet received are cancelled.')">@csrf
                <div class="sm-panel-body"><label class="sm-label">Cancel this pledge</label><input type="text" name="reason" required maxlength="300" placeholder="Why?" class="sm-input @error('reason') sm-input-error @enderror" style="margin-bottom: 10px;">@error('reason') <p class="sm-error">{{ $message }}</p> @enderror<button type="submit" class="sm-btn sm-btn-outline">Cancel Pledge</button></div></form>
        @endif
    </div></div>
</x-app-layout>
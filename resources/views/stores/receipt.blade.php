@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $receipt->number }}</h1><p class="sm-subtitle">{{ $receipt->supplierName() }} · {{ $receipt->received_on->format('d M Y') }}{{ $receipt->reference ? ' · ' . $receipt->reference : '' }}{!! $receipt->isVoid() ? ' · <span class="sm-badge sm-badge-suspended">Void</span>' : '' !!}</p></div>
            <div class="sm-header-actions no-print"><a href="{{ route('stores.receipts') }}" class="sm-btn sm-btn-outline">All Deliveries</a><button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print</button></div></div>
        @include('stores._nav')
        @include('fees._alerts')

        @if ($receipt->isVoid())<div class="sm-alert"><div><strong>Void:</strong> {{ $receipt->void_reason }}</div></div>@endif

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>What Arrived</h2><p>Received by {{ $receipt->receiver?->name }} · total {{ Money::format($receipt->total) }}</p></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;">
                <thead><tr><th>Item</th><th class="sm-num">Quantity</th><th class="sm-num">Cost each</th><th class="sm-num">Total</th><th>Expiry</th><th class="sm-num">Used since</th></tr></thead>
                <tbody>@foreach ($lines as $l)@php $m = $l['movement']; @endphp
                    <tr><td><a href="{{ route('stores.item', $m->item) }}" class="sm-name" style="text-decoration: none;">{{ $m->item->name }}</a></td><td class="sm-num">{{ $m->item->fmt($m->quantity) }}</td><td class="sm-num">{{ number_format($m->unit_cost, 2) }}</td><td class="sm-num">{{ Money::format($m->value, false) }}</td><td>{{ $l['batch']?->expiry_date?->format('d M Y') ?? '-' }}</td><td class="sm-num">{{ $l['used'] > 0 ? $m->item->fmt($l['used']) : '-' }}</td></tr>
                @endforeach</tbody></table></div></div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>The Expense</h2></div></div><div class="sm-panel-body">
            @if ($receipt->expense)<div class="sm-kv"><span><a href="{{ route('expenses.show', $receipt->expense) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $receipt->expense->number }}</a></span><span>{{ Money::format($receipt->expense->amount) }} · {{ $receipt->expense->statusMeta()[0] }}</span></div>
            @else<p class="sm-meta" style="margin: 0;">No expense is linked to this delivery.</p>@endif</div></div>

        @if ($canManage && ! $receipt->isVoid())
            <form method="POST" action="{{ route('stores.receipts.void', $receipt) }}" class="sm-panel no-print" onsubmit="return confirm('Void this delivery? The stock is removed again, if none has been used.')">@csrf
                <div class="sm-panel-body"><label class="sm-label">Void this delivery</label><input type="text" name="reason" required maxlength="300" placeholder="Why is it being voided?" class="sm-input @error('reason') sm-input-error @enderror" style="margin-bottom: 10px;">@error('reason') <p class="sm-error">{{ $message }}</p> @enderror
                    <button type="submit" class="sm-btn sm-btn-outline">Void Delivery</button></div></form>
        @endif
    </div></div>
</x-app-layout>
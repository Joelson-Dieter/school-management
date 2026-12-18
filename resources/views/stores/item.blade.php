@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $item->name }}</h1><p class="sm-subtitle">{{ $item->category?->name }} · {{ $item->unit }}{{ $item->active ? '' : ' · hidden' }}</p></div>
            <div class="sm-header-actions"><a href="{{ route('stores.items') }}" class="sm-btn sm-btn-outline">All Items</a>
                @if ($canManage)<a href="{{ route('stores.item.edit', $item) }}" class="sm-btn sm-btn-outline">Edit</a><form method="POST" action="{{ route('stores.item.toggle', $item) }}">@csrf<button type="submit" class="sm-btn sm-btn-outline">{{ $item->active ? 'Hide' : 'Show' }}</button></form>@endif</div></div>

        @include('stores._nav')
        @include('fees._alerts')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">On Hand</p><p class="sm-stat-value" style="font-size: 22px;">{{ $item->fmt($item->qty) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Value (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($value, false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Reorder At</p><p class="sm-stat-value" style="font-size: 22px;">{{ $item->reorder_level > 0 ? $item->fmt($item->reorder_level) : '-' }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Last Price Paid</p><p class="sm-stat-value" style="font-size: 22px;">{{ $item->last_cost > 0 ? number_format($item->last_cost, 2) : '-' }}</p></div></div>
        </div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>On the Shelf</h2><p>Used in this order: earliest expiry first, then oldest</p></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 560px;">
                <thead><tr><th>Received</th><th>Expires</th><th class="sm-num">Left</th><th class="sm-num">Cost each</th><th class="sm-num">Value</th></tr></thead>
                <tbody>@forelse ($batches as $b)<tr><td>{{ $b->received_on->format('d M Y') }}</td><td class="{{ $b->expiry_date && $b->expiry_date->isPast() ? 'sm-over' : '' }}">{{ $b->expiry_date?->format('d M Y') ?? '-' }}</td><td class="sm-num">{{ $item->fmt($b->qty_left) }}</td><td class="sm-num">{{ number_format($b->unit_cost, 2) }}</td><td class="sm-num">{{ Money::format($b->qty_left * $b->unit_cost, false) }}</td></tr>@empty<tr><td colspan="5"><div class="sm-empty" style="padding: 24px;"><p>None on the shelf.</p></div></td></tr>@endforelse</tbody></table></div></div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>History</h2></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;">
                <thead><tr><th>Date</th><th>What</th><th class="sm-num">Quantity</th><th class="sm-num">Value</th><th>Details</th><th>By</th></tr></thead>
                <tbody>@foreach ($movements as $m)
                    <tr><td>{{ $m->moved_on->format('d M Y') }}</td><td>{{ $m->typeLabel() }}</td><td class="sm-num {{ $m->quantity < 0 ? 'sm-flow-out' : 'sm-flow-in' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($m->quantity, 3), '0'), '.') }}</td><td class="sm-num">{{ Money::format(abs($m->value), false) }}</td>
                        <td class="sm-meta">@if ($m->receipt)<a href="{{ route('stores.receipt', $m->receipt) }}" style="color: var(--sm-primary);">{{ $m->receipt->number }}</a>@endif {{ $m->issued_to ? 'To ' . $m->issued_to : '' }} {{ $m->reason }} {{ $m->note }}</td><td>{{ $m->creator?->name }}</td></tr>
                @endforeach</tbody></table></div>
            @if ($movements->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $movements->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $movements->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $movements->currentPage() }} of {{ $movements->lastPage() }}</span><a href="{{ $movements->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $movements->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
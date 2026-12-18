@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Deliveries</h1></div><a href="{{ route('stores.receive') }}" class="sm-btn">Receive a Delivery</a></div>
        @include('stores._nav')
        @include('fees._alerts')
        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;">
            <thead><tr><th>Delivery</th><th>Date</th><th>Supplier</th><th>Reference</th><th class="sm-num">Total (KES)</th><th>Expense</th><th></th></tr></thead>
            <tbody>
                @forelse ($receipts as $r)
                    <tr style="{{ $r->isVoid() ? 'opacity: .55;' : '' }}"><td><a href="{{ route('stores.receipt', $r) }}" class="sm-name" style="text-decoration: none;">{{ $r->number }}</a>{!! $r->isVoid() ? ' <span class="sm-badge sm-badge-suspended">Void</span>' : '' !!}</td><td>{{ $r->received_on->format('d M Y') }}</td><td>{{ $r->supplierName() }}</td><td>{{ $r->reference }}</td><td class="sm-num">{{ Money::format($r->total, false) }}</td>
                        <td>@if ($r->expense)<a href="{{ route('expenses.show', $r->expense) }}" class="sm-name" style="text-decoration: none;">{{ $r->expense->number }}</a>@else<span class="sm-meta">None</span>@endif</td><td><a href="{{ route('stores.receipt', $r) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>
                @empty<tr><td colspan="7"><div class="sm-empty"><h3>No deliveries yet</h3></div></td></tr>@endforelse
            </tbody></table></div>
            @if ($receipts->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $receipts->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $receipts->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $receipts->currentPage() }} of {{ $receipts->lastPage() }}</span><a href="{{ $receipts->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $receipts->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
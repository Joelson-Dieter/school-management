@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Stock Items</h1><p class="sm-subtitle">Everything the school keeps in stores, with how much is on hand.</p></div>
            @if ($canManage)<div class="sm-header-actions"><a href="{{ route('stores.categories') }}" class="sm-btn sm-btn-outline">Categories</a><a href="{{ route('stores.item.create') }}" class="sm-btn">Add Item</a></div>@endif</div>

        @include('stores._nav')
        @include('fees._alerts')

        <form method="GET" action="{{ route('stores.items') }}" class="sm-panel"><div class="sm-filters" style="grid-template-columns: 2fr 1.4fr auto auto auto;">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search items..." class="sm-input">
            <select name="category" class="sm-input"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) request('category') === $c->id)>{{ $c->name }}</option>@endforeach</select>
            <label class="sm-check"><input type="checkbox" name="low" value="1" @checked(request()->boolean('low'))> Low only</label>
            <label class="sm-check"><input type="checkbox" name="show" value="all" @checked(request('show') === 'all')> Hidden too</label>
            <button type="submit" class="sm-btn">Filter</button></div></form>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 860px;">
            <thead><tr><th>Item</th><th>Category</th><th class="sm-num">On hand</th><th class="sm-num">Reorder at</th><th class="sm-num">Value (KES)</th><th>Next expiry</th><th></th></tr></thead>
            <tbody>
                @forelse ($items as $i)
                    <tr style="{{ $i->active ? '' : 'opacity: .55;' }}">
                        <td><a href="{{ route('stores.item', $i) }}" class="sm-name" style="text-decoration: none;">{{ $i->name }}</a></td>
                        <td>{{ $i->category?->name }}</td>
                        <td class="sm-num {{ $i->isLow() ? 'sm-over' : '' }}">{{ $i->fmt($i->qty) }}@if ($i->isLow())<div class="sm-meta">low</div>@endif</td>
                        <td class="sm-num">{{ $i->reorder_level > 0 ? $i->fmt($i->reorder_level) : '-' }}</td>
                        <td class="sm-num">{{ Money::format($value[$i->id] ?? 0, false) }}</td>
                        <td>@if ($soonest[$i->id] ?? null){{ \Carbon\Carbon::parse($soonest[$i->id])->format('d M Y') }}@else <span class="sm-meta">-</span> @endif</td>
                        <td><a href="{{ route('stores.item', $i) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="sm-empty"><h3>No items</h3><p>Add the things the school keeps in stores, then receive a delivery.</p>@if ($canManage)<a href="{{ route('stores.item.create') }}" class="sm-btn">Add Item</a>@endif</div></td></tr>
                @endforelse
            </tbody></table></div>
            @if ($items->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $items->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $items->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $items->currentPage() }} of {{ $items->lastPage() }}</span><a href="{{ $items->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $items->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Stock Take</h1><p class="sm-subtitle">Count what is really on the shelf and correct the system.</p></div><a href="{{ route('stores.take.create') }}" class="sm-btn">Start a Stock Take</a></div>
        @include('stores._nav')
        @include('fees._alerts')
        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;">
            <thead><tr><th>Date</th><th>Counted</th><th>Differed</th><th class="sm-num">Net variance (KES)</th><th>By</th><th></th></tr></thead>
            <tbody>@forelse ($takes as $t)<tr><td>{{ $t->taken_on->format('d M Y') }}<div class="sm-meta">{{ $t->note }}</div></td><td>{{ $t->items_counted }}</td><td>{{ $t->items_differing }}</td><td class="sm-num {{ $t->variance_value < 0 ? 'sm-over' : '' }}">{{ Money::format($t->variance_value, false) }}</td><td>{{ $t->creator?->name }}</td><td><a href="{{ route('stores.take', $t) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>@empty<tr><td colspan="6"><div class="sm-empty"><h3>No stock take yet</h3><p>Do one at the start, and then at the end of each term.</p></div></td></tr>@endforelse</tbody></table></div></div>
    </div></div>
</x-app-layout>
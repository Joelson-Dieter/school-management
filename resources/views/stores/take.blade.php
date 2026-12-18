@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Stock Take, {{ $take->taken_on->format('d M Y') }}</h1><p class="sm-subtitle">{{ $take->note }} · by {{ $take->creator?->name }}</p></div><a href="{{ route('stores.takes') }}" class="sm-btn sm-btn-outline">All Stock Takes</a></div>
        @include('stores._nav')
        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;">
            <thead><tr><th>Item</th><th class="sm-num">System said</th><th class="sm-num">Counted</th><th class="sm-num">Difference</th><th class="sm-num">Value (KES)</th></tr></thead>
            <tbody>@foreach ($take->lines as $l)<tr style="{{ abs($l->variance_qty) < 0.0005 ? 'opacity: .6;' : '' }}"><td>{{ $l->item->name }}</td><td class="sm-num">{{ $l->item->fmt($l->system_qty) }}</td><td class="sm-num">{{ $l->item->fmt($l->counted_qty) }}</td><td class="sm-num {{ $l->variance_qty < 0 ? 'sm-over' : '' }}">{{ $l->variance_qty > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($l->variance_qty, 3), '0'), '.') }}</td><td class="sm-num">{{ Money::format($l->variance_value, false) }}</td></tr>@endforeach
                <tr class="sm-grand-row"><td colspan="4">Net variance</td><td class="sm-num">{{ Money::format($take->variance_value, false) }}</td></tr></tbody></table></div></div>
    </div></div>
</x-app-layout>
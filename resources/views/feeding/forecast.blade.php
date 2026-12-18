<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Stock Forecast</h1><p class="sm-subtitle">What the weekly menu needs for the next {{ $days }} school days, for {{ number_format($f['enrolled']) }} learners (plus {{ config('stores.servings_buffer') }}% extra), against what is in stock.</p></div>
            <div class="sm-header-actions no-print">@foreach ([5, 10, 20] as $n)<a href="{{ route('feeding.forecast', ['days' => $n]) }}" class="sm-btn {{ $days === $n ? '' : 'sm-btn-outline' }}">{{ $n }} days</a>@endforeach<button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print Shopping List</button></div></div>
        @include('stores._nav')

        @if ($f['rows']->isEmpty())<div class="sm-alert"><div>The weekly menu is empty, or no learner is enrolled for meals. <a href="{{ route('feeding.menu') }}">Set the menu</a> and <a href="{{ route('feeding.enrolment') }}">who eats</a>.</div></div>@endif

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>{{ \Carbon\Carbon::parse($f['dates'][0])->format('D d M') }} to {{ \Carbon\Carbon::parse(end($f['dates']))->format('D d M') }}</h2><p>Shortages first. Cover is how many serving days the stock lasts at your recent usage.</p></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;">
                <thead><tr><th>Item</th><th class="sm-num">Needed</th><th class="sm-num">In stock</th><th class="sm-num">To buy</th><th class="sm-num">Cover (days)</th></tr></thead>
                <tbody>@foreach ($f['rows'] as $r)<tr><td><a href="{{ route('stores.item', $r['item']) }}" class="sm-name" style="text-decoration: none;">{{ $r['item']->name }}</a></td><td class="sm-num">{{ $r['item']->fmt($r['needed']) }}</td><td class="sm-num">{{ $r['item']->fmt($r['stock']) }}</td>
                    <td class="sm-num {{ $r['short'] > 0 ? 'sm-over' : '' }}">{{ $r['short'] > 0 ? $r['item']->fmt($r['short']) : 'Enough' }}</td><td class="sm-num {{ $r['cover'] !== null && $r['cover'] < 5 ? 'sm-over' : '' }}">{{ $r['cover'] ?? '-' }}</td></tr>@endforeach</tbody></table></div></div>
    </div></div>
</x-app-layout>
@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Feeding Report</h1><p class="sm-subtitle">Term {{ $r['term'] }}, {{ $r['year'] }} · {{ $r['from']->format('d M') }} to {{ $r['to']->format('d M Y') }}</p></div>
            <div class="sm-header-actions no-print"><a href="{{ route('feeding.report', ['term' => $prev[0], 'year' => $prev[1]]) }}" class="sm-btn sm-btn-outline">&larr; Previous</a><a href="{{ route('feeding.report', ['term' => $next[0], 'year' => $next[1]]) }}" class="sm-btn sm-btn-outline">Next &rarr;</a><button type="button" class="sm-btn" onclick="window.print()">Print</button></div></div>
        @include('stores._nav')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Servings</p><p class="sm-stat-value">{{ number_format($r['servings']) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Cost of Meals (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($r['cost'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Cost per Serving (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ $r['per_serving'] !== null ? number_format($r['per_serving'], 2) : '-' }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Stock Value Now (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($r['stock_value'], false) }}</p></div></div>
        </div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Does the Programme Pay for Itself?</h2><p>Feeding fees billed this term against what the meals cost</p></div></div><div class="sm-panel-body">
            @if ($r['fees_billed'] !== null)
                <div class="sm-kv"><span>Fees billed ({{ $r['fee_item'] }})</span><span>{{ Money::format($r['fees_billed']) }}</span></div>
                <div class="sm-kv"><span>Cost of meals served</span><span>{{ Money::format($r['cost']) }}</span></div>
                <div class="sm-kv"><span><strong>{{ $r['fees_billed'] - $r['cost'] >= 0 ? 'Billed above cost' : 'Cost above billed fees' }}</strong></span><span><strong>{{ Money::format(abs($r['fees_billed'] - $r['cost'])) }}</strong></span></div>
                <p class="sm-hint" style="margin-top: 8px;">Billed is what was invoiced, not what was collected. Free and sponsored learners are fed but not billed, so a deficit is expected when you have them.</p>
            @else<p class="sm-meta" style="margin: 0;">No feeding fee item was found. Set <code>FEEDING_FEE_ITEM</code> in <code>.env</code> to the fee item's id to compare.</p>@endif</div></div>

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>By Month</h2></div></div><div class="sm-panel-body">@forelse ($r['by_month'] as $m)<div class="sm-kv"><span>{{ $m['label'] }}</span><span>{{ number_format($m['servings']) }} served · KES {{ number_format($m['cost'], 2) }}</span></div>@empty<p class="sm-meta" style="margin: 0;">No meals recorded.</p>@endforelse</div></div>
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>By Meal</h2></div></div><div class="sm-panel-body">@forelse ($r['by_meal'] as $m)<div class="sm-kv"><span>{{ $m['name'] }}</span><span>{{ number_format($m['servings']) }} served · KES {{ number_format($m['cost'], 2) }}</span></div>@empty<p class="sm-meta" style="margin: 0;">No meals recorded.</p>@endforelse</div></div>
        </div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>What Was Used</h2><p>Actual quantities against the recipe. A large positive difference means more went into the pot than the recipe says.</p></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 700px;">
                <thead><tr><th>Item</th><th class="sm-num">Recipe said</th><th class="sm-num">Actually used</th><th class="sm-num">Difference</th><th class="sm-num">Cost (KES)</th></tr></thead>
                <tbody>@forelse ($r['items'] as $i)@php $diff = $i->used - $i->expected; @endphp<tr><td>{{ $i->name }}</td><td class="sm-num">{{ rtrim(rtrim(number_format($i->expected, 3), '0'), '.') }} {{ $i->unit }}</td><td class="sm-num">{{ rtrim(rtrim(number_format($i->used, 3), '0'), '.') }} {{ $i->unit }}</td><td class="sm-num {{ $i->expected > 0 && $diff / $i->expected > 0.1 ? 'sm-over' : '' }}">{{ $diff > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($diff, 3), '0'), '.') }}{{ $i->expected > 0 ? ' (' . round($diff / $i->expected * 100) . '%)' : '' }}</td><td class="sm-num">{{ number_format($i->cost, 2) }}</td></tr>@empty<tr><td colspan="5"><div class="sm-empty" style="padding: 24px;"><p>No ingredients were recorded this term.</p></div></td></tr>@endforelse</tbody></table></div></div>

        @if ($r['wastage']->isNotEmpty())
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Wastage</h2><p>KES {{ number_format($r['wastage_value'], 2) }} written off this term</p></div></div><div class="sm-panel-body">@foreach ($r['wastage'] as $w)<div class="sm-kv"><span>{{ $w->name }}</span><span>{{ rtrim(rtrim(number_format($w->qty, 3), '0'), '.') }} {{ $w->unit }} · KES {{ number_format($w->value, 2) }}</span></div>@endforeach</div></div>
        @endif
    </div></div>
</x-app-layout>
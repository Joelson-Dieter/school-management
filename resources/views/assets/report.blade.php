@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Asset Report</h1><p class="sm-subtitle">Value by category and location, condition, warranties and rooms to verify. Management figures as at {{ today()->format('d M Y') }}.</p></div><div class="sm-header-actions no-print"><a href="{{ route('assets.export') }}" class="sm-btn sm-btn-outline">Export CSV</a><button type="button" class="sm-btn" onclick="window.print()">Print</button></div></div>
        @include('assets._nav')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Items</p><p class="sm-stat-value">{{ number_format($sum['count']) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Cost (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($sum['cost'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Depreciation (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($sum['accum'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Net Book Value (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($sum['nbv'], false) }}</p></div></div>
        </div>

        @foreach (['by_category' => 'By Category', 'by_location' => 'By Location'] as $key => $title)
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>{{ $title }}</h2></div></div><div class="sm-table-wrap"><table class="sm-table" style="min-width: 600px;"><thead><tr><th>{{ $title }}</th><th class="sm-num">Items</th><th class="sm-num">Cost</th><th class="sm-num">Depreciation</th><th class="sm-num">Net value</th></tr></thead>
                <tbody>@foreach ($sum[$key] as $r)<tr><td>{{ $r['name'] }}</td><td class="sm-num">{{ number_format($r['count']) }}</td><td class="sm-num">{{ Money::format($r['cost'], false) }}</td><td class="sm-num">{{ Money::format($r['accum'], false) }}</td><td class="sm-num">{{ Money::format($r['nbv'], false) }}</td></tr>@endforeach</tbody></table></div></div>
        @endforeach

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Condition</h2></div></div><div class="sm-panel-body">@foreach (config('assets.conditions') as $k => [$l])<div class="sm-kv"><span>{{ $l }}</span><span>{{ number_format($sum['by_condition'][$k] ?? 0) }}</span></div>@endforeach</div></div>
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Warranties Ending ({{ config('assets.warranty_warn_days') }} days)</h2></div></div><div class="sm-panel-body">@forelse ($warranty as $a)<div class="sm-kv"><span><a href="{{ route('assets.show', $a) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $a->tag }}</a> {{ $a->name }}</span><span>{{ $a->warranty_until->format('d M Y') }}</span></div>@empty<p class="sm-meta" style="margin: 0;">None.</p>@endforelse</div></div>
        </div>

        @if ($poor->isNotEmpty())<div class="sm-panel"><div class="sm-panel-head"><div><h2>Poor or Broken</h2></div></div><div class="sm-panel-body">@foreach ($poor as $a)<div class="sm-kv"><span><a href="{{ route('assets.show', $a) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $a->tag }}</a> {{ $a->name }}<br><small>{{ $a->location?->name }}</small></span><span>{{ $a->conditionMeta()[0] }}</span></div>@endforeach</div></div>@endif

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Rooms to Verify</h2><p>A room should be checked at least every {{ $months }} months</p></div></div><div class="sm-panel-body">
            @foreach ($rooms as $r)@php $late = $r['l']->live > 0 && (! $r['last'] || \Carbon\Carbon::parse($r['last'])->lt(now()->subMonths($months))); @endphp
                <div class="sm-kv"><span>{{ $r['l']->name }} <small>({{ $r['l']->live }} records)</small></span><span class="{{ $late ? 'sm-over' : '' }}">{{ $r['last'] ? \Carbon\Carbon::parse($r['last'])->format('d M Y') : ($r['l']->live ? 'Never' : '-') }}</span></div>@endforeach</div></div>

        @if ($disposed->isNotEmpty())<div class="sm-panel"><div class="sm-panel-head"><div><h2>Disposed This Year</h2></div></div><div class="sm-panel-body">@foreach ($disposed as $a)<div class="sm-kv"><span>{{ $a->tag }} {{ $a->name }}<br><small>{{ config('assets.disposal_reasons.' . $a->disposal_reason) }}</small></span><span>{{ $a->disposal_on?->format('d M Y') }}</span></div>@endforeach</div></div>@endif

        <p class="sm-hint">Depreciation is a management estimate, straight-line from the date acquired over each category's useful life. It is not the tax allowance a business would claim.</p>
    </div></div>
</x-app-layout>
@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Transport Report</h1><p class="sm-subtitle">Term {{ $term }}, {{ $year }} · {{ $r['from']->format('d M') }} to {{ $r['to']->format('d M Y') }}</p></div>
            <div class="sm-header-actions no-print">@foreach ([1, 2, 3] as $t)<a href="{{ route('transport.reports', ['term' => $t, 'year' => $year]) }}" class="sm-btn {{ $t === $term ? '' : 'sm-btn-outline' }}">Term {{ $t }}</a>@endforeach<button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print</button></div></div>
        @include('transport._nav')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Fees Billed (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($r['billed'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Fuel and Repairs (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($r['cost'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">{{ $r['margin'] >= 0 ? 'Left Over' : 'Shortfall' }} (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format(abs($r['margin']), false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Trips · Late</p><p class="sm-stat-value" style="font-size: 22px;">{{ $r['trips'] }} · {{ $r['late'] }}</p></div></div>
        </div>
        <div class="sm-note" style="margin: 0 0 22px;">This compares what was billed with fuel and repair costs only. Drivers' pay, insurance and licences are not included here, so the true surplus is smaller.</div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>By Route</h2></div></div><div class="sm-table-wrap"><table class="sm-table" style="min-width: 700px;"><thead><tr><th>Route</th><th>Bus</th><th class="sm-num">Learners</th><th class="sm-num">Seats used</th><th class="sm-num">Billed (KES)</th><th class="sm-num">Trips</th><th class="sm-num">Late</th></tr></thead>
            <tbody>@foreach ($r['routes'] as $x)<tr><td><a href="{{ route('transport.routes.show', $x['route']) }}" class="sm-name" style="text-decoration: none;">{{ $x['route']->name }}</a></td><td>{{ $x['route']->vehicle?->name ?? '-' }}</td><td class="sm-num">{{ $x['learners'] }}</td><td class="sm-num {{ $x['use'] !== null && $x['use'] > 100 ? 'sm-over' : '' }}">{{ $x['use'] !== null ? $x['use'] . '%' : '-' }}</td><td class="sm-num">{{ Money::format($x['billed'], false) }}</td><td class="sm-num">{{ $x['trips'] }}</td><td class="sm-num">{{ $x['late'] }}</td></tr>@endforeach</tbody></table></div></div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>By Vehicle</h2></div></div><div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;"><thead><tr><th>Vehicle</th><th class="sm-num">Km driven</th><th class="sm-num">Litres</th><th class="sm-num">Litres per 100 km</th><th class="sm-num">Fuel (KES)</th><th class="sm-num">Repairs (KES)</th><th class="sm-num">Cost per km</th></tr></thead>
            <tbody>@foreach ($r['vehicles'] as $x)<tr><td><a href="{{ route('transport.vehicles.show', $x['v']) }}" class="sm-name" style="text-decoration: none;">{{ $x['v']->name }}</a></td><td class="sm-num">{{ number_format($x['km']) }}</td><td class="sm-num">{{ number_format($x['litres'], 1) }}</td><td class="sm-num">{{ $x['per100'] ?? '-' }}</td><td class="sm-num">{{ Money::format($x['fuel'], false) }}</td><td class="sm-num">{{ Money::format($x['repairs'], false) }}</td><td class="sm-num">{{ $x['per_km'] !== null ? number_format($x['per_km'], 2) : '-' }}</td></tr>@endforeach</tbody></table></div></div>

        @if ($r['incidents']->isNotEmpty())<div class="sm-panel"><div class="sm-panel-head"><div><h2>Incidents This Term</h2></div></div><div class="sm-panel-body">@foreach ($r['incidents'] as $type => $n)<div class="sm-kv"><span>{{ config('transport.incident_types.' . $type, ucfirst($type)) }}</span><span>{{ $n }}</span></div>@endforeach</div></div>@endif
    </div></div>
</x-app-layout>
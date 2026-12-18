@php $c = $brand['colour']; @endphp
<!DOCTYPE html><html><head><meta charset="utf-8"><title>{{ $d['title'] }}</title>
<style>
    @page { margin: 78px 40px 60px 40px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.6pt; color: #1b2733; line-height: 1.4; }
    #hdr { position: fixed; top: -60px; left: 0; right: 0; } #ftr { position: fixed; bottom: -42px; left: 0; right: 0; font-size: 7pt; color: #5b6b7b; }
    .rule { border-top: 1.2pt solid {{ $c }}; margin-top: 3px; } .conf { color: #b3261e; font-weight: bold; letter-spacing: 1px; font-size: 7.6pt; }
    h1 { font-size: 20pt; color: {{ $c }}; margin: 14px 0 0; } h2 { font-size: 11pt; color: {{ $c }}; margin: 18px 0 4px; border-bottom: 1.2pt solid {{ $c }}; padding-bottom: 3px; page-break-after: avoid; }
    table { border-collapse: collapse; } table.t { width: 100%; } table.t th { background: {{ $c }}; color: #fff; font-size: 7.6pt; padding: 4px 6px; text-align: left; } table.t th.n { text-align: right; }
    table.t td { padding: 3.5px 6px; border-bottom: 0.5pt solid #d5dfe9; } table.t tr { page-break-inside: avoid; } table.t thead { display: table-header-group; } td.n { text-align: right; white-space: nowrap; }
    tr.alt td { background: #f4f7fb; } tr.tot td { border-top: 1.5pt solid {{ $c }}; font-weight: bold; background: #e8f0f8; }
    .kpis { width: 100%; table-layout: fixed; margin-top: 8px; } .kpi { background: #f4f7fb; border-left: 3pt solid {{ $c }}; padding: 7px 9px; } .gap { width: 8px; }
    .kl { font-size: 7pt; color: #5b6b7b; text-transform: uppercase; letter-spacing: .4px; } .kv { font-size: 12pt; font-weight: bold; color: {{ $c }}; margin-top: 2px; } .ks { font-size: 7pt; color: #5b6b7b; margin-top: 2px; }
    .note { font-size: 7.8pt; color: #4a5866; } .muted { color: #5b6b7b; }
</style></head><body>
<div id="hdr"><table width="100%"><tr><td>@if ($brand['logo'])<img src="{{ $brand['logo'] }}" style="height: 24px; vertical-align: middle;">@endif <strong style="color: {{ $c }}; font-size: 9pt;">{{ $brand['name'] }}</strong></td><td style="text-align: right;" class="conf">CONFIDENTIAL: FOR BOARD MEMBERS</td></tr></table><div class="rule"></div></div>
<div id="ftr"><div class="rule"></div>Prepared {{ $prepared->format('j F Y') }} from the school management system. Totals only. No learner is named. Please do not share or forward.</div>

<h1>{{ $d['title'] }}</h1>
<div style="font-size: 11pt; margin-top: 2px;">{{ $d['subtitle'] }} · {{ $brand['name'] }}</div>

@foreach (array_chunk($d['kpis'], 4) as $row)
    <table class="kpis"><tr>@foreach ($row as $i => $k)<td class="kpi"><div class="kl">{{ $k['label'] }}</div><div class="kv">{{ $k['value'] }}</div>@if ($k['sub'])<div class="ks">{{ $k['sub'] }}</div>@endif</td>@if ($i < count($row) - 1)<td class="gap"></td>@endif @endforeach</tr></table>
@endforeach

@foreach ($d['sections'] as $s)
    <h2>{{ $s['heading'] }}</h2>
    @if ($s['note'])<p class="note" style="margin: 0 0 4px;">{{ $s['note'] }}</p>@endif
    <table class="t"><thead><tr>@foreach ($s['columns'] as [$label, $align])<th class="{{ $align === 'n' ? 'n' : '' }}">{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($s['rows'] as $row)<tr class="{{ $loop->even ? 'alt' : '' }}">@foreach ($row as $i => $cell)<td class="{{ ($s['columns'][$i][1] ?? 'l') === 'n' ? 'n' : '' }}">{{ $cell }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($s['columns']) }}" class="muted">Nothing to show.</td></tr>@endforelse
            @if ($s['total'])<tr class="tot">@foreach ($s['total'] as $i => $cell)<td class="{{ ($s['columns'][$i][1] ?? 'l') === 'n' ? 'n' : '' }}">{{ $cell }}</td>@endforeach</tr>@endif
        </tbody></table>
@endforeach

@if (count($d['notes']))<h2>Notes</h2>@foreach ($d['notes'] as $n)<p class="note" style="margin: 0 0 4px;">{{ $loop->iteration }}. {{ $n }}</p>@endforeach @endif
</body></html>
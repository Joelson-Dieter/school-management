@php $c = $brand['colour']; $m = fn ($v) => number_format((float) $v, 2); @endphp
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Sponsor report</title>
<style>
    @page { margin: 70px 40px 56px 40px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.8pt; color: #1b2733; line-height: 1.4; }
    #ftr { position: fixed; bottom: -38px; left: 0; right: 0; font-size: 7pt; color: #5b6b7b; } .rule { border-top: 1.2pt solid {{ $c }}; margin-bottom: 3px; }
    h1 { font-size: 17pt; color: {{ $c }}; margin: 14px 0 2px; } table { border-collapse: collapse; width: 100%; } td, th { padding: 4px 6px; border-bottom: 0.5pt solid #d5dfe9; text-align: left; vertical-align: top; }
    th { background: {{ $c }}; color: #fff; font-size: 7.6pt; } tr { page-break-inside: avoid; } .n { text-align: right; white-space: nowrap; } .tot td { border-top: 1.5pt solid {{ $c }}; font-weight: bold; background: #e8f0f8; } .muted { color: #5b6b7b; }
</style></head><body>
<div id="ftr"><div class="rule"></div>Learners are shown by the name or code their families agreed to. Progress appears only where the family agreed to share it. Please keep this report confidential.</div>

<table><tr>@if ($brand['logo'])<td style="width: 78px; border: none;"><img src="{{ $brand['logo'] }}" style="height: 64px;"></td>@endif
    <td style="border: none;"><div style="font-size: 16pt; font-weight: bold; color: {{ $c }};">{{ $brand['name'] }}</div>@if ($brand['contacts'])<div class="muted">{{ $brand['contacts'] }}</div>@endif</td></tr></table>

<h1>Sponsorship report</h1>
<div><strong>{{ $programme->name }}</strong> · prepared for {{ $programme->sponsor->name }} · Term {{ $term }}, {{ $year }}</div>
<p class="muted" style="margin: 4px 0 12px;">{{ $programme->description }}</p>

<table>
    <tr><th>Learner</th><th>Class</th><th class="n">Due (KES)</th><th class="n">Paid (KES)</th><th>Attendance</th><th>Performance</th><th>Note from the school</th></tr>
    @forelse ($rows as $r)@php $p = $r['progress']; @endphp
        <tr><td><strong>{{ $r['alias'] }}</strong></td><td>{{ $r['class'] ?: '-' }}</td><td class="n">{{ $m($r['due']) }}</td><td class="n">{{ $m($r['paid']) }}</td>
            <td>@if ($r['shared'] && $p && $p['days'] > 0){{ round($p['present'] / $p['days'] * 100) }}% ({{ $p['present'] }} of {{ $p['days'] }} days)@elseif ($r['shared'])Not recorded @else <span class="muted">Not shared</span> @endif</td>
            <td>@if ($r['shared']){{ is_string($p['level'] ?? null) ? $p['level'] : '-' }}@else <span class="muted">Not shared</span> @endif</td>
            <td>{{ $r['note'] ?: '-' }}</td></tr>
    @empty<tr><td colspan="7" class="muted">No sponsored learners had dues this term.</td></tr>@endforelse
    <tr class="tot"><td colspan="2">Total</td><td class="n">{{ $m($totals['due']) }}</td><td class="n">{{ $m($totals['paid']) }}</td><td colspan="3"></td></tr>
</table>
<p style="margin-top: 20px;">Thank you for helping these learners stay in school.</p>
<p style="margin-top: 30px;"><strong>{{ $brand['signatories'][1] ?? 'Headteacher' }}</strong><br>{{ $brand['name'] }}</p>
</body></html>
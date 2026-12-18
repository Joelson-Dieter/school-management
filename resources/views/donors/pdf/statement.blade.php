@php $c = $brand['colour']; $m = fn ($v) => number_format((float) $v, 2); @endphp
<!DOCTYPE html><html><head><meta charset="utf-8"><title>{{ $single ? 'Thank you' : 'Giving statement ' . $year }}</title>
<style>
    @page { margin: 70px 44px 56px 44px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1b2733; line-height: 1.45; }
    #ftr { position: fixed; bottom: -38px; left: 0; right: 0; font-size: 7pt; color: #5b6b7b; } .rule { border-top: 1.2pt solid {{ $c }}; margin-bottom: 3px; }
    h1 { font-size: 18pt; color: {{ $c }}; margin: 16px 0 2px; } h2 { font-size: 11pt; color: {{ $c }}; margin: 18px 0 4px; border-bottom: 1pt solid {{ $c }}; padding-bottom: 2px; }
    table { border-collapse: collapse; width: 100%; } td, th { padding: 4px 6px; border-bottom: 0.5pt solid #d5dfe9; text-align: left; vertical-align: top; } th { background: {{ $c }}; color: #fff; font-size: 7.6pt; } tr { page-break-inside: avoid; }
    .n { text-align: right; white-space: nowrap; } .tot td { border-top: 1.5pt solid {{ $c }}; font-weight: bold; background: #e8f0f8; } .pre { white-space: pre-line; } .muted { color: #5b6b7b; }
</style></head><body>
<div id="ftr"><div class="rule"></div>{{ $brand['footer'] }} This is a record of gifts received. It is not a tax certificate.</div>

<table style="width: 100%;"><tr>
    @if ($brand['logo'])<td style="width: 78px; border: none;"><img src="{{ $brand['logo'] }}" style="height: 64px;"></td>@endif
    <td style="border: none;"><div style="font-size: 16pt; font-weight: bold; color: {{ $c }};">{{ $brand['name'] }}</div>@if ($brand['address'])<div class="muted">{{ $brand['address'] }}</div>@endif @if ($brand['contacts'])<div class="muted">{{ $brand['contacts'] }}</div>@endif</td>
    <td style="border: none; text-align: right;" class="muted">{{ now()->format('j F Y') }}</td></tr></table>

<div style="margin-top: 16px;"><strong>{{ $donor->name }}</strong>@if ($donor->address)<br>{{ $donor->address }}@endif @if ($donor->town)<br>{{ $donor->town }}@endif</div>

@if ($single)
    <p style="margin-top: 18px;">Dear {{ $donor->contact_person ?: $donor->name }},</p>
    <p class="pre">{{ $letter }}</p>
    <table style="margin-top: 10px;"><tr><th>Receipt</th><th>Date</th><th>For</th><th class="n">Amount (KES)</th></tr>@foreach ($gifts as $g)<tr><td>{{ $g['number'] }}</td><td>{{ \Carbon\Carbon::parse($g['received_on'])->format('j M Y') }}</td><td>{{ $g['title'] }}</td><td class="n">{{ $m($g['amount']) }}</td></tr>@endforeach</table>
    <p style="margin-top: 22px;">With sincere thanks,</p><p style="margin-top: 36px;"><strong>{{ $brand['signatories'][1] ?? 'Headteacher' }}</strong><br>{{ $brand['name'] }}</p>
@else
    <h1>Giving statement {{ $year }}</h1>
    <p class="muted" style="margin: 0;">Thank you for supporting {{ $brand['name'] }}. This lists the gifts we received from you in {{ $year }}.</p>

    <h2>Gifts received</h2>
    <table><tr><th>Date</th><th>Receipt</th><th>For</th><th>Paid by</th><th class="n">Amount (KES)</th></tr>
        @forelse ($gifts as $g)<tr><td>{{ \Carbon\Carbon::parse($g['received_on'])->format('j M Y') }}</td><td>{{ $g['number'] }}</td><td>{{ $g['title'] }}{{ $g['restricted'] ? ' (for: ' . $g['purpose'] . ')' : '' }}</td><td>{{ ucfirst($g['method']) }}</td><td class="n">{{ $m($g['amount']) }}</td></tr>@empty<tr><td colspan="5" class="muted">No gifts were received in {{ $year }}.</td></tr>@endforelse
        <tr class="tot"><td colspan="4">Total</td><td class="n">{{ $m($total) }}</td></tr></table>

    @if (count($funds))
        <h2>How restricted gifts have been used</h2>
        @foreach ($funds as $f)
            <table style="margin-bottom: 8px;"><tr><th colspan="2">{{ $f['title'] }}: {{ $f['purpose'] }}</th></tr>
                <tr><td>Received</td><td class="n">KES {{ $m($f['received']) }}</td></tr><tr><td>Spent so far</td><td class="n">KES {{ $m($f['spent']) }}</td></tr><tr><td><strong>Still available</strong></td><td class="n"><strong>KES {{ $m($f['left']) }}</strong></td></tr>
                @foreach ($f['uses'] as $u)<tr><td class="muted">{{ $u['date'] }}: {{ $u['text'] }}</td><td class="n muted">{{ $m($u['amount']) }}</td></tr>@endforeach</table>
        @endforeach
    @endif

    @if ($sponsored['learners'] > 0)
        <h2>Learners you supported</h2><p>In {{ $year }} you supported {{ $sponsored['learners'] }} {{ $sponsored['learners'] === 1 ? 'learner' : 'learners' }}, and KES {{ $m($sponsored['paid']) }} was applied to their school fees. (This is shown separately from the gifts above.)</p>
    @endif
@endif
</body></html>
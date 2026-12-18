@php
    $m   = fn ($v) => $v < 0 ? '(' . number_format(abs((float) $v), 2) . ')' : number_format((float) $v, 2);
    $pct = fn ($v) => $v === null ? '-' : rtrim(rtrim(number_format((float) $v, 1), '0'), '.') . '%';
    $c   = $brand['colour'];
    $meta = $d['meta']; $s = $d['summary']; $ra = $d['ratios'];
    $from = \Carbon\Carbon::parse($meta['from']); $to = \Carbon\Carbon::parse($meta['to']); $asAt = \Carbon\Carbon::parse($meta['as_at']);
    $bar = fn ($p, $over = false) => '<div style="background:#e3ebf3; height:6px; width:100%;"><div style="background:' . ($over ? '#b3261e' : $c) . '; height:6px; width:' . max(0, min(100, (float) $p)) . '%;"></div></div>';
    $term = 'Term ' . $meta['term'] . ', ' . $meta['year'];
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Financial Statement, {{ $term }}</title>
<style>
    @page { margin: 78px 40px 64px 40px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.4pt; color: #1b2733; line-height: 1.38; }
    #hdr { position: fixed; top: -60px; left: 0; right: 0; height: 36px; }
    #ftr { position: fixed; bottom: -44px; left: 0; right: 0; height: 28px; }
    .rule { border-top: 1.2pt solid {{ $c }}; margin-top: 3px; }
    .muted { color: #5b6b7b; }
    .red { color: #b3261e; font-weight: bold; }
    .hname { font-weight: bold; color: {{ $c }}; font-size: 9pt; }
    .school { font-size: 17pt; font-weight: bold; color: {{ $c }}; }
    .title { font-size: 22pt; font-weight: bold; color: {{ $c }}; margin-top: 16px; letter-spacing: .5px; }
    .subtitle { font-size: 11pt; margin-top: 3px; }
    .draftbar { background: #fdecea; border: 1px solid #b3261e; color: #b3261e; font-weight: bold; padding: 5px 9px; margin: 12px 0 0; }
    .interim { background: #fff6e0; border: 1px solid #c58a00; color: #7a5200; padding: 5px 9px; margin: 8px 0 0; }
    h2.sec { font-size: 11.5pt; color: {{ $c }}; margin: 20px 0 5px; padding-bottom: 3px; border-bottom: 1.2pt solid {{ $c }}; page-break-after: avoid; }
    h3.sub { font-size: 9pt; color: {{ $c }}; margin: 12px 0 4px; page-break-after: avoid; }
    table { border-collapse: collapse; }
    table.t { width: 100%; }
    table.t th { background: {{ $c }}; color: #ffffff; font-size: 7.6pt; text-align: left; padding: 4px 6px; }
    table.t th.n { text-align: right; }
    table.t td { padding: 3.5px 6px; border-bottom: 0.5pt solid #d5dfe9; vertical-align: middle; }
    table.t tr { page-break-inside: avoid; }
    table.t thead { display: table-header-group; }
    td.n { text-align: right; white-space: nowrap; }
    tr.alt td { background: #f4f7fb; }
    tr.grp td { background: #e8f0f8; font-weight: bold; color: {{ $c }}; }
    tr.total td { border-top: 1.5pt solid {{ $c }}; border-bottom: none; font-weight: bold; background: #e8f0f8; }
    tr.sub td { font-weight: bold; }
    td.ind { padding-left: 16px; }
    .kpis { width: 100%; table-layout: fixed; }
    .kpi { background: #f4f7fb; border-left: 3pt solid {{ $c }}; padding: 7px 9px; }
    .kl { font-size: 7pt; color: #5b6b7b; text-transform: uppercase; letter-spacing: .5px; }
    .kv { font-size: 12.5pt; font-weight: bold; color: {{ $c }}; margin-top: 2px; }
    .ks { font-size: 7pt; color: #5b6b7b; margin-top: 2px; }
    .gap { width: 8px; }
    .msg { background: #f4f7fb; border-left: 3pt solid {{ $c }}; padding: 8px 11px; font-size: 9pt; white-space: pre-line; }
    .note { font-size: 7.6pt; color: #4a5866; }
    .sig td { width: 33%; padding-top: 34px; text-align: center; font-size: 7.6pt; }
    .sigline { border-top: 0.8pt solid #1b2733; margin: 0 14px; padding-top: 3px; }
</style>
</head>
<body>

<div id="hdr">
    <table width="100%"><tr>
        <td style="width: 58%;">@if ($brand['logo'])<img src="{{ $brand['logo'] }}" style="height: 24px; vertical-align: middle;">@endif <span class="hname">{{ $brand['name'] }}</span></td>
        <td style="text-align: right;" class="muted">Financial statement · {{ $term }}@if ($draft) · <span class="red">DRAFT</span>@endif</td>
    </tr></table>
    <div class="rule"></div>
</div>
<div id="ftr">
    <div class="rule"></div>
    <table width="100%"><tr><td class="muted" style="font-size: 7pt;">{{ $brand['footer'] }}@if (! $draft && $st->version) · Version {{ $st->version }}@endif</td></tr></table>
</div>

{{-- ============ Cover ============ --}}
<table width="100%"><tr>
    @if ($brand['logo'])<td style="width: 78px; vertical-align: top;"><img src="{{ $brand['logo'] }}" style="height: 66px;"></td>@endif
    <td style="vertical-align: top;">
        <div class="school">{{ $brand['name'] }}</div>
        @if ($brand['tagline'])<div style="font-style: italic;" class="muted">{{ $brand['tagline'] }}</div>@endif
        @if ($brand['address'])<div class="muted">{{ $brand['address'] }}</div>@endif
        @if ($brand['contacts'])<div class="muted">{{ $brand['contacts'] }}</div>@endif
    </td>
</tr></table>

<div class="title">FINANCIAL STATEMENT</div>
<div class="subtitle"><strong>{{ $term }}</strong> · {{ $from->format('j F') }} to {{ $to->format('j F Y') }}</div>
<div class="muted">Prepared for {{ $brand['audience'] }}</div>

@if ($draft)<div class="draftbar">DRAFT: this statement has not been approved. The figures may still change.</div>
@else<div class="muted" style="margin-top: 8px;">Approved version {{ $st->version }}{{ $approvedBy ? ' by ' . $approvedBy->name : '' }}{{ $approvedAt ? ', ' . $approvedAt->format('j F Y') : '' }}. Figures as at {{ $asAt->format('j F Y') }}.</div>@endif
@if ($meta['interim'])<div class="interim">Interim statement: the term is still in progress. Figures are to {{ $asAt->format('j F Y') }}.</div>@endif

{{-- ============ At a glance ============ --}}
<h2 class="sec">At a glance</h2>
<table class="kpis"><tr>
    <td class="kpi"><div class="kl">Total income</div><div class="kv">KES {{ $m($s['income_total']) }}</div><div class="ks">Fees {{ $m($s['fees']) }} · other {{ $m($s['other']) }}</div></td><td class="gap"></td>
    <td class="kpi"><div class="kl">Paid out</div><div class="kv">KES {{ $m($s['paid_out']) }}</div><div class="ks">Cash paid in the term</div></td><td class="gap"></td>
    <td class="kpi"><div class="kl">{{ $s['net'] >= 0 ? 'Surplus' : 'Deficit' }}</div><div class="kv" style="{{ $s['net'] < 0 ? 'color:#b3261e;' : '' }}">KES {{ $m(abs($s['net'])) }}</div><div class="ks">Income less payments</div></td><td class="gap"></td>
    <td class="kpi"><div class="kl">Cash at end</div><div class="kv">KES {{ $m($s['closing']) }}</div><div class="ks">Opening KES {{ $m($s['opening']) }}</div></td>
</tr></table>

<table class="kpis" style="margin-top: 8px;"><tr>
    <td class="kpi"><div class="kl">Fee collection</div><div class="kv" style="font-size: 11pt;">{{ $pct($ra['fee_rate']) }}</div><div class="ks">of fees billed this term</div></td><td class="gap"></td>
    <td class="kpi"><div class="kl">Budget used</div><div class="kv" style="font-size: 11pt;">{{ $pct($ra['budget_used']) }}</div><div class="ks">paid plus approved</div></td><td class="gap"></td>
    <td class="kpi"><div class="kl">Staff costs</div><div class="kv" style="font-size: 11pt;">{{ $pct($ra['staff_share']) }}</div><div class="ks">of income (payroll)</div></td><td class="gap"></td>
    <td class="kpi"><div class="kl">Per learner</div><div class="kv" style="font-size: 11pt;">{{ $ra['per_learner'] !== null ? 'KES ' . number_format($ra['per_learner']) : '-' }}</div><div class="ks">spending, {{ number_format($ra['learners']) }} learners</div></td>
</tr></table>
@isset($d['stores'])
<table class="kpis" style="margin-top: 8px;"><tr>
    <td class="kpi"><div class="kl">Stock on hand</div><div class="kv" style="font-size: 11pt;">KES {{ $m($d['stores']['closing']) }}</div><div class="ks">{{ $d['stores']['items'] }} items in stores</div></td><td class="gap"></td>
    <td class="kpi"><div class="kl">Assets (net value)</div><div class="kv" style="font-size: 11pt;">KES {{ $m($d['assets']['closing']['nbv']) }}</div><div class="ks">{{ number_format($d['assets']['count']) }} items, cost {{ $m($d['assets']['closing']['cost']) }}</div></td><td class="gap"></td>
    <td class="kpi"><div class="kl">Repairs spent</div><div class="kv" style="font-size: 11pt;">KES {{ $m($d['maintenance']['total']) }}</div><div class="ks">{{ $d['maintenance']['completed'] }} jobs completed</div></td><td class="gap"></td>
    <td class="kpi"><div class="kl">Meal cost</div><div class="kv" style="font-size: 11pt;">{{ $d['stores']['feeding']['per_serving'] !== null ? 'KES ' . number_format($d['stores']['feeding']['per_serving'], 2) : '-' }}</div><div class="ks">per serving, {{ number_format($d['stores']['feeding']['servings']) }} served</div></td>
</tr></table>
@endisset
@if ($st->commentary)
    <h2 class="sec">Message</h2>
    <div class="msg">{{ $st->commentary }}</div>
@endif

{{-- ============ Receipts and payments ============ --}}
<h2 class="sec">Receipts and payments</h2>
<p class="note" style="margin: 0 0 5px;">Cash received and paid in the term, by the date the money moved.</p>
<table class="t">
    <thead><tr><th>Description</th><th class="n" style="width: 110px;">KES</th></tr></thead>
    <tbody>
        <tr class="grp"><td colspan="2">Receipts</td></tr>
        <tr><td class="ind">School fees collected</td><td class="n">{{ $m($d['receipts']['fees']) }}</td></tr>
        @foreach ($d['receipts']['sources'] as $src)<tr><td class="ind">{{ $src['name'] }}</td><td class="n">{{ $m($src['total']) }}</td></tr>@endforeach
        <tr class="sub"><td>Total receipts</td><td class="n">{{ $m($d['receipts']['total']) }}</td></tr>
        <tr class="grp"><td colspan="2">Payments</td></tr>
        @foreach ($d['payments']['groups'] as $g)
            <tr class="sub"><td class="ind">{{ $g['group'] }}</td><td class="n">{{ $m($g['total']) }}</td></tr>
            @foreach ($g['items'] as $it)<tr><td class="ind" style="padding-left: 30px; color: #4a5866;">{{ $it['name'] }}</td><td class="n" style="color: #4a5866;">{{ $m($it['total']) }}</td></tr>@endforeach
        @endforeach
        <tr class="sub"><td>Total payments</td><td class="n">{{ $m($d['payments']['total']) }}</td></tr>
        <tr class="total"><td>{{ $s['net'] >= 0 ? 'Surplus' : 'Deficit' }} for the period</td><td class="n">{{ $m($s['net']) }}</td></tr>
    </tbody>
</table>

{{-- ============ Income ============ --}}
<h2 class="sec">Income</h2>
<h3 class="sub">School fees</h3>
<table class="t" style="width: 62%;">
    <tbody>
        <tr><td>Fees billed for the term</td><td class="n">{{ $m($d['fees']['billed']) }}</td></tr>
        <tr class="alt"><td>Collected against those invoices</td><td class="n">{{ $m($d['fees']['collected']) }}</td></tr>
        <tr><td>Still outstanding on this term's invoices</td><td class="n">{{ $m($d['fees']['outstanding']) }}</td></tr>
        <tr class="alt"><td>Collection rate</td><td class="n">{{ $pct($d['fees']['rate']) }}</td></tr>
        <tr class="sub"><td>Total fee arrears, all terms</td><td class="n">{{ $m($d['fees']['owed_all']) }}</td></tr>
        <tr><td class="ind">of which from earlier terms</td><td class="n">{{ $m($d['fees']['owed_earlier']) }}</td></tr>
    </tbody>
</table>
<p class="note" style="margin: 3px 0 0;">Balances are as at the date this statement was prepared.</p>

@if (count($d['fees']['by_item']))
    <h3 class="sub">Fees billed by item</h3>
    <table class="t" style="width: 62%;"><tbody>
        @foreach ($d['fees']['by_item'] as $row)<tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $row['name'] }}</td><td class="n">{{ $m($row['total']) }}</td></tr>@endforeach
    </tbody></table>
@endif

@if (count($d['fees']['by_class']))
    <h3 class="sub">Fee collection by grade</h3>
    <table class="t">
        <thead><tr><th>Grade</th><th class="n">Learners</th><th class="n">Billed</th><th class="n">Collected</th><th class="n">Outstanding</th><th style="width: 90px;">Collected</th></tr></thead>
        <tbody>@foreach ($d['fees']['by_class'] as $row)
            <tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $row['name'] }}</td><td class="n">{{ $row['learners'] }}</td><td class="n">{{ $m($row['billed']) }}</td><td class="n">{{ $m($row['collected']) }}</td><td class="n">{{ $m($row['outstanding']) }}</td><td>{!! $bar($row['rate'] ?? 0) !!}<span class="note">{{ $pct($row['rate']) }}</span></td></tr>
        @endforeach</tbody>
    </table>
@endif

@php $o = $d['income_other']; @endphp
@if ($o['capitation'] || $o['in_kind']['count'] > 0 || $o['expected']['outstanding'] > 0)
    <h3 class="sub">Other income</h3>
    <table class="t" style="width: 78%;"><tbody>
        @if ($o['capitation'])<tr><td>Capitation: expected {{ $m($o['capitation']['expected']) }} for {{ number_format($o['capitation']['learners']) }} learners; recorded {{ $m($o['capitation']['booked']) }}</td><td class="n">Received {{ $m($o['capitation']['received']) }}</td></tr>@endif
        @if ($o['in_kind']['count'] > 0)<tr class="alt"><td>Gifts in kind received ({{ $o['in_kind']['count'] }}). Not cash, so not in the income above.</td><td class="n">{{ $m($o['in_kind']['amount']) }}</td></tr>@endif
        @if ($o['expected']['outstanding'] > 0)<tr><td>Other income still expected{{ $o['expected']['count'] > 0 ? ', of which ' . $o['expected']['count'] . ' past its date (' . $m($o['expected']['amount']) . ')' : '' }}</td><td class="n">{{ $m($o['expected']['outstanding']) }}</td></tr>@endif
    </tbody></table>
@endif

{{-- ============ Expenditure against budget ============ --}}
<h2 class="sec">Expenditure against budget</h2>
<p class="note" style="margin: 0 0 5px;">By the date of the expense. "Approved" is committed but not yet paid. Variance is budget less paid and approved.</p>
@if (count($d['spending']['categories']))
    <table class="t">
        <thead><tr><th>Category</th><th class="n">Budget</th><th class="n">Paid</th><th class="n">Approved</th><th class="n">Variance</th><th style="width: 80px;">Used</th></tr></thead>
        <tbody>
            @foreach (collect($d['spending']['categories'])->groupBy('group') as $group => $cats)
                <tr class="grp"><td colspan="6">{{ $group }}</td></tr>
                @foreach ($cats as $cat)
                    @php $var = $cat['budget'] > 0 ? $cat['budget'] - $cat['used'] : null; @endphp
                    <tr class="{{ $loop->even ? 'alt' : '' }}">
                        <td class="ind">{{ $cat['name'] }}{{ $cat['kind'] === 'capital' ? ' (capital)' : '' }}</td>
                        <td class="n">{{ $cat['budget'] > 0 ? $m($cat['budget']) : '-' }}</td><td class="n">{{ $cat['paid'] > 0 ? $m($cat['paid']) : '-' }}</td><td class="n">{{ $cat['committed'] > 0 ? $m($cat['committed']) : '-' }}</td>
                        <td class="n" style="{{ $var !== null && $var < 0 ? 'color:#b3261e;' : '' }}">{{ $var !== null ? $m($var) : '-' }}</td>
                        <td>@if ($cat['percent'] !== null){!! $bar($cat['percent'], $cat['percent'] > 100) !!}<span class="note">{{ $cat['percent'] }}%</span>@else<span class="note">No budget</span>@endif</td>
                    </tr>
                @endforeach
            @endforeach
            <tr class="total"><td>Total</td><td class="n">{{ $m($d['spending']['total_budget']) }}</td><td class="n">{{ $m($d['spending']['total_paid']) }}</td><td class="n">{{ $m($d['spending']['total_committed']) }}</td>
                <td class="n">{{ $d['spending']['total_budget'] > 0 ? $m($d['spending']['total_budget'] - $d['spending']['total_used']) : '-' }}</td><td class="n">{{ $pct($ra['budget_used']) }}</td></tr>
        </tbody>
    </table>
@else
    <p class="muted">No spending or budget is recorded for this term.</p>
@endif

{{-- ============ Fund balances ============ --}}
<h2 class="sec">Fund balances</h2>
@if (count($d['funds']))
    <p class="note" style="margin: 0 0 5px;">Grants and donations given for a stated purpose. Spending from them is tracked separately and cannot exceed what was received.</p>
    <table class="t">
        <thead><tr><th>Fund</th><th>Restricted for</th><th class="n">Opening</th><th class="n">Received</th><th class="n">Spent</th><th class="n">Closing</th></tr></thead>
        <tbody>
            @foreach ($d['funds'] as $fund)
                <tr class="{{ $loop->even ? 'alt' : '' }}"><td><strong>{{ $fund['title'] }}</strong><br><span class="note">{{ $fund['from'] }}</span></td><td>{{ $fund['purpose'] }}</td><td class="n">{{ $m($fund['opening']) }}</td><td class="n">{{ $m($fund['received']) }}</td><td class="n">{{ $m($fund['spent']) }}</td><td class="n"><strong>{{ $m($fund['closing']) }}</strong></td></tr>
            @endforeach
            <tr class="total"><td colspan="2">Total restricted funds</td><td class="n">{{ $m(collect($d['funds'])->sum('opening')) }}</td><td class="n">{{ $m(collect($d['funds'])->sum('received')) }}</td><td class="n">{{ $m(collect($d['funds'])->sum('spent')) }}</td><td class="n">{{ $m(collect($d['funds'])->sum('closing')) }}</td></tr>
        </tbody>
    </table>
@else
    <p class="muted">There are no restricted funds with a balance or activity this term.</p>
@endif

{{-- ============ Cash and bank ============ --}}
<h2 class="sec">Cash and bank</h2>
<table class="t">
    <thead><tr><th>Account</th><th class="n">Opening</th><th class="n">Receipts</th><th class="n">Payments</th><th class="n">Transfers</th><th class="n">Closing</th></tr></thead>
    <tbody>
        @forelse ($d['cash']['accounts'] as $acc)
            <tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $acc['name'] }}</td><td class="n">{{ $m($acc['opening']) }}</td><td class="n">{{ $m($acc['receipts']) }}</td><td class="n">{{ $m($acc['payments']) }}</td><td class="n">{{ $m($acc['transfers']) }}</td><td class="n"><strong>{{ $m($acc['closing']) }}</strong></td></tr>
        @empty
            <tr><td colspan="6" class="muted">No cash movements are recorded.</td></tr>
        @endforelse
        @php $ct = $d['cash']['totals']; @endphp
        <tr class="total"><td>Total</td><td class="n">{{ $m($ct['opening']) }}</td><td class="n">{{ $m($ct['receipts']) }}</td><td class="n">{{ $m($ct['payments']) }}</td><td class="n">{{ $m($ct['transfers']) }}</td><td class="n">{{ $m($ct['closing']) }}</td></tr>
    </tbody>
</table>
@if (abs($s['reconcile']) > 1)<p class="note" style="margin: 3px 0 0; color: #b3261e;">Difference of KES {{ $m(abs($s['reconcile'])) }} between the cash book and the receipts and payments, usually from an opening balance set part-way through the term.</p>@endif

{{-- ============ Owed and expected ============ --}}
<h2 class="sec">Bills still to pay and money expected</h2>
<table class="t" style="width: 70%;"><tbody>
    <tr><td>Approved bills not yet paid</td><td class="n">{{ $m($d['owed']['unpaid_total']) }}</td></tr>
    <tr class="alt"><td class="ind">of which payroll deductions and levies (PAYE, NSSF, SHIF, Housing Levy)</td><td class="n">{{ $m($d['owed']['statutory']) }}</td></tr>
    <tr><td>Expenses awaiting approval ({{ $d['owed']['pending_count'] }})</td><td class="n">{{ $m($d['owed']['pending_amount']) }}</td></tr>
    <tr class="alt"><td>Other income still expected</td><td class="n">{{ $m($d['income_other']['expected']['outstanding']) }}</td></tr>
</tbody></table>
@if (count($d['owed']['items']))
    <h3 class="sub">Largest unpaid bills</h3>
    <table class="t"><thead><tr><th>Number</th><th>Payee</th><th>Description</th><th class="n">KES</th></tr></thead>
        <tbody>@foreach ($d['owed']['items'] as $it)<tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $it['number'] }}</td><td>{{ $it['payee'] }}</td><td>{{ $it['description'] }}</td><td class="n">{{ $m($it['amount']) }}</td></tr>@endforeach</tbody></table>
@endif

{{-- ============ Staff costs ============ --}}
@if ($d['payroll'])
    <h2 class="sec">Staff costs</h2>
    <table class="t">
        <thead><tr><th>Month</th><th class="n">Employees</th><th class="n">Gross pay</th><th class="n">Net pay</th><th class="n">Statutory</th><th class="n">Total cost</th></tr></thead>
        <tbody>
            @foreach ($d['payroll']['months'] as $row)<tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $row['label'] }}</td><td class="n">{{ $row['employees'] }}</td><td class="n">{{ $m($row['gross']) }}</td><td class="n">{{ $m($row['net']) }}</td><td class="n">{{ $m($row['statutory']) }}</td><td class="n">{{ $m($row['cost']) }}</td></tr>@endforeach
            <tr class="total"><td colspan="2">Total</td><td class="n">{{ $m($d['payroll']['gross']) }}</td><td class="n">{{ $m($d['payroll']['net']) }}</td><td class="n"></td><td class="n">{{ $m($d['payroll']['cost']) }}</td></tr>
        </tbody>
    </table>
    <p class="note" style="margin: 3px 0 0;">Statutory is PAYE, NSSF, SHIF, Housing Levy and NITA, including the employer's share. Total cost is gross pay plus the employer's contributions.</p>
@endif
@isset($d['stores'])
@php $sx = $d['stores']; $ax = $d['assets']; $mx = $d['maintenance']; @endphp

{{-- ============ Stock on hand ============ --}}
<h2 class="sec">Stock on hand</h2>
<p class="note" style="margin: 0 0 5px;">Supplies in the stores, valued at the cost paid. Food is used earliest expiry first. Shown for information: it is not part of the receipts and payments above.</p>
<table class="t" style="width: 78%;">
    <thead><tr><th>Description</th><th class="n" style="width: 110px;">KES</th></tr></thead>
    <tbody>
        <tr class="sub"><td>Stock at the start of the term</td><td class="n">{{ $m($sx['opening']) }}</td></tr>
        @foreach ($sx['lines'] as $line)@if (abs($line['value']) > 0.004)<tr><td class="ind">{{ $line['label'] }}</td><td class="n">{{ $m($line['value']) }}</td></tr>@endif @endforeach
        <tr class="total"><td>Stock on hand at {{ $asAt->format('j F Y') }}</td><td class="n">{{ $m($sx['closing']) }}</td></tr>
    </tbody>
</table>
@if (count($sx['by_category']))
    <h3 class="sub">Stock on hand by category</h3>
    <table class="t" style="width: 78%;"><tbody>
        @foreach ($sx['by_category'] as $row)<tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $row['name'] }}{{ $row['food'] ? ' (food)' : '' }}</td><td class="n" style="width: 110px;">{{ $m($row['value']) }}</td></tr>@endforeach
        <tr class="sub"><td>Food {{ $m($sx['food']) }} · other supplies {{ $m($sx['other']) }}</td><td></td></tr>
    </tbody></table>
@endif
<p class="note" style="margin: 4px 0 0;">{{ $sx['last_take'] ? 'The last stock take was on ' . \Carbon\Carbon::parse($sx['last_take'])->format('j F Y') . '.' : 'No stock take has been recorded.' }}
    @if ($sx['feeding']['servings'] > 0) Meals this term: {{ number_format($sx['feeding']['servings']) }} servings on {{ $sx['feeding']['days'] }} days, costing KES {{ $m($sx['feeding']['cost']) }}{{ $sx['feeding']['per_serving'] !== null ? ' (KES ' . number_format($sx['feeding']['per_serving'], 2) . ' each)' : '' }}.@if ($sx['feeding']['fees_billed'] !== null) Feeding fees billed ({{ $sx['feeding']['fee_item'] }}): KES {{ $m($sx['feeding']['fees_billed']) }}.@endif @endif</p>

{{-- ============ Assets ============ --}}
<h2 class="sec">Assets</h2>
<p class="note" style="margin: 0 0 5px;">Furniture, computers and equipment, at cost less depreciation. Shown for information: capital purchases are also in the payments above.</p>
<table class="t" style="width: 78%;">
    <thead><tr><th>Description</th><th class="n" style="width: 110px;">KES</th></tr></thead>
    <tbody>
        <tr class="sub"><td>Net book value at the start of the term</td><td class="n">{{ $m($ax['opening']['nbv']) }}</td></tr>
        <tr><td class="ind">Additions at cost ({{ number_format($ax['additions']['qty']) }} items)</td><td class="n">{{ $m($ax['additions']['cost']) }}</td></tr>
        <tr><td class="ind">Depreciation for the term</td><td class="n">{{ $m(-$ax['depreciation']) }}</td></tr>
        <tr><td class="ind">Disposals, net book value ({{ number_format($ax['disposals']['qty']) }} items{{ $ax['disposals']['proceeds'] > 0 ? ', proceeds ' . $m($ax['disposals']['proceeds']) : '' }})</td><td class="n">{{ $m(-$ax['disposals']['nbv']) }}</td></tr>
        <tr class="total"><td>Net book value at {{ $asAt->format('j F Y') }}</td><td class="n">{{ $m($ax['closing']['nbv']) }}</td></tr>
        <tr><td class="ind muted">Made up of cost {{ $m($ax['closing']['cost']) }} less depreciation to date {{ $m($ax['closing']['accum']) }}</td><td></td></tr>
    </tbody>
</table>
@if (count($ax['by_category']))
    <h3 class="sub">Assets by category</h3>
    <table class="t"><thead><tr><th>Category</th><th class="n">Items</th><th class="n">Cost</th><th class="n">Depreciation</th><th class="n">Net value</th></tr></thead>
        <tbody>@foreach ($ax['by_category'] as $row)<tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $row['name'] }}</td><td class="n">{{ number_format($row['count']) }}</td><td class="n">{{ $m($row['cost']) }}</td><td class="n">{{ $m($row['accum']) }}</td><td class="n">{{ $m($row['nbv']) }}</td></tr>@endforeach</tbody></table>
@endif
<p class="note" style="margin: 4px 0 0;">Condition now: @foreach (config('assets.conditions') as $k => $cond){{ $cond[0] }} {{ number_format($ax['condition'][$k] ?? 0) }}{{ ! $loop->last ? ' · ' : '' }}@endforeach.
    Capital purchases this term: KES {{ $m($ax['capital']['total']) }}@if ($ax['capital']['unregistered_count'] > 0), of which {{ $ax['capital']['unregistered_count'] }} (KES {{ $m($ax['capital']['unregistered_amount']) }}) are not yet registered as assets @endif.</p>

{{-- ============ Repairs and maintenance ============ --}}
<h2 class="sec">Repairs and maintenance</h2>
<table class="t" style="width: 78%;"><tbody>
    <tr><td>Spent on repairs and maintenance this term</td><td class="n" style="width: 110px;">{{ $m($mx['total']) }}</td></tr>
    <tr class="alt"><td class="ind">of which paid</td><td class="n">{{ $m($mx['paid']) }}</td></tr>
    <tr><td class="ind">of which approved, not yet paid</td><td class="n">{{ $m($mx['committed']) }}</td></tr>
    <tr class="alt"><td>Budget for the term</td><td class="n">{{ $mx['budget'] > 0 ? $m($mx['budget']) : '-' }}{{ $mx['percent'] !== null ? ' (' . $mx['percent'] . '% used)' : '' }}</td></tr>
    <tr><td>Jobs reported / completed this term</td><td class="n">{{ $mx['reported'] }} / {{ $mx['completed'] }}</td></tr>
    <tr class="alt"><td>Jobs still open at the end of the term</td><td class="n">{{ $mx['open'] }}{{ $mx['open_urgent'] > 0 ? ' (' . $mx['open_urgent'] . ' urgent)' : '' }}{{ $mx['open_overdue'] > 0 ? ', ' . $mx['open_overdue'] . ' overdue' : '' }}</td></tr>
    <tr><td>Service plans overdue</td><td class="n">{{ $mx['plans_overdue'] }}</td></tr>
</tbody></table>
@if (count($mx['top']))
    <h3 class="sub">Largest repairs this term</h3>
    <table class="t"><thead><tr><th>Job</th><th>What</th><th>Where</th><th>Done</th><th class="n">KES</th></tr></thead>
        <tbody>@foreach ($mx['top'] as $row)<tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $row['number'] }}</td><td>{{ $row['title'] }}</td><td>{{ $row['where'] }}</td><td>{{ $row['date'] }}</td><td class="n">{{ $m($row['cost']) }}</td></tr>@endforeach</tbody></table>
@endif
@endisset
{{-- ============ Comparison ============ --}}
<h2 class="sec">Compared with {{ $d['previous']['label'] }}</h2>
<table class="t" style="width: 78%;">
    <thead><tr><th></th><th class="n">{{ $d['previous']['label'] }}</th><th class="n">{{ $term }}</th><th class="n">Change</th></tr></thead>
    <tbody>
        @foreach ([['Total income', $d['previous']['income'], $s['income_total']], ['Paid out', $d['previous']['paid'], $s['paid_out']], ['Surplus or deficit', $d['previous']['net'], $s['net']]] as [$label, $was, $now])
            <tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $label }}</td><td class="n">{{ $m($was) }}</td><td class="n">{{ $m($now) }}</td><td class="n">{{ $m($now - $was) }}</td></tr>
        @endforeach
    </tbody>
</table>

{{-- ============ Notes ============ --}}
<h2 class="sec">Notes</h2>
<div class="note">
    <p style="margin: 0 0 4px;"><strong>1. Basis of preparation.</strong> This is a management statement prepared from the school's financial records in the school management system. It is not audited and is not a statutory annual account.</p>
    <p style="margin: 0 0 4px;"><strong>2. Cash and budget figures.</strong> Receipts and payments, and cash and bank balances, are by the date money moved. Expenditure against budget is by the date of the expense and includes bills approved but not yet paid, so the two totals differ by timing.</p>
    <p style="margin: 0 0 4px;"><strong>3. Fees.</strong> Fees billed are the invoices raised for the term. Collections are payments applied to those invoices. Balances of fees owed are as at the date of preparation.</p>
    <p style="margin: 0 0 4px;"><strong>4. Restricted funds.</strong> Grants and donations given for a stated purpose are shown separately, with the spending charged to each. Gifts in kind are valued at the amount recorded and are not included in cash.</p>
    @isset($d['stores'])
        <p style="margin: 0 0 4px;"><strong>5. Stock.</strong> Stock is valued at the cost paid, rebuilt from the delivery, issue, meal and write-off records up to the statement date. The oldest or earliest-expiring stock is used first. It reflects the records, and is confirmed only where a stock take has been applied.</p>
        <p style="margin: 0 0 4px;"><strong>6. Assets.</strong> Assets are shown at cost less straight-line depreciation over each category's estimated useful life, by whole months from the date acquired. These are management estimates, not tax allowances. Condition is as recorded now, and an asset registered without a purchase date is treated as owned from before the term.</p>
        <p style="margin: 0 0 4px;"><strong>7. Repairs and maintenance.</strong> Spending is by the date of the expense in the repairs and maintenance category, and includes bills approved but not yet paid. Stock and asset values are for information and are not part of the receipts and payments.</p>
    @endisset
    @if ($st->notes)<p style="margin: 0 0 4px;"><strong>{{ isset($d['stores']) ? '8' : '5' }}. Additional notes.</strong> {{ $st->notes }}</p>@endif
</div>

{{-- ============ Sign-off ============ --}}
<table class="sig" width="100%" style="margin-top: 8px; page-break-inside: avoid;"><tr>
    <td><div class="sigline"><strong>{{ $brand['signatories'][0] ?? 'Bursar' }}</strong><br>{{ $preparedBy?->name }}</div></td>
    <td><div class="sigline"><strong>{{ $brand['signatories'][1] ?? 'Headteacher' }}</strong><br>{{ $approvedBy?->name }}{{ $approvedAt ? ' · ' . $approvedAt->format('j M Y') : '' }}</div></td>
    <td><div class="sigline"><strong>{{ $brand['signatories'][2] ?? 'Chairperson' }}</strong><br>&nbsp;</div></td>
</tr></table>
<p class="note" style="text-align: center; margin-top: 10px;">Prepared {{ \Carbon\Carbon::parse($meta['built_at'])->format('j F Y') }}</p>

</body>
</html>
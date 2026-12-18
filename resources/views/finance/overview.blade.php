@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div><h1 class="sm-title">Finance Overview</h1>
                    <p class="sm-subtitle">Term {{ $r['term'] }}, {{ $r['year'] }} &middot; {{ $r['from']->format('d M') }} to {{ $r['to']->format('d M Y') }}</p></div>
                <div class="sm-header-actions no-print">
                    <a href="{{ route('finance.overview', ['term' => $prev[0], 'year' => $prev[1]]) }}" class="sm-btn sm-btn-outline">&larr; Term {{ $prev[0] }}, {{ $prev[1] }}</a>
                    <a href="{{ route('finance.overview') }}" class="sm-btn sm-btn-outline">Current</a>
                    <a href="{{ route('finance.overview', ['term' => $next[0], 'year' => $next[1]]) }}" class="sm-btn sm-btn-outline">Term {{ $next[0] }}, {{ $next[1] }} &rarr;</a>
                    <button type="button" class="sm-btn" onclick="window.print()">Print</button>
                </div>
            </div>

            @include('finance._nav')
            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div><p class="sm-stat-label">Total Income (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($r['income_total'], false) }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Paid Out (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($r['paid_out'], false) }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">{{ $r['net'] >= 0 ? 'Surplus' : 'Deficit' }} (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format(abs($r['net']), false) }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Approved, Still to Pay (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($r['unpaid'], false) }}</p></div></div>
            </div>

            @if ($r['pending']['count'] > 0)
                <div class="sm-alert"><div>{{ $r['pending']['count'] }} {{ $r['pending']['count'] === 1 ? 'expense is' : 'expenses are' }} waiting for approval ({{ Money::format($r['pending']['amount']) }}). <a href="{{ route('expenses.index', ['status' => 'pending']) }}">Review</a>.</div></div>
            @endif

            {{-- Income --}}
            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>Where the Money Came From</h2><p>Cash received this term, by the day it arrived. Fees collected KES {{ Money::format($r['fees'], false) }} plus other income KES {{ Money::format($r['other'], false) }}.</p></div></div>
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 640px;">
                        <thead><tr><th>Source</th><th class="sm-num">Received (KES)</th><th class="sm-num">Share</th><th style="min-width: 160px;"></th></tr></thead>
                        <tbody>
                            @php $totalIn = max(0.01, $r['income_total']); @endphp
                            <tr><td><strong>School fees</strong><div class="sm-meta">Collected from parents</div></td><td class="sm-num">{{ Money::format($r['fees'], false) }}</td><td class="sm-num">{{ round($r['fees'] / $totalIn * 100) }}%</td><td><div class="sm-cover"><span style="width: {{ round($r['fees'] / $totalIn * 100) }}%"></span></div></td></tr>
                            @foreach ($r['by_source'] as $s)
                                <tr><td><strong>{{ $s['name'] }}</strong><div class="sm-meta">{{ $s['group'] }} · {{ $s['count'] }} {{ $s['count'] === 1 ? 'receipt' : 'receipts' }}</div></td><td class="sm-num">{{ Money::format($s['total'], false) }}</td><td class="sm-num">{{ round($s['total'] / $totalIn * 100) }}%</td><td><div class="sm-cover"><span style="width: {{ round($s['total'] / $totalIn * 100) }}%"></span></div></td></tr>
                            @endforeach
                            <tr class="sm-grand-row"><td>Total income</td><td class="sm-num">{{ Money::format($r['income_total'], false) }}</td><td class="sm-num">100%</td><td></td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);">
                    <div class="sm-kv"><span>Still expected from other income (all terms)</span><span>{{ Money::format($r['expected']['outstanding']) }}@if ($r['expected']['count'] > 0) <small>({{ $r['expected']['count'] }} overdue, {{ Money::format($r['expected']['amount'], false) }})</small>@endif</span></div>
                    @if ($r['in_kind']['count'] > 0)<div class="sm-kv"><span>Gifts in kind received (not cash, not in the total above)</span><span>{{ Money::format($r['in_kind']['amount']) }} ({{ $r['in_kind']['count'] }})</span></div>@endif
                    @if ($r['capitation']['rate'])<div class="sm-kv"><span>Capitation: expected {{ Money::format($r['capitation']['expected'], false) }}, recorded {{ Money::format($r['capitation']['booked'], false) }}</span><span>Received {{ Money::format($r['capitation']['received']) }}</span></div>@endif
                    <p class="sm-hint" style="margin-top: 8px;"><a href="{{ route('income.index') }}" style="color: var(--sm-primary); font-weight: 600;">Open Other Income</a> to record or follow up.</p>
                </div>
            </div>

            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Money In and Out</h2><p>By the day it moved, by how it was paid</p></div></div>
                    <div class="sm-table-wrap"><table class="sm-table" style="min-width: 420px;">
                        <thead><tr><th>Method</th><th class="sm-num">In</th><th class="sm-num">Out</th></tr></thead>
                        <tbody>
                            @forelse ($r['cash'] as $row)<tr><td>{{ $row['label'] }}</td><td class="sm-num sm-flow-in">{{ $row['in'] ? Money::format($row['in'], false) : '-' }}</td><td class="sm-num sm-flow-out">{{ $row['out'] ? Money::format($row['out'], false) : '-' }}</td></tr>
                            @empty<tr><td colspan="3" class="sm-meta">Nothing moved this term.</td></tr>@endforelse
                            <tr class="sm-grand-row"><td>Total</td><td class="sm-num">{{ Money::format($r['income_total'], false) }}</td><td class="sm-num">{{ Money::format($r['paid_out'], false) }}</td></tr>
                        </tbody></table></div>
                </div>

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Month by Month</h2></div></div>
                    <div class="sm-table-wrap"><table class="sm-table" style="min-width: 480px;">
                        <thead><tr><th>Month</th><th class="sm-num">Fees</th><th class="sm-num">Other income</th><th class="sm-num">Paid out</th></tr></thead>
                        <tbody>@foreach ($r['months'] as $m)<tr><td>{{ $m['label'] }}</td><td class="sm-num sm-flow-in">{{ Money::format($m['fees'], false) }}</td><td class="sm-num sm-flow-in">{{ Money::format($m['other'], false) }}</td><td class="sm-num sm-flow-out">{{ Money::format($m['out'], false) }}</td></tr>@endforeach</tbody>
                    </table></div>
                </div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>Spending Against Budget</h2><p>By the date of the expense. Used is paid plus approved. Total used KES {{ Money::format($r['total_used'], false) }}{{ $r['total_budget'] > 0 ? ' of a KES ' . Money::format($r['total_budget'], false) . ' budget' : '' }}.</p></div></div>
                <div class="sm-table-wrap"><table class="sm-table" style="min-width: 840px;">
                    <thead><tr><th>Category</th><th class="sm-num">Budget</th><th class="sm-num">Paid</th><th class="sm-num">Approved, unpaid</th><th style="min-width: 170px;">Used</th></tr></thead>
                    <tbody>
                        @forelse ($r['categories'] as $c)
                            <tr>
                                <td><strong>{{ $c['name'] }}</strong><div class="sm-meta">{{ $c['group'] }}{{ $c['kind'] === 'capital' ? ' · capital' : '' }}</div></td>
                                <td class="sm-num">{{ $c['budget'] ? Money::format($c['budget'], false) : '-' }}</td>
                                <td class="sm-num">{{ $c['paid'] ? Money::format($c['paid'], false) : '-' }}</td>
                                <td class="sm-num">{{ $c['committed'] ? Money::format($c['committed'], false) : '-' }}</td>
                                <td>@if ($c['percent'] !== null)<div class="sm-progress-label"><span class="{{ $c['percent'] >= 100 ? 'sm-over' : '' }}">{{ $c['percent'] }}%</span></div><div class="sm-cover"><span style="width: {{ min(100, $c['percent']) }}%"></span></div>@else<span class="sm-meta">No budget set</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="sm-empty" style="padding: 28px;"><p>No spending or budget for this term yet.</p></div></td></tr>
                        @endforelse
                        @if ($r['categories']->isNotEmpty())<tr class="sm-grand-row"><td>Total</td><td class="sm-num">{{ Money::format($r['total_budget'], false) }}</td><td class="sm-num">{{ Money::format($r['categories']->sum('paid'), false) }}</td><td class="sm-num">{{ Money::format($r['categories']->sum('committed'), false) }}</td><td></td></tr>@endif
                    </tbody></table></div>
            </div>

            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>By Grade</h2><p>Spending tagged to a grade, and the cost per learner now enrolled</p></div></div>
                    <div class="sm-table-wrap"><table class="sm-table" style="min-width: 440px;">
                        <thead><tr><th>Grade</th><th class="sm-num">Spent</th><th class="sm-num">Learners</th><th class="sm-num">Per learner</th></tr></thead>
                        <tbody>@forelse ($r['by_class'] as $c)<tr><td>{{ $c['name'] }}</td><td class="sm-num">{{ Money::format($c['total'], false) }}</td><td class="sm-num">{{ $c['learners'] }}</td><td class="sm-num">{{ $c['per'] !== null ? Money::format($c['per'], false) : '-' }}</td></tr>@empty<tr><td colspan="4" class="sm-meta">No spending is tagged to a grade.</td></tr>@endforelse</tbody>
                    </table></div>
                </div>
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>By Learning Area</h2></div></div>
                    <div class="sm-table-wrap"><table class="sm-table" style="min-width: 360px;"><tbody>@forelse ($r['by_subject'] as $s)<tr><td>{{ $s['name'] }}</td><td class="sm-num">{{ Money::format($s['total'], false) }}</td></tr>@empty<tr><td class="sm-meta">No spending is tagged to a learning area.</td></tr>@endforelse</tbody></table></div>
                </div>
            </div>

            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Fees Billed Against Spent</h2><p>For fees you have tagged spending to</p></div></div>
                    <div class="sm-table-wrap"><table class="sm-table" style="min-width: 440px;">
                        <thead><tr><th>Fee item</th><th class="sm-num">Billed</th><th class="sm-num">Spent</th><th class="sm-num">Left</th></tr></thead>
                        <tbody>@forelse ($r['fee_items'] as $f)<tr><td>{{ $f['name'] }}</td><td class="sm-num">{{ Money::format($f['billed'], false) }}</td><td class="sm-num">{{ Money::format($f['spent'], false) }}</td><td class="sm-num {{ $f['billed'] - $f['spent'] < 0 ? 'sm-over' : '' }}">{{ Money::format($f['billed'] - $f['spent'], false) }}</td></tr>@empty<tr><td colspan="4" class="sm-meta">No spending is tagged to a fee item.</td></tr>@endforelse</tbody>
                    </table></div>
                </div>
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Top Vendors</h2></div></div>
                    <div class="sm-table-wrap"><table class="sm-table" style="min-width: 360px;"><tbody>@forelse ($r['vendors'] as $v)<tr><td>{{ $v['name'] }}<div class="sm-meta">{{ $v['count'] }} {{ $v['count'] === 1 ? 'expense' : 'expenses' }}</div></td><td class="sm-num">{{ Money::format($v['total'], false) }}</td></tr>@empty<tr><td class="sm-meta">No spending yet.</td></tr>@endforelse</tbody></table></div>
                </div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>Money Held Today</h2><p>From opening balances, fee payments, other income, expenses and transfers</p></div></div>
                <div class="sm-panel-body">
                    @foreach (\App\Support\Finance::ACCOUNTS as $key => $name)<div class="sm-kv"><span>{{ $name }}</span><span>{{ Money::format($r['balances'][$key]) }}</span></div>@endforeach
                    <div class="sm-kv"><span><strong>Total</strong></span><span><strong>{{ Money::format(array_sum($r['balances'])) }}</strong></span></div>
                    <p class="sm-hint" style="margin-top: 10px;">Set opening balances and see the full ledger under <a href="{{ route('finance.cashbook') }}" style="color: var(--sm-primary); font-weight: 600;">Cash Book</a>.</p>
                </div>
            </div>

            <div class="sm-panel no-print">
                <div class="sm-panel-head"><div><h2>SMS Spend</h2><p>Reported by the SMS gateway for messages sent this term</p></div></div>
                <div class="sm-panel-body">
                    <div class="sm-kv"><span>Messages with a cost on record</span><span>{{ number_format($r['sms']['messages']) }}</span></div>
                    <div class="sm-kv"><span>Cost</span><span>{{ Money::format($r['sms']['cost']) }}</span></div>
                    @if ($canManage)
                        <form method="POST" action="{{ route('finance.sms') }}" style="margin-top: 16px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                            @csrf
                            <label class="sm-label" style="margin: 0;">Record a month as an expense</label>
                            <input type="month" name="month" required max="{{ now()->format('Y-m') }}" value="{{ now()->subMonth()->format('Y-m') }}" class="sm-input" style="width: 170px;">
                            <select name="method" class="sm-input" style="width: 150px;">@foreach (\App\Support\Finance::METHODS as $k => $l)<option value="{{ $k }}" @selected($k === 'mpesa')>{{ $l }}</option>@endforeach</select>
                            <button type="submit" class="sm-btn sm-btn-outline">Record SMS Spend</button>
                        </form>
                        <p class="sm-hint" style="margin-top: 8px;">Use this <strong>or</strong> record the gateway top-ups as expenses, not both.</p>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
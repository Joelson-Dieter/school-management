@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            @include('dashboards._top')

            @include('dashboards._hero', [
                'subtitle' => now()->format('l, d F Y') . ' · fees at a glance.',
                'chips'    => ["Term {$term}, {$year}", $rate . '% collected this term'],
                'action'   => ['url' => route('payments.create'), 'label' => 'Record Payment'],
            ])
            @php $fin = \App\Support\Finance::snapshot(); @endphp
            @if ($fin['unpaid_count'] > 0 || $fin['pending_count'] > 0 || $fin['requisitions_to_buy'] > 0 || $fin['sponsor']['owed_count'] > 0 || $fin['sponsor']['pledges_overdue'] > 0 just before the closing )$fin['over']->isNotEmpty() || $fin['income_due']['count'] > 0 || $fin['payroll_to_pay'] > 0 || $fin['recurring_due'] > 0 || $fin['stock']['low'] > 0 || $fin['stock']['expiring'] > 0)
                <div class="sm-panel">
                    <div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>Expenses</h2><p>Term {{ $fin['term'] }}, {{ $fin['year'] }}</p></div><a href="{{ route('expenses.index') }}" class="sm-btn sm-btn-sm sm-btn-light">Open Expenses</a></div></div>
                    <div class="sm-panel-body">
                        @if ($fin['assets']['jobs_open'] > 0 || $fin['assets']['warranty'] > 0 || $fin['assets']['disposals'] > 0)<div class="sm-kv"><span>Assets: {{ $fin['assets']['jobs_open'] }} open {{ $fin['assets']['jobs_open'] === 1 ? 'job' : 'jobs' }} ({{ $fin['assets']['jobs_urgent'] }} urgent), {{ $fin['assets']['warranty'] }} {{ $fin['assets']['warranty'] === 1 ? 'warranty' : 'warranties' }} ending</span><span><a href="{{ route('maintenance.index') }}" style="color: var(--sm-primary); font-weight: 600;">Open</a></span></div>@endif
                        @if ($fin['sponsor']['owed_count'] > 0 || $fin['sponsor']['pledges_overdue'] > 0|| $fin['assets']['jobs_open'] > 0 || $fin['assets']['disposals'] > 0)<div class="sm-kv"><span>Sponsors owe KES {{ number_format($fin['sponsor']['owed'], 2) }}, and {{ $fin['sponsor']['pledges_overdue'] }} pledged {{ $fin['sponsor']['pledges_overdue'] === 1 ? 'payment is' : 'payments are' }} overdue</span><span><a href="{{ route('sponsor.dues') }}" style="color: var(--sm-primary); font-weight: 600;">Open</a></span></div>@endif
                        @if ($fin['stock']['low'] > 0 || $fin['stock']['expiring'] > 0)<div class="sm-kv"><span>Stores: {{ $fin['stock']['low'] }} low, {{ $fin['stock']['expiring'] }} expiring</span><span><a href="{{ route('stores.index') }}" style="color: var(--sm-primary); font-weight: 600;">Open Stores</a></span></div>@endif
                        @if ($fin['recurring_due'] > 0)<div class="sm-kv"><span>Recurring bills and income to confirm</span><span><a href="{{ route('recurring.index') }}" style="color: var(--sm-primary); font-weight: 600;">{{ $fin['recurring_due'] }}</a></span></div>@endif
                        @if ($fin['payroll_to_pay'] > 0)<div class="sm-kv"><span>Approved payroll waiting for salary payment</span><span><a href="{{ route('payroll.index') }}" style="color: var(--sm-primary); font-weight: 600;">Open payroll</a></span></div>@endif
                        @if ($fin['income_due']['count'] > 0)<div class="sm-kv"><span>Expected income past its date</span><span><a href="{{ route('income.index', ['overdue' => 1]) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $fin['income_due']['count'] }}</a> (KES {{ number_format($fin['income_due']['amount']) }})</span></div>@endif
                        @if ($fin['unpaid_count'] > 0)<div class="sm-kv"><span>Approved and waiting to be paid</span><span>{{ $fin['unpaid_count'] }} (KES {{ number_format($fin['unpaid_amount']) }})</span></div>@endif
                        @if ($fin['pending_count'] > 0)<div class="sm-kv"><span>Waiting for the headteacher's approval</span><span>{{ $fin['pending_count'] }}</span></div>@endif
                        @if ($fin['requisitions_to_buy'] > 0)<div class="sm-kv"><span>Approved requests to buy</span><span><a href="{{ route('requisitions.index', ['status' => 'approved']) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $fin['requisitions_to_buy'] }}</a></span></div>@endif
                        @foreach ($fin['over']->take(3) as $o)<div class="sm-kv"><span>{{ $o['category'] }}: budget {{ $o['percent'] >= 100 ? 'used up' : 'nearly used' }}</span><span class="{{ $o['percent'] >= 100 ? 'sm-over' : '' }}">{{ $o['percent'] }}%</span></div>@endforeach
                    </div>
                </div>
            @endif
            @php $mpesaPending = config('mpesa.enabled') ? \App\Models\MpesaTransaction::where('status', 'unmatched')->count() : 0; @endphp
            @if ($mpesaPending > 0)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        {{ $mpesaPending }} M-Pesa {{ $mpesaPending === 1 ? 'payment needs' : 'payments need' }} matching to a learner.
                        <a href="{{ route('mpesa.transactions', ['status' => 'unmatched']) }}">Review</a>.
                    </div>
                </div>
            @endif
            @if ($unstructured->isNotEmpty() || $uninvoiced > 0)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        @if ($unstructured->isNotEmpty())
                            {{ $unstructured->count() }} {{ $unstructured->count() === 1 ? 'grade has' : 'grades have' }} no Term {{ $term }} fee structure
                            ({{ $unstructured->pluck('name')->take(4)->implode(', ') }}{{ $unstructured->count() > 4 ? '…' : '' }}).
                            <a href="{{ route('fee-structures.create') }}">Create one</a>.
                        @endif
                        @if ($uninvoiced > 0)
                            <br>{{ $uninvoiced }} active {{ $uninvoiced === 1 ? 'learner has' : 'learners have' }} no Term {{ $term }} invoice.
                            <a href="{{ route('fee-structures.index', ['year' => $year, 'term' => $term]) }}">Generate invoices</a>.
                        @endif
                    </div>
                </div>
            @endif

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Collected Today (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($todayTotal, false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">This Month (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($monthTotal, false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Outstanding (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($outstanding, false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Overdue (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($overdue, false) }}</p>
                </div></div>
            </div>

            <div class="sm-dash-grid" style="margin-bottom: 24px;">

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Today's Receipts</h2>
                            <p>{{ $todayCount }} {{ $todayCount === 1 ? 'payment' : 'payments' }} &middot; {{ Money::format($todayTotal) }}</p>
                        </div>
                    </div>
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 520px;">
                            <thead>
                                <tr>
                                    <th>Receipt</th>
                                    <th>Learner</th>
                                    <th>Method</th>
                                    <th class="sm-num">Amount (KES)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($todays as $p)
                                    <tr>
                                        <td>
                                            <a href="{{ route('payments.show', $p) }}" class="sm-name" style="text-decoration: none;">{{ $p->receipt_number }}</a>
                                        </td>
                                        <td>{{ $p->student?->full_name }}</td>
                                        <td>{{ $p->method_label }}</td>
                                        <td class="sm-num sm-total">{{ Money::format($p->amount, false) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4">
                                            <div class="sm-empty" style="padding: 36px 20px;">
                                                <h3>No payments yet today</h3>
                                                <p>Receipts issued today will appear here.</p>
                                                <a href="{{ route('payments.create') }}" class="sm-btn">Record Payment</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Term {{ $term }} Collection</h2>
                            <p>Billed {{ Money::format($billed, false) }}</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <p class="sm-big">{{ $rate }}%</p>
                        <p class="sm-meta" style="margin: 4px 0 12px;">{{ Money::format($collected) }} collected</p>
                        <div class="sm-progress"><span style="width: {{ $rate }}%"></span></div>

                        <div style="margin-top: 18px;">
                            <p class="sm-detail-label">This month by method</p>
                            @forelse ($methods as $m)
                                <div class="sm-kv">
                                    <span>{{ \App\Models\Payment::METHODS[$m->method] ?? $m->method }} ({{ $m->receipts }})</span>
                                    <span>{{ Money::format($m->total, false) }}</span>
                                </div>
                            @empty
                                <p class="sm-meta" style="margin: 0;">No payments this month.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>

            <div class="sm-dash-grid" style="margin-bottom: 24px;">

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Biggest Balances</h2>
                            <p>{{ $overdueCount }} {{ $overdueCount === 1 ? 'learner is' : 'learners are' }} overdue</p>
                        </div>
                    </div>
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 520px;">
                            <thead>
                                <tr>
                                    <th>Learner</th>
                                    <th>Grade</th>
                                    <th class="sm-num">Balance (KES)</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($defaulters as $row)
                                    @php $s = $row['student']; @endphp
                                    <tr>
                                        <td>
                                            <div class="sm-name">{{ $s->full_name }}</div>
                                            <div class="sm-meta">{{ $s->admission_no }}{{ $row['overdue'] ? ' · overdue' : '' }}</div>
                                        </td>
                                        <td>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}</td>
                                        <td class="sm-num sm-total">{{ Money::format($row['balance'], false) }}</td>
                                        <td>
                                            <div class="sm-actions">
                                                <a href="{{ route('fees.statement', $s) }}" class="sm-btn sm-btn-sm sm-btn-outline">Statement</a>
                                                <a href="{{ route('payments.create', ['student_id' => $s->id]) }}" class="sm-btn sm-btn-sm">Pay</a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4">
                                            <div class="sm-empty" style="padding: 36px 20px;">
                                                <h3>No outstanding balances</h3>
                                                <p>Nobody currently owes any fees.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Collection by Grade</h2>
                            <p>Term {{ $term }}, {{ $year }}</p>
                        </div>
                    </div>
                    <div style="padding: 8px 0;">
                        @forelse ($byGrade as $name => $g)
                            <div class="sm-bar-row">
                                <div class="sm-progress-label">
                                    <strong>{{ $name }}</strong>
                                    <span>{{ $g['rate'] }}%</span>
                                </div>
                                <div class="sm-progress"><span style="width: {{ $g['rate'] }}%"></span></div>
                            </div>
                        @empty
                            <div class="sm-empty" style="padding: 36px 20px;">
                                <h3>No invoices this term</h3>
                                <a href="{{ route('fee-structures.index') }}" class="sm-btn">Fee Structures</a>
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>

            <div class="sm-quick sm-quick-4">
                <a href="{{ route('payments.create') }}" class="sm-quick-item"><h3>Record Payment</h3><p>Issue a receipt</p></a>
                <a href="{{ route('invoices.create') }}" class="sm-quick-item"><h3>New Invoice</h3><p>For a single learner</p></a>
                <a href="{{ route('fees.defaulters') }}" class="sm-quick-item"><h3>Defaulters</h3><p>Who owes what</p></a>
                <a href="{{ route('fee-structures.index') }}" class="sm-quick-item"><h3>Fee Structures</h3><p>Per grade and term</p></a>
            </div>

        </div>
    </div>
</x-app-layout>
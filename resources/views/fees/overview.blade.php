@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Fees Overview</h1>
                    <p class="sm-subtitle">How much has been billed, collected and is still owed.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('fees.defaulters') }}" class="sm-btn sm-btn-outline">Defaulters</a>
                    <a href="{{ route('invoices.index') }}" class="sm-btn sm-btn-outline">Invoices</a>
                    <a href="{{ route('payments.create') }}" class="sm-btn">Record Payment</a>
                </div>
            </div>

            @include('fees._alerts')

            <form method="GET" action="{{ route('fees.overview') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1fr 1fr auto;">
                    <select name="year" class="sm-input">
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected($year === (int) $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                    <select name="term" class="sm-input">
                        <option value="">Whole year</option>
                        @foreach ([1, 2, 3] as $t)
                            <option value="{{ $t }}" @selected($term === $t)>Term {{ $t }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="sm-btn">Show</button>
                </div>
            </form>

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Billed (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['billed'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Collected (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['collected'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Outstanding (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['outstanding'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Collection Rate</p>
                    <p class="sm-stat-value">{{ $stats['rate'] }}%</p>
                </div></div>
            </div>

            @if ($stats['overdue'] > 0)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        {{ Money::format($stats['overdue']) }} is overdue.
                        <a href="{{ route('fees.defaulters', ['year' => $year, 'term' => $term, 'overdue' => 1]) }}">See who owes it</a>.
                    </div>
                </div>
            @endif

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Collection by Grade</h2>
                        <p>{{ $stats['invoices'] }} {{ $stats['invoices'] === 1 ? 'invoice' : 'invoices' }} in {{ $term ? 'Term ' . $term . ', ' : '' }}{{ $year }}</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 820px;">
                        <thead>
                            <tr>
                                <th>Grade</th>
                                <th>Learners</th>
                                <th class="sm-num">Billed</th>
                                <th class="sm-num">Collected</th>
                                <th class="sm-num">Outstanding</th>
                                <th style="min-width: 170px;">Collection</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($byClass as $name => $row)
                                <tr>
                                    <td><strong>{{ $name }}</strong></td>
                                    <td>{{ $row['learners'] }}</td>
                                    <td class="sm-num">{{ Money::format($row['billed'], false) }}</td>
                                    <td class="sm-num">{{ Money::format($row['collected'], false) }}</td>
                                    <td class="sm-num sm-total">{{ Money::format($row['outstanding'], false) }}</td>
                                    <td>
                                        <div class="sm-progress-label"><span>{{ $row['rate'] }}%</span></div>
                                        <div class="sm-progress"><span style="width: {{ $row['rate'] }}%"></span></div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="sm-empty">
                                            <h3>No invoices for this period</h3>
                                            <p>Create fee structures and generate invoices to see collection figures here.</p>
                                            <a href="{{ route('fee-structures.index') }}" class="sm-btn">Fee Structures</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="sm-grid-split" style="grid-template-columns: 1fr 1fr;">

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>By Payment Method</h2>
                            <p>Valid receipts dated {{ $year }}</p>
                        </div>
                    </div>
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 360px;">
                            <thead>
                                <tr>
                                    <th>Method</th>
                                    <th>Receipts</th>
                                    <th class="sm-num">Total (KES)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($methods as $m)
                                    <tr>
                                        <td><strong>{{ \App\Models\Payment::METHODS[$m->method] ?? $m->method }}</strong></td>
                                        <td>{{ $m->receipts }}</td>
                                        <td class="sm-num">{{ Money::format($m->total, false) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="sm-meta">No payments yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Recent Payments</h2>
                            <p>The latest receipts issued</p>
                        </div>
                    </div>
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 420px;">
                            <thead>
                                <tr>
                                    <th>Learner</th>
                                    <th>Date</th>
                                    <th class="sm-num">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recent as $payment)
                                    <tr class="{{ $payment->isVoid() ? 'sm-strike' : '' }}">
                                        <td>
                                            <a href="{{ route('payments.show', $payment) }}" class="sm-name" style="text-decoration: none;">
                                                {{ $payment->student?->full_name }}
                                            </a>
                                            <div class="sm-meta">{{ $payment->receipt_number }}</div>
                                        </td>
                                        <td>{{ $payment->paid_on->format('d M') }}</td>
                                        <td class="sm-num">{{ Money::format($payment->amount, false) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="sm-meta">No payments yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

        </div>
    </div>
</x-app-layout>
@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">M-Pesa Payments</h1>
                    <p class="sm-subtitle">Payments received automatically on your Paybill.</p>
                </div>
                <div class="sm-header-actions">
                    @role('admin')
                        <a href="{{ route('mpesa.settings') }}" class="sm-btn sm-btn-outline">Setup</a>
                    @endrole
                    <a href="{{ route('mpesa.requests') }}" class="sm-btn sm-btn-outline">Payment Prompts</a>
                    <a href="{{ route('payments.index') }}" class="sm-btn sm-btn-outline">All Payments</a>
                </div>
            </div>

            @include('fees._alerts')

            @if (! $enabled)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>Automatic payments are not switched on. @role('admin') <a href="{{ route('mpesa.settings') }}">Open setup</a>. @endrole</div>
                </div>
            @endif

            @if ($stats['unmatched'] > 0)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        {{ $stats['unmatched'] }} {{ $stats['unmatched'] === 1 ? 'payment needs' : 'payments need' }} your attention
                        ({{ Money::format($stats['unmatched_amount']) }}). The money has arrived but no learner could be found for the account number.
                        <a href="{{ route('mpesa.transactions', ['status' => 'unmatched']) }}">Review them</a>.
                    </div>
                </div>
            @endif

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Received Today (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['today'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Payments Today</p>
                    <p class="sm-stat-value">{{ $stats['today_count'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Matched This Month (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['matched_month'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Needs Attention</p>
                    <p class="sm-stat-value">{{ $stats['unmatched'] }}</p>
                </div></div>
            </div>

            <form method="GET" action="{{ route('mpesa.transactions') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.6fr 1fr 1fr 1fr auto;">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Transaction code, account or payer..." class="sm-input">

                    <select name="status" class="sm-input">
                        <option value="">All statuses</option>
                        @foreach (\App\Models\MpesaTransaction::STATUSES as $value => [$label])
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <input type="date" name="from" value="{{ request('from') }}" class="sm-input" title="From">
                    <input type="date" name="to" value="{{ request('to') }}" class="sm-input" title="To">

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['search', 'status', 'from', 'to']))
                            <a href="{{ route('mpesa.transactions') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 1040px;">
                        <thead>
                            <tr>
                                <th>Received</th>
                                <th>M-Pesa code</th>
                                <th>Account no</th>
                                <th>Paid by</th>
                                <th class="sm-num">Amount (KES)</th>
                                <th>Status</th>
                                <th>Learner</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $tx)
                                @php [$label, $badge] = $tx->statusMeta(); @endphp
                                <tr>
                                    <td>
                                        {{ $tx->trans_time->format('d M Y') }}
                                        <div class="sm-meta">{{ $tx->trans_time->format('H:i') }}</div>
                                    </td>
                                    <td><a href="{{ route('mpesa.transactions.show', $tx) }}" class="sm-name" style="text-decoration: none;">{{ $tx->trans_id }}</a></td>
                                    <td>{{ $tx->bill_ref ?: '-' }}</td>
                                    <td>{{ $tx->payer_name ?: '-' }}</td>
                                    <td class="sm-num sm-total">{{ Money::format($tx->amount, false) }}</td>
                                    <td><span class="sm-badge {{ $badge }}">{{ $label }}</span></td>
                                    <td>
                                        @if ($tx->student)
                                            <div class="sm-name">{{ $tx->student->full_name }}</div>
                                            <div class="sm-meta">{{ $tx->student->section?->schoolClass?->name }} {{ $tx->student->section?->name }}</div>
                                        @else
                                            <span class="sm-meta">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="sm-actions">
                                            @if ($tx->status === 'unmatched')
                                                <a href="{{ route('mpesa.transactions.show', $tx) }}" class="sm-btn sm-btn-sm">Match</a>
                                            @elseif ($tx->payment)
                                                <a href="{{ route('payments.show', $tx->payment) }}" class="sm-btn sm-btn-sm sm-btn-outline">Receipt</a>
                                            @else
                                                <a href="{{ route('mpesa.transactions.show', $tx) }}" class="sm-btn sm-btn-sm sm-btn-outline">View</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="sm-empty">
                                            <h3>No M-Pesa payments yet</h3>
                                            <p>Payments made to your Paybill appear here the moment Safaricom confirms them.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($transactions->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $transactions->firstItem() }}</strong> to
                            <strong>{{ $transactions->lastItem() }}</strong> of
                            <strong>{{ $transactions->total() }}</strong> payments
                        </p>
                        @if ($transactions->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $transactions->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $transactions->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $transactions->currentPage() }} of {{ $transactions->lastPage() }}</span>
                                <a href="{{ $transactions->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $transactions->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
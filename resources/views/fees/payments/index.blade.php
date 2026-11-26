@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Payments</h1>
                    <p class="sm-subtitle">Every payment received, with its receipt.</p>
                </div>
                <a href="{{ route('payments.create') }}" class="sm-btn">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                    </svg>
                    Record Payment
                </a>
            </div>

            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Collected (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['collected'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Receipts</p>
                    <p class="sm-stat-value">{{ number_format($stats['receipts']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">M-Pesa (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['mpesa'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Voided</p>
                    <p class="sm-stat-value">{{ number_format($stats['voided']) }}</p>
                </div></div>
            </div>

            <form method="GET" action="{{ route('payments.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.6fr 1fr 1fr 1fr 1fr auto;">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Receipt, reference or learner..." class="sm-input">

                    <select name="method" class="sm-input">
                        <option value="">All methods</option>
                        @foreach (\App\Models\Payment::METHODS as $value => $label)
                            <option value="{{ $value }}" @selected(request('method') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <input type="date" name="from" value="{{ request('from') }}" class="sm-input" title="From">
                    <input type="date" name="to" value="{{ request('to') }}" class="sm-input" title="To">

                    <select name="status" class="sm-input">
                        <option value="">All</option>
                        <option value="valid" @selected(request('status') === 'valid')>Valid</option>
                        <option value="void" @selected(request('status') === 'void')>Void</option>
                    </select>

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['search', 'method', 'from', 'to', 'status']))
                            <a href="{{ route('payments.index') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 980px;">
                        <thead>
                            <tr>
                                <th>Receipt</th>
                                <th>Learner</th>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Applied to</th>
                                <th class="sm-num">Amount (KES)</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($payments as $payment)
                                <tr class="{{ $payment->isVoid() ? 'sm-strike' : '' }}">
                                    <td>
                                        <a href="{{ route('payments.show', $payment) }}" class="sm-name" style="text-decoration: none;">
                                            {{ $payment->receipt_number }}
                                        </a>
                                    </td>
                                    <td>
                                        <div class="sm-name">{{ $payment->student?->full_name }}</div>
                                        <div class="sm-meta">
                                            {{ $payment->student?->admission_no }} &middot;
                                            {{ $payment->student?->section?->schoolClass?->name }} {{ $payment->student?->section?->name }}
                                        </div>
                                    </td>
                                    <td>{{ $payment->paid_on->format('d M Y') }}</td>
                                    <td>
                                        {{ $payment->method_label }}
                                        @if ($payment->reference)
                                            <div class="sm-meta">{{ $payment->reference }}</div>
                                        @endif
                                    </td>
                                    <td class="sm-meta">
                                        {{ $payment->allocations->map(fn ($a) => $a->invoice?->number)->filter()->implode(', ') }}
                                    </td>
                                    <td class="sm-num sm-total">{{ Money::format($payment->amount, false) }}</td>
                                    <td>
                                        <span class="sm-badge {{ $payment->isVoid() ? 'sm-badge-suspended' : 'sm-badge-graduated' }}">
                                            {{ $payment->isVoid() ? 'Void' : 'Valid' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="sm-actions">
                                            <a href="{{ route('payments.show', $payment) }}" class="sm-btn sm-btn-sm sm-btn-outline">Receipt</a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="sm-empty">
                                            <h3>No payments found</h3>
                                            <p>Payments you record will appear here.</p>
                                            <a href="{{ route('payments.create') }}" class="sm-btn">Record Payment</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($payments->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $payments->firstItem() }}</strong> to
                            <strong>{{ $payments->lastItem() }}</strong> of
                            <strong>{{ $payments->total() }}</strong> payments
                        </p>
                        @if ($payments->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $payments->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $payments->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $payments->currentPage() }} of {{ $payments->lastPage() }}</span>
                                <a href="{{ $payments->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $payments->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
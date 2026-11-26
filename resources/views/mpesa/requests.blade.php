@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Payment Prompts</h1>
                    <p class="sm-subtitle">M-Pesa requests parents sent to their phones from the portal.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('mpesa.transactions') }}" class="sm-btn sm-btn-outline">M-Pesa Payments</a>
                    @role('admin')
                        <a href="{{ route('mpesa.settings') }}" class="sm-btn sm-btn-outline">Setup</a>
                    @endrole
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Sent Today</p>
                    <p class="sm-stat-value">{{ $stats['sent'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Paid Today (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['paid'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Waiting Now</p>
                    <p class="sm-stat-value">{{ $stats['waiting'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Not Paid Today</p>
                    <p class="sm-stat-value">{{ $stats['not_paid'] }}</p>
                </div></div>
            </div>

            <form method="GET" action="{{ route('mpesa.requests') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.8fr 1fr auto;">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Learner, admission number, phone or M-Pesa code..." class="sm-input">

                    <select name="status" class="sm-input">
                        <option value="">All statuses</option>
                        @foreach (\App\Models\StkRequest::STATUSES as $value => [$label])
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['search', 'status']))
                            <a href="{{ route('mpesa.requests') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 1040px;">
                        <thead>
                            <tr>
                                <th>Sent</th>
                                <th>Learner</th>
                                <th>Requested by</th>
                                <th>Phone</th>
                                <th class="sm-num">Amount (KES)</th>
                                <th>Status</th>
                                <th>Outcome</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($requests as $r)
                                @php
                                    [$label, $badge] = $r->statusMeta();
                                    $stuck = in_array($r->status, ['pending', 'confirming'], true) && $r->created_at->lt(now()->subMinutes(10));
                                @endphp
                                <tr>
                                    <td>
                                        {{ $r->created_at->format('d M Y') }}
                                        <div class="sm-meta">{{ $r->created_at->format('H:i') }}</div>
                                    </td>
                                    <td>
                                        <div class="sm-name">{{ $r->student?->full_name }}</div>
                                        <div class="sm-meta">{{ $r->student?->admission_no }} &middot; {{ $r->student?->section?->schoolClass?->name }} {{ $r->student?->section?->name }}</div>
                                    </td>
                                    <td>{{ $r->user?->name ?? '-' }}</td>
                                    <td>{{ $r->phone }}</td>
                                    <td class="sm-num sm-total">{{ number_format($r->amount) }}</td>
                                    <td><span class="sm-badge {{ $badge }}">{{ $label }}</span></td>
                                    <td class="sm-meta">
                                        @if ($r->mpesa_receipt)
                                            {{ $r->mpesa_receipt }}
                                        @elseif ($stuck)
                                            No result after 10 minutes. Check the M-Pesa statement.
                                        @else
                                            {{ $r->result_desc ?: '-' }}
                                        @endif
                                    </td>
                                    <td>
                                        <div class="sm-actions">
                                            @if ($r->payment)
                                                <a href="{{ route('payments.show', $r->payment) }}" class="sm-btn sm-btn-sm sm-btn-outline">Receipt</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="sm-empty">
                                            <h3>No payment prompts yet</h3>
                                            <p>When a parent taps Pay now, the request appears here.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($requests->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $requests->firstItem() }}</strong> to
                            <strong>{{ $requests->lastItem() }}</strong> of
                            <strong>{{ $requests->total() }}</strong> requests
                        </p>
                        @if ($requests->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $requests->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $requests->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $requests->currentPage() }} of {{ $requests->lastPage() }}</span>
                                <a href="{{ $requests->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $requests->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
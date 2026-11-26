@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Invoices</h1>
                    <p class="sm-subtitle">Every fee invoice issued to learners, with its payment status.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('payments.create') }}" class="sm-btn sm-btn-outline">Record Payment</a>
                    <a href="{{ route('invoices.create') }}" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        New Invoice
                    </a>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Invoices</p>
                    <p class="sm-stat-value">{{ number_format($stats['count']) }}</p>
                </div></div>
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
            </div>

            <form method="GET" action="{{ route('invoices.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.6fr 1fr .7fr .7fr 1fr auto;">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Invoice no, name or admission no..." class="sm-input">

                    <select name="school_class_id" class="sm-input">
                        <option value="">All grades</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}" @selected((int) request('school_class_id') === $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>

                    <select name="term" class="sm-input">
                        <option value="">All terms</option>
                        @foreach ([1, 2, 3] as $t)
                            <option value="{{ $t }}" @selected((int) request('term') === $t)>Term {{ $t }}</option>
                        @endforeach
                    </select>

                    <select name="year" class="sm-input">
                        <option value="">All years</option>
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected((int) request('year') === (int) $y)>{{ $y }}</option>
                        @endforeach
                    </select>

                    <select name="status" class="sm-input">
                        <option value="">All statuses</option>
                        @foreach (['unpaid' => 'Unpaid', 'partial' => 'Part paid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'void' => 'Void'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['search', 'school_class_id', 'term', 'year', 'status']))
                            <a href="{{ route('invoices.index') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 1000px;">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Learner</th>
                                <th>Period</th>
                                <th>Due</th>
                                <th class="sm-num">Total</th>
                                <th class="sm-num">Paid</th>
                                <th class="sm-num">Balance</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($invoices as $invoice)
                                @php [$label, $badge] = $invoice->statusMeta(); @endphp
                                <tr>
                                    <td><a href="{{ route('invoices.show', $invoice) }}" class="sm-name" style="text-decoration: none;">{{ $invoice->number }}</a></td>
                                    <td>
                                        <div class="sm-name">{{ $invoice->student?->full_name }}</div>
                                        <div class="sm-meta">
                                            {{ $invoice->student?->admission_no }} &middot;
                                            {{ $invoice->student?->section?->schoolClass?->name }} {{ $invoice->student?->section?->name }}
                                        </div>
                                    </td>
                                    <td>Term {{ $invoice->term }}, {{ $invoice->year }}</td>
                                    <td>{{ $invoice->due_date?->format('d M Y') ?? '-' }}</td>
                                    <td class="sm-num">{{ Money::format($invoice->total, false) }}</td>
                                    <td class="sm-num">{{ Money::format($invoice->paid, false) }}</td>
                                    <td class="sm-num sm-total">{{ Money::format($invoice->balance, false) }}</td>
                                    <td><span class="sm-badge {{ $badge }}">{{ $label }}</span></td>
                                    <td>
                                        <div class="sm-actions">
                                            <a href="{{ route('invoices.show', $invoice) }}" class="sm-btn sm-btn-sm sm-btn-outline">View</a>
                                            @if ($invoice->status === 'open' && $invoice->balance > 0)
                                                <a href="{{ route('payments.create', ['student_id' => $invoice->student_id]) }}"
                                                   class="sm-btn sm-btn-sm">Pay</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9">
                                        <div class="sm-empty">
                                            <h3>No invoices found</h3>
                                            <p>Generate invoices from a fee structure, or create one for a single learner.</p>
                                            <a href="{{ route('fee-structures.index') }}" class="sm-btn">Fee Structures</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($invoices->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $invoices->firstItem() }}</strong> to
                            <strong>{{ $invoices->lastItem() }}</strong> of
                            <strong>{{ $invoices->total() }}</strong> invoices
                        </p>
                        @if ($invoices->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $invoices->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $invoices->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $invoices->currentPage() }} of {{ $invoices->lastPage() }}</span>
                                <a href="{{ $invoices->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $invoices->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
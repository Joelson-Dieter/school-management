@php use App\Support\Money; @endphp
<x-app-layout>
    @php
        [$statusLabel, $statusBadge] = $invoice->statusMeta();
        $isVoid = $invoice->status === 'void';
        $student = $invoice->student;
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Invoice {{ $invoice->number }}</h1>
                    <p class="sm-subtitle">{{ $student?->full_name }} &middot; Term {{ $invoice->term }}, {{ $invoice->year }}</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('invoices.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </a>
                    @if (! $isVoid && $invoice->balance > 0)
                        <a href="{{ route('payments.create', ['student_id' => $invoice->student_id]) }}" class="sm-btn">Record Payment</a>
                    @endif
                    <a href="{{ route('fees.statement', $invoice->student_id) }}" class="sm-btn sm-btn-outline">Statement</a>
                    <button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print</button>
                    @if (! $isVoid)
                        <form method="POST" action="{{ route('invoices.void', $invoice) }}"
                              onsubmit="return confirm('Void this invoice? This cannot be undone.')">
                            @csrf
                            <button type="submit" class="sm-btn sm-btn-outline">Void</button>
                        </form>
                    @endif
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-doc">
                @if ($isVoid)
                    <div class="sm-watermark">VOID</div>
                @endif

                <div class="sm-doc-head">
                    <div>
                        <h2>{{ config('app.name', 'School Management') }}</h2>
                        <p>Fee Invoice</p>
                    </div>
                    <div class="sm-doc-title">
                        <h2 style="font-size: 18px;">{{ $invoice->number }}</h2>
                        <p>Issued {{ $invoice->issue_date->format('d M Y') }}</p>
                    </div>
                </div>

                <div class="sm-doc-body">

                    <div class="sm-doc-meta">
                        <div>
                            <p class="sm-detail-label">Bill to</p>
                            <p class="sm-detail-value">{{ $student?->full_name }}</p>
                            <p class="sm-meta">{{ $student?->admission_no }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Grade</p>
                            <p class="sm-detail-value">{{ $student?->section?->schoolClass?->name }} {{ $student?->section?->name }}</p>
                            <p class="sm-meta">Guardian: {{ $student?->guardian_name }} ({{ $student?->guardian_phone }})</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Status</p>
                            <p class="sm-detail-value"><span class="sm-badge {{ $statusBadge }}">{{ $statusLabel }}</span></p>
                            <p class="sm-meta">
                                Due {{ $invoice->due_date?->format('d M Y') ?? 'on receipt' }}
                            </p>
                        </div>
                    </div>

                    <table class="sm-doc-table">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th>Type</th>
                                <th class="sm-num">Amount (KES)</th>
                                @if (! $isVoid)
                                    <th class="no-print" style="width: 90px;"></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($invoice->items as $line)
                                <tr>
                                    <td>{{ $line->description }}</td>
                                    <td>{{ $line->type === 'discount' ? 'Discount' : 'Fee' }}</td>
                                    <td class="sm-num">{{ $line->amount < 0 ? '-' : '' }}{{ Money::format(abs((float) $line->amount), false) }}</td>
                                    @if (! $isVoid)
                                        <td class="no-print">
                                            <form method="POST" action="{{ route('invoices.items.destroy', $line) }}"
                                                  onsubmit="return confirm('Remove this line?')" style="margin: 0;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Remove</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="4" class="sm-meta">No lines on this invoice.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="sm-totals">
                        <div><span>Fees</span><span>{{ Money::format($fees) }}</span></div>
                        @if ($discounts > 0)
                            <div><span>Discounts and bursaries</span><span>-{{ Money::format($discounts) }}</span></div>
                        @endif
                        <div><span>Invoice total</span><span><strong>{{ Money::format($invoice->total) }}</strong></span></div>
                        <div><span>Paid</span><span>{{ Money::format($invoice->paid) }}</span></div>
                        <div class="sm-grand"><span>Balance</span><span>{{ Money::format($invoice->balance) }}</span></div>
                    </div>

                    @if ($previous > 0 && ! $isVoid)
                        <div class="sm-note">
                            Balance brought forward from earlier terms: <strong>{{ Money::format($previous) }}</strong>.
                            Total now owed on the account: <strong>{{ Money::format($previous + $invoice->balance) }}</strong>.
                        </div>
                    @endif
                    @if (! $isVoid && $invoice->balance > 0)
                        @include('fees._mpesa_how', ['student' => $student])
                    @endif
                    @if ($invoice->allocations->isNotEmpty())
                        <p class="sm-detail-label" style="margin-top: 26px;">Payments on this invoice</p>
                        <table class="sm-doc-table">
                            <thead>
                                <tr>
                                    <th>Receipt</th>
                                    <th>Date</th>
                                    <th>Method</th>
                                    <th class="sm-num">Amount (KES)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoice->allocations as $allocation)
                                    @php $payment = $allocation->payment; @endphp
                                    <tr class="{{ $payment?->isVoid() ? 'sm-strike' : '' }}">
                                        <td>
                                            <a href="{{ route('payments.show', $payment) }}" style="color: var(--sm-primary); font-weight: 600;">
                                                {{ $payment?->receipt_number }}
                                            </a>
                                            @if ($payment?->isVoid()) (void) @endif
                                        </td>
                                        <td>{{ $payment?->paid_on?->format('d M Y') }}</td>
                                        <td>{{ $payment?->method_label }}{{ $payment?->reference ? ' · ' . $payment->reference : '' }}</td>
                                        <td class="sm-num">{{ Money::format($allocation->amount, false) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                </div>
            </div>

            {{-- Adjustments --}}
            @if (! $isVoid)
                <div class="sm-grid-split no-print" style="grid-template-columns: 1fr 1fr;">

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Add a Charge</h2>
                                <p>For optional items such as transport or uniform</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('invoices.items.store', $invoice) }}" class="sm-panel-body">
                            @csrf
                            <input type="hidden" name="type" value="fee">

                            <div class="sm-field" style="margin-bottom: 14px;">
                                <label class="sm-label">Fee item</label>
                                <select name="fee_item_id" id="chargeItem" class="sm-input">
                                    <option value="">Custom charge...</option>
                                    @foreach ($feeItems as $item)
                                        @php $suggested = $optional->firstWhere('fee_item_id', $item->id); @endphp
                                        <option value="{{ $item->id }}" data-amount="{{ $suggested?->amount }}">
                                            {{ $item->name }}{{ $suggested ? ' (' . Money::format($suggested->amount, false) . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="sm-field" style="margin-bottom: 14px;">
                                <label class="sm-label">Description (needed for a custom charge)</label>
                                <input type="text" name="description" maxlength="150" class="sm-input" placeholder="e.g. Lost library book">
                            </div>

                            <div class="sm-field" style="margin-bottom: 16px;">
                                <label class="sm-label">Amount (KES) <span>*</span></label>
                                <input type="number" step="0.01" min="0.01" name="amount" id="chargeAmount" required class="sm-input">
                            </div>

                            <button type="submit" class="sm-btn">Add Charge</button>
                        </form>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Apply a Discount</h2>
                                <p>Bursary, sibling discount or waiver</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('invoices.items.store', $invoice) }}" class="sm-panel-body">
                            @csrf
                            <input type="hidden" name="type" value="discount">

                            <div class="sm-field" style="margin-bottom: 14px;">
                                <label class="sm-label">Reason <span>*</span></label>
                                <input type="text" name="description" maxlength="150" required class="sm-input"
                                       placeholder="e.g. Sibling discount, CDF bursary">
                            </div>

                            <div class="sm-field" style="margin-bottom: 16px;">
                                <label class="sm-label">Amount to deduct (KES) <span>*</span></label>
                                <input type="number" step="0.01" min="0.01" name="amount" required class="sm-input">
                                <p class="sm-hint">Cannot reduce the total below what has already been paid.</p>
                            </div>

                            <button type="submit" class="sm-btn">Apply Discount</button>
                        </form>
                    </div>

                </div>

                <script>
                    (function () {
                        var item = document.getElementById('chargeItem');
                        var amount = document.getElementById('chargeAmount');
                        if (!item || !amount) return;

                        item.addEventListener('change', function () {
                            var suggested = item.options[item.selectedIndex].dataset.amount;
                            if (suggested) amount.value = suggested;
                        });
                    })();
                </script>
            @endif

        </div>
    </div>
</x-app-layout>
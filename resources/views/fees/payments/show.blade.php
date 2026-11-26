@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Receipt {{ $payment->receipt_number }}</h1>
                    <p class="sm-subtitle">{{ $payment->student?->full_name }} &middot; {{ Money::format($payment->amount) }}</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('payments.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </a>
                    <a href="{{ route('fees.statement', $payment->student_id) }}" class="sm-btn sm-btn-outline">Statement</a>
                    @if (! $payment->isVoid())
                        <form method="POST" action="{{ route('notify.receipt.resend', $payment) }}">
                            @csrf
                            <button type="submit" class="sm-btn sm-btn-outline">Send to Parent</button>
                        </form>
                    @endif
                    <button type="button" class="sm-btn" onclick="window.print()">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        Print Receipt
                    </button>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-receipt">
                <div class="sm-doc">
                    @if ($payment->isVoid())
                        <div class="sm-watermark">VOID</div>
                    @endif

                    <div class="sm-doc-head">
                        <div>
                            <h2>{{ config('app.name', 'School Management') }}</h2>
                            <p>Official Receipt</p>
                        </div>
                        <div class="sm-doc-title">
                            <h2 style="font-size: 18px;">{{ $payment->receipt_number }}</h2>
                            <p>{{ $payment->paid_on->format('d M Y') }}</p>
                        </div>
                    </div>

                    <div class="sm-doc-body">

                        <div class="sm-doc-meta">
                            <div>
                                <p class="sm-detail-label">Received from</p>
                                <p class="sm-detail-value">{{ $payment->payer_name ?: $payment->student?->guardian_name }}</p>
                                @if ($payment->payer_phone)
                                    <p class="sm-meta">{{ $payment->payer_phone }}</p>
                                @endif
                            </div>
                            <div>
                                <p class="sm-detail-label">On behalf of</p>
                                <p class="sm-detail-value">{{ $payment->student?->full_name }}</p>
                                <p class="sm-meta">
                                    {{ $payment->student?->admission_no }} &middot;
                                    {{ $payment->student?->section?->schoolClass?->name }} {{ $payment->student?->section?->name }}
                                </p>
                            </div>
                            <div>
                                <p class="sm-detail-label">Payment method</p>
                                <p class="sm-detail-value">{{ $payment->method_label }}</p>
                                @if ($payment->reference)
                                    <p class="sm-meta">Ref: {{ $payment->reference }}</p>
                                @endif
                            </div>
                        </div>

                        <table class="sm-doc-table">
                            <thead>
                                <tr>
                                    <th>Applied to invoice</th>
                                    <th>Period</th>
                                    <th class="sm-num">Amount (KES)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($payment->allocations as $allocation)
                                    <tr>
                                        <td>{{ $allocation->invoice?->number }}</td>
                                        <td>Term {{ $allocation->invoice?->term }}, {{ $allocation->invoice?->year }}</td>
                                        <td class="sm-num">{{ Money::format($allocation->amount, false) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="sm-totals">
                            <div class="sm-grand">
                                <span>Amount received</span>
                                <span>{{ Money::format($payment->amount) }}</span>
                            </div>
                            @if (! $payment->isVoid())
                                @if ($payment->unallocated > 0)
                                    <div>
                                        <span>Credit carried forward</span>
                                        <span>{{ Money::format($payment->unallocated) }}</span>
                                    </div>
                                @endif
                                <div>
                                    <span>Account balance remaining</span>
                                    <span>{{ Money::format($balance) }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="sm-words">
                            <p class="sm-detail-label">Amount in words</p>
                            <p class="sm-words-text">{{ Money::words($payment->amount) }}</p>
                        </div>

                        @if ($payment->notes)
                            <p class="sm-meta" style="margin-top: 16px;">Note: {{ $payment->notes }}</p>
                        @endif

                        @if ($payment->isVoid())
                            <div class="sm-note">
                                This receipt was voided on {{ $payment->voided_at?->format('d M Y, H:i') }}
                                by {{ $payment->voider?->name ?? 'an administrator' }}.
                                Reason: {{ $payment->void_reason }}
                            </div>
                        @endif

                        <div class="sm-sign" style="grid-template-columns: repeat(2, 1fr);">
                            <div>Received by: {{ $payment->received_by ? ($payment->receiver?->name ?? '') : 'M-Pesa (automatic)' }}</div>
                            <div>Official stamp</div>
                        </div>

                    </div>
                </div>
            </div>

            @if (! $payment->isVoid())
                <div class="sm-receipt no-print">
                    <form method="POST" action="{{ route('payments.void', $payment) }}" class="sm-panel"
                          onsubmit="return confirm('Void this receipt? The invoice balances will be restored.')">
                        @csrf
                        <div class="sm-panel-head">
                            <div>
                                <h2>Void this payment</h2>
                                <p>Use this to correct a mistake. The receipt stays on record marked VOID.</p>
                            </div>
                        </div>
                        <div class="sm-filters" style="grid-template-columns: 1fr auto;">
                            <input type="text" name="void_reason" maxlength="255" required class="sm-input"
                                   placeholder="Reason, e.g. wrong learner selected">
                            <button type="submit" class="sm-btn sm-btn-outline">Void Payment</button>
                        </div>
                    </form>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
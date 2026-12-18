@php use App\Support\Money; @endphp
<x-app-layout>
    @php [$label, $badge] = $tx->statusMeta(); @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $tx->trans_id }}</h1>
                    <p class="sm-subtitle">{{ Money::format($tx->amount) }} &middot; {{ $tx->trans_time->format('d M Y, H:i') }}</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('mpesa.transactions') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </a>
                    @if ($tx->payment)
                        <a href="{{ route('payments.show', $tx->payment) }}" class="sm-btn">View Receipt</a>
                    @endif
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-steps-2" style="margin-bottom: 24px;">

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Payment Details</h2>
                            <p>As reported by Safaricom</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-detail-grid" style="grid-template-columns: repeat(2, 1fr);">
                            <div><p class="sm-detail-label">Status</p><p class="sm-detail-value"><span class="sm-badge {{ $badge }}">{{ $label }}</span></p></div>
                            <div><p class="sm-detail-label">Amount</p><p class="sm-detail-value">{{ Money::format($tx->amount) }}</p></div>
                            <div><p class="sm-detail-label">Account number entered</p><p class="sm-detail-value">{{ $tx->bill_ref ?: 'Nothing entered' }}</p></div>
                            <div><p class="sm-detail-label">Paid by</p><p class="sm-detail-value">{{ $tx->payer_name ?: 'Not given' }}</p></div>
                            <div><p class="sm-detail-label">Phone</p><p class="sm-detail-value">{{ $tx->msisdn ?: '-' }}</p></div>
                            <div><p class="sm-detail-label">Paybill</p><p class="sm-detail-value">{{ $tx->shortcode ?: '-' }}</p></div>
                            <div><p class="sm-detail-label">Received on our system</p><p class="sm-detail-value">{{ $tx->created_at->format('d M Y, H:i:s') }}</p></div>
                            <div><p class="sm-detail-label">Matched how</p>
                                <p class="sm-detail-value">
                                    {{ match ($tx->match_method) {
                                        'admission_no' => 'Admission number',
                                        'invoice_no' => 'Invoice number',
                                        'manual' => 'By the bursar' . ($tx->resolver ? ' (' . $tx->resolver->name . ')' : ''),
                                        'already_recorded' => 'Already entered by hand',
                                        'stk' => 'Parent paid from the portal',
                                        'stk_ref' => 'Payment prompt reference',
                                        default => '-',
                                    } }}
                                </p>
                            </div>
                        </div>

                        @if ($tx->note)
                            <div class="sm-note">{{ $tx->note }}</div>
                        @endif

                        @if ($tx->student)
                            <p class="sm-detail-label" style="margin: 20px 0 4px;">Learner</p>
                            <p class="sm-detail-value">
                                {{ $tx->student->full_name }}
                                &middot; {{ $tx->student->admission_no }}
                                &middot; {{ $tx->student->section?->schoolClass?->name }} {{ $tx->student->section?->name }}
                            </p>
                            <p style="margin: 8px 0 0;"><a href="{{ route('fees.statement', $tx->student) }}" style="color: var(--sm-primary); font-weight: 600;">Open fee statement</a></p>
                        @endif
                    </div>
                </div>

                <div>
                    @if ($tx->status === 'unmatched')

                        <div class="sm-panel">
                            <div class="sm-panel-head">
                                <div>
                                    <h2>Match to a Learner</h2>
                                    <p>Choose who this payment is for. A receipt is issued straight away.</p>
                                </div>
                            </div>

                            <form method="GET" action="{{ route('mpesa.transactions.show', $tx) }}" class="sm-panel-body" style="padding-bottom: 8px;">
                                <div class="sm-filters" style="grid-template-columns: 1fr auto; padding: 0;">
                                    <input type="text" name="q" value="{{ $q !== '' ? $q : $tx->bill_ref }}"
                                           placeholder="Search by name or admission number..." class="sm-input">
                                    <button type="submit" class="sm-btn sm-btn-outline">Search</button>
                                </div>
                            </form>

                            <div class="sm-table-wrap">
                                <table class="sm-table" style="min-width: 460px;">
                                    <tbody>
                                        @forelse ($candidates as $s)
                                            <tr>
                                                <td>
                                                    <div class="sm-name">{{ $s->full_name }}</div>
                                                    <div class="sm-meta">
                                                        {{ $s->admission_no }} &middot; {{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}
                                                        &middot; owes {{ Money::format($balances[$s->id] ?? 0, false) }}
                                                    </div>
                                                </td>
                                                <td style="width: 110px;">
                                                    <form method="POST" action="{{ route('mpesa.transactions.assign', $tx) }}"
                                                          onsubmit="return confirm('Record {{ Money::format($tx->amount) }} for {{ addslashes($s->full_name) }}?')" style="margin: 0;">
                                                        @csrf
                                                        <input type="hidden" name="student_id" value="{{ $s->id }}">
                                                        <button type="submit" class="sm-btn sm-btn-sm">Apply</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="2">
                                                    <div class="sm-empty" style="padding: 28px 20px;">
                                                        <p>No learners found. Try the learner's name or part of the admission number.</p>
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
                                    <h2>Other Options</h2>
                                    <p>Mistyped account numbers sometimes just need a retry</p>
                                </div>
                            </div>
                            <div class="sm-panel-body">
                                <form method="POST" action="{{ route('mpesa.transactions.retry', $tx) }}" style="margin-bottom: 18px;">
                                    @csrf
                                    <button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Try Automatic Matching Again</button>
                                </form>
                                @if (auth()->user()->hasAnyRole(['admin', 'bursar']))
                                    <a href="{{ route('income.create', ['mpesa' => $tx->id]) }}" class="sm-btn" style="width: 100%; margin-bottom: 18px;">Record as Other Income (donation or hire)</a>
                                @endif
                                <form method="POST" action="{{ route('mpesa.transactions.ignore', $tx) }}"
                                      onsubmit="return confirm('Mark this payment as ignored? No receipt will be issued.')">
                                    @csrf
                                    <div class="sm-field" style="margin-bottom: 12px;">
                                        <label class="sm-label">Ignore this payment, because...</label>
                                        <input type="text" name="note" maxlength="200" required class="sm-input"
                                               placeholder="e.g. Not school money, refunded to the payer">
                                    </div>
                                    <button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Ignore Payment</button>
                                </form>
                            </div>
                        </div>

                    @elseif ($tx->status === 'ignored')

                        <div class="sm-panel">
                            <div class="sm-panel-head">
                                <div>
                                    <h2>Ignored</h2>
                                    <p>No receipt was issued for this payment</p>
                                </div>
                            </div>
                            <div class="sm-panel-body">
                                <form method="POST" action="{{ route('mpesa.transactions.reopen', $tx) }}">
                                    @csrf
                                    <button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Reopen for Matching</button>
                                </form>
                            </div>
                        </div>

                    @else

                        <div class="sm-panel">
                            <div class="sm-panel-head">
                                <div>
                                    <h2>Recorded</h2>
                                    <p>This payment is on the learner's account</p>
                                </div>
                            </div>
                            <div class="sm-panel-body">
                                @if ($tx->payment)
                                    <div class="sm-kv"><span>Receipt</span><span>{{ $tx->payment->receipt_number }}</span></div>
                                    <div class="sm-kv"><span>Applied to invoices</span><span>{{ Money::format($tx->payment->amount - $tx->payment->unallocated, false) }}</span></div>
                                    @if ($tx->payment->unallocated > 0)
                                        <div class="sm-kv"><span>Held as credit</span><span>{{ Money::format($tx->payment->unallocated, false) }}</span></div>
                                    @endif
                                    <a href="{{ route('payments.show', $tx->payment) }}" class="sm-btn" style="width: 100%; margin-top: 14px;">View Receipt</a>
                                @endif
                            </div>
                        </div>

                    @endif
                </div>

            </div>

        </div>
    </div>
</x-app-layout>
@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Pay Fees with M-Pesa</h1>
                    <p class="sm-subtitle">{{ $student->full_name }} &middot; {{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}</p>
                </div>
                <a href="{{ route('portal.fees', $student) }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Fees
                </a>
            </div>

            @include('portal._switcher', ['routeName' => 'portal.pay'])

            @include('fees._alerts')

            <div class="sm-grid-split">

                <form method="POST" action="{{ route('portal.pay.send', $student) }}" class="sm-panel">
                    @csrf

                    <div class="sm-panel-head">
                        <div>
                            <h2>Send a Payment Request</h2>
                            <p>M-Pesa will ask for your PIN on your phone</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-grid-2">

                            <div class="sm-field sm-field-full">
                                <label for="amount" class="sm-label">Amount to pay (KES) <span>*</span></label>
                                <input type="number" id="amount" name="amount" min="{{ $min }}" max="{{ $max }}" step="1"
                                       value="{{ old('amount', $max) }}" required inputmode="numeric"
                                       class="sm-input sm-amount-big @error('amount') sm-input-error @enderror">
                                @error('amount')
                                    <p class="sm-error">{{ $message }}</p>
                                @else
                                    <p class="sm-hint">Between KES {{ number_format($min) }} and KES {{ number_format($max) }}.</p>
                                @enderror
                                <div class="sm-quick">
                                    <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-fill="{{ $max }}">
                                        Pay full balance (KES {{ number_format($max) }})
                                    </button>
                                </div>
                            </div>

                            <div class="sm-field sm-field-full">
                                <label for="phone" class="sm-label">M-Pesa phone number <span>*</span></label>
                                <input type="tel" id="phone" name="phone" value="{{ old('phone', $phone) }}" required
                                       placeholder="e.g. 0712 345 678" autocomplete="tel"
                                       class="sm-input @error('phone') sm-input-error @enderror">
                                @error('phone')
                                    <p class="sm-error">{{ $message }}</p>
                                @else
                                    <p class="sm-hint">The number that will receive the prompt. It does not have to be the same as the number on the school record.</p>
                                @enderror
                            </div>

                        </div>
                    </div>

                    <div class="sm-form-footer">
                        <a href="{{ route('portal.fees', $student) }}" class="sm-btn sm-btn-outline">Cancel</a>
                        <button type="submit" class="sm-btn">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            Send Request to My Phone
                        </button>
                    </div>
                </form>

                <div>
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>What You Owe</h2>
                                <p>Payments settle the oldest invoice first</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            @foreach ($invoices as $invoice)
                                <div class="sm-kv">
                                    <span>{{ $invoice->number }}<br><small>Term {{ $invoice->term }}, {{ $invoice->year }}{{ $invoice->due_date ? ' · due ' . $invoice->due_date->format('d M') : '' }}</small></span>
                                    <span>{{ Money::format($invoice->balance, false) }}</span>
                                </div>
                            @endforeach

                            <div class="sm-totals" style="margin-top: 14px;">
                                <div class="sm-grand"><span>Total owed</span><span>{{ Money::format($owed) }}</span></div>
                            </div>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>How It Works</h2>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            <div class="sm-kv"><span>1.</span><span>Tap Send. A prompt appears on your phone.</span></div>
                            <div class="sm-kv"><span>2.</span><span>Check the amount and enter your M-Pesa PIN.</span></div>
                            <div class="sm-kv"><span>3.</span><span>This page confirms the payment within moments.</span></div>
                            <p class="sm-hint" style="margin-top: 12px;">
                                The account number is filled in for you ({{ $student->admission_no }}). We never see your PIN.
                            </p>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <script>
        document.querySelectorAll('[data-fill]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('amount').value = btn.dataset.fill;
            });
        });
    </script>
</x-app-layout>
@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Record Payment</h1>
                    <p class="sm-subtitle">Record money received for a learner. A receipt is created automatically.</p>
                </div>
                <a href="{{ route('payments.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Payments
                </a>
            </div>

            @include('fees._alerts')

            @if (! $student)

                @include('fees._picker', [
                    'action'   => route('payments.create'),
                    'keep'     => [],
                    'search'   => $search,
                    'students' => $students,
                    'balances' => $balances,
                ])

            @elseif ($invoices->isEmpty())

                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>{{ $student->full_name }} owes nothing</h3>
                        <p>There are no outstanding invoices for this learner.</p>
                        <a href="{{ route('payments.create') }}" class="sm-btn">Choose another learner</a>
                    </div>
                </div>

            @else

                <div class="sm-grid-split">

                    <form method="POST" action="{{ route('payments.store') }}" class="sm-panel">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">

                        <div class="sm-panel-head">
                            <div>
                                <h2>Payment Details</h2>
                                <p>Fields marked with * are required.</p>
                            </div>
                        </div>

                        <div class="sm-panel-body">
                            <div class="sm-grid-2">

                                <div class="sm-field sm-field-full">
                                    <label for="amount" class="sm-label">Amount received (KES) <span>*</span></label>
                                    <input type="number" step="0.01" min="0.01" max="{{ $owed }}" id="amount" name="amount"
                                           value="{{ old('amount') }}" required autofocus
                                           class="sm-input sm-amount-big @error('amount') sm-input-error @enderror">
                                    @error('amount') <p class="sm-error">{{ $message }}</p> @enderror
                                    <div class="sm-quick">
                                        <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-fill="{{ $owed }}">
                                            Pay full balance ({{ Money::format($owed, false) }})
                                        </button>
                                    </div>
                                </div>

                                <div class="sm-field">
                                    <label for="method" class="sm-label">Method <span>*</span></label>
                                    <select id="method" name="method" required class="sm-input @error('method') sm-input-error @enderror">
                                        @foreach (\App\Models\Payment::METHODS as $value => $label)
                                            <option value="{{ $value }}" @selected(old('method', 'mpesa') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('method') <p class="sm-error">{{ $message }}</p> @enderror
                                </div>

                                <div class="sm-field">
                                    <label for="paid_on" class="sm-label">Date received <span>*</span></label>
                                    <input type="date" id="paid_on" name="paid_on" value="{{ old('paid_on', today()->format('Y-m-d')) }}"
                                           max="{{ today()->format('Y-m-d') }}" required
                                           class="sm-input @error('paid_on') sm-input-error @enderror">
                                    @error('paid_on') <p class="sm-error">{{ $message }}</p> @enderror
                                </div>

                                <div class="sm-field sm-field-full">
                                    <label for="reference" class="sm-label"><span id="refLabel">M-Pesa transaction code</span> <span id="refStar">*</span></label>
                                    <input type="text" id="reference" name="reference" value="{{ old('reference') }}" maxlength="50"
                                           autocomplete="off" placeholder="e.g. QGH7K2L9MN"
                                           class="sm-input @error('reference') sm-input-error @enderror" style="text-transform: uppercase;">
                                    @error('reference')
                                        <p class="sm-error">{{ $message }}</p>
                                    @else
                                        <p class="sm-hint" id="refHint">10 letters and digits from the M-Pesa confirmation message. A code can only be used once.</p>
                                    @enderror
                                </div>

                                <div class="sm-field">
                                    <label for="payer_name" class="sm-label">Paid by</label>
                                    <input type="text" id="payer_name" name="payer_name" maxlength="100"
                                           value="{{ old('payer_name', $student->guardian_name) }}" class="sm-input">
                                </div>

                                <div class="sm-field">
                                    <label for="payer_phone" class="sm-label">Payer's phone</label>
                                    <input type="tel" id="payer_phone" name="payer_phone" maxlength="20"
                                           value="{{ old('payer_phone', $student->guardian_phone) }}" class="sm-input">
                                </div>

                                <div class="sm-field sm-field-full">
                                    <label for="invoice_id" class="sm-label">Apply to</label>
                                    <select id="invoice_id" name="invoice_id" class="sm-input">
                                        <option value="">Oldest invoice first (recommended)</option>
                                        @foreach ($invoices as $invoice)
                                            <option value="{{ $invoice->id }}" data-balance="{{ $invoice->balance }}"
                                                    @selected((int) old('invoice_id') === $invoice->id)>
                                                {{ $invoice->number }} &middot; Term {{ $invoice->term }}, {{ $invoice->year }}
                                                &middot; balance {{ Money::format($invoice->balance, false) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="sm-hint">Leave on automatic and a larger payment settles older terms first, then moves on to the next.</p>
                                </div>

                                <div class="sm-field sm-field-full">
                                    <label for="notes" class="sm-label">Notes</label>
                                    <input type="text" id="notes" name="notes" maxlength="500" value="{{ old('notes') }}"
                                           placeholder="Optional" class="sm-input">
                                </div>

                            </div>
                        </div>

                        <div class="sm-form-footer">
                            <a href="{{ route('payments.create') }}" class="sm-btn sm-btn-outline">Change learner</a>
                            <button type="submit" class="sm-btn">
                                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                Save and Issue Receipt
                            </button>
                        </div>
                    </form>

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>{{ $student->full_name }}</h2>
                                <p>
                                    {{ $student->admission_no }} &middot;
                                    {{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}
                                </p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            <p class="sm-detail-label">Outstanding invoices</p>

                            @foreach ($invoices as $invoice)
                                @php [$label, $badge] = $invoice->statusMeta(); @endphp
                                <div style="display: flex; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px solid #edf1f5;">
                                    <div>
                                        <div class="sm-name">{{ $invoice->number }}</div>
                                        <div class="sm-meta">
                                            Term {{ $invoice->term }}, {{ $invoice->year }}
                                            @if ($invoice->due_date) &middot; due {{ $invoice->due_date->format('d M Y') }} @endif
                                        </div>
                                        <span class="sm-badge {{ $badge }}" style="margin-top: 6px;">{{ $label }}</span>
                                    </div>
                                    <div style="text-align: right;">
                                        <div class="sm-name">{{ Money::format($invoice->balance) }}</div>
                                        <div class="sm-meta">of {{ Money::format($invoice->total, false) }}</div>
                                    </div>
                                </div>
                            @endforeach

                            <div class="sm-totals" style="margin-top: 14px;">
                                <div class="sm-grand">
                                    <span>Total owed</span>
                                    <span>{{ Money::format($owed) }}</span>
                                </div>
                            </div>

                            <div class="sm-note" id="afterNote" style="display: none;"></div>
                        </div>
                    </div>

                </div>

                <script>
                    (function () {
                        var owed = {{ $owed }};
                        var amount = document.getElementById('amount');
                        var method = document.getElementById('method');
                        var reference = document.getElementById('reference');
                        var invoice = document.getElementById('invoice_id');
                        var note = document.getElementById('afterNote');

                        function fmt(n) {
                            return n.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        }

                        document.querySelectorAll('[data-fill]').forEach(function (btn) {
                            btn.addEventListener('click', function () {
                                amount.value = invoice.value ? invoice.options[invoice.selectedIndex].dataset.balance : btn.dataset.fill;
                                update();
                            });
                        });

                        function update() {
                            var value = parseFloat(amount.value) || 0;
                            var cap = invoice.value ? parseFloat(invoice.options[invoice.selectedIndex].dataset.balance) : owed;

                            if (value <= 0) { note.style.display = 'none'; return; }

                            note.style.display = 'block';
                            note.textContent = value > cap + 0.0001
                                ? 'This is more than the balance of ' + fmt(cap) + '. Reduce the amount.'
                                : 'Balance after this payment: KES ' + fmt(owed - value);
                        }

                        function methodChanged() {
                            var needs = ['mpesa', 'bank', 'cheque'].indexOf(method.value) !== -1;
                            var labels = {
                                mpesa: ['M-Pesa transaction code', 'e.g. QGH7K2L9MN', '10 letters and digits from the M-Pesa confirmation message. A code can only be used once.'],
                                bank: ['Bank slip / reference number', 'Slip or transfer number', 'The reference printed on the bank slip or transfer.'],
                                cheque: ['Cheque number', 'Cheque number', 'The number printed on the cheque.'],
                                cash: ['Reference (optional)', 'Optional', ''],
                                other: ['Reference (optional)', 'Optional', '']
                            };
                            var pick = labels[method.value];

                            document.getElementById('refLabel').textContent = pick[0];
                            document.getElementById('refStar').style.display = needs ? '' : 'none';
                            reference.placeholder = pick[1];
                            reference.required = needs;

                            var hint = document.getElementById('refHint');
                            if (hint) hint.textContent = pick[2];
                        }

                        reference.addEventListener('input', function () { reference.value = reference.value.toUpperCase(); });
                        amount.addEventListener('input', update);
                        invoice.addEventListener('change', update);
                        method.addEventListener('change', methodChanged);
                        methodChanged();
                        update();
                    })();
                </script>

            @endif

        </div>
    </div>
</x-app-layout>
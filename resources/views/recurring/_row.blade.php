@php
    use App\Support\Money;
    $t = $o->template;
    $isExpense = $t->isExpense();
    $mine = (int) session('confirm_for') === $o->id;
    $v = fn ($key, $default = null) => $mine ? old($key, $default) : $default;
    $days = today()->diffInDays($o->due_date, false);
    $late = $o->due_date->lt(today());
    $defaultDate = ($o->due_date->gt(today()) ? today() : $o->due_date)->format('Y-m-d');
    $payNow = (bool) $v($isExpense ? 'pay_now' : 'receive_now', false);
@endphp

<div class="sm-panel" id="occ-{{ $o->id }}">
    <div class="sm-panel-head">
        <div class="sm-panel-head-row">
            <div>
                <h2>{{ $t->name }}: {{ $o->period_label }}</h2>
                <p>{{ $isExpense ? 'Pay' : 'Receive from' }} {{ $t->holder() }} · due {{ $o->due_date->format('D j M Y') }}
                    @if ($late) · <strong>{{ abs((int) $days) }} {{ abs((int) $days) === 1 ? 'day' : 'days' }} overdue</strong> @elseif ($days === 0) · today @else · in {{ (int) $days }} {{ (int) $days === 1 ? 'day' : 'days' }} @endif
                    · {{ $isExpense ? ($t->category?->name) : ($t->source?->name . ($t->facility ? ', ' . $t->facility : '')) }}</p>
            </div>
            <span class="sm-badge sm-badge-light" style="margin-top: 0;">{{ $t->amount_mode === 'variable' ? 'Estimate ' : '' }}{{ Money::format($o->amount) }}</span>
        </div>
    </div>

    @if ($canManage)
        <form method="POST" enctype="multipart/form-data" action="{{ route('recurring.confirm', $o) }}">
            @csrf
            <div class="sm-panel-body">
                <div class="sm-form-grid">
                    <div class="sm-field">
                        <label class="sm-label">{{ $t->amount_mode === 'variable' ? 'Actual amount on the bill (KES)' : 'Amount (KES)' }} <span>*</span></label>
                        <input type="number" name="amount" required min="0.01" step="0.01" value="{{ $v('amount', $t->amount_mode === 'variable' ? '' : $o->amount) }}"
                               placeholder="{{ $t->amount_mode === 'variable' ? 'About ' . number_format($o->amount) : '' }}" class="sm-input sm-amount-big">
                    </div>
                    <div class="sm-field">
                        <label class="sm-label">{{ $isExpense ? 'Date of the expense' : 'Date' }}</label>
                        <input type="date" name="{{ $isExpense ? 'expense_date' : 'income_date' }}" {{ $isExpense ? 'max=' . today()->format('Y-m-d') : '' }} value="{{ $v($isExpense ? 'expense_date' : 'income_date', $isExpense ? $defaultDate : $o->due_date->format('Y-m-d')) }}" class="sm-input">
                    </div>
                    <div class="sm-field sm-field-wide">
                        <label class="sm-label">Description</label>
                        <input type="text" name="description" maxlength="255" value="{{ $v('description', \App\Support\Recurring::title($t, $o)) }}" class="sm-input">
                    </div>
                    <div class="sm-field sm-field-wide">
                        <label class="sm-label">{{ $isExpense ? 'Bill or receipt' : 'Agreement or document' }} (optional photo or PDF)</label>
                        <input type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,image/*,application/pdf" class="sm-input" style="height: auto; padding: 9px 12px;">
                    </div>
                </div>

                <label class="sm-check" style="margin-top: 12px;">
                    <input type="checkbox" name="{{ $isExpense ? 'pay_now' : 'receive_now' }}" value="1" class="js-pay" data-box="pay-{{ $o->id }}" @checked($payNow)>
                    {{ $isExpense ? 'Already paid' : 'The money has already arrived' }}
                </label>

                <div id="pay-{{ $o->id }}" style="display: none; margin-top: 12px;">
                    <div class="sm-form-grid">
                        <div class="sm-field"><label class="sm-label">{{ $isExpense ? 'Paid by' : 'Received by' }}</label>
                            <select name="method" class="sm-input"><option value="">Choose</option>@foreach ($methods as $k => $l)<option value="{{ $k }}" @selected($v('method', $t->default_method) === $k)>{{ $l }}</option>@endforeach</select></div>
                        <div class="sm-field"><label class="sm-label">Date</label>
                            <input type="date" name="{{ $isExpense ? 'paid_on' : 'received_on' }}" max="{{ today()->format('Y-m-d') }}" value="{{ $v($isExpense ? 'paid_on' : 'received_on', today()->format('Y-m-d')) }}" class="sm-input"></div>
                        <div class="sm-field"><label class="sm-label">Reference</label>
                            <input type="text" name="reference" maxlength="40" value="{{ $v('reference') }}" placeholder="M-Pesa code or cheque no." class="sm-input"></div>
                    </div>
                </div>

                @if ($mine && session('confirm_kind'))
                    <label class="sm-check" style="margin-top: 12px;"><input type="checkbox" name="{{ session('confirm_kind') === 'conflict' ? 'confirm_conflict' : 'confirm_duplicate' }}" value="1"> {{ session('confirm_kind') === 'conflict' ? 'Book it anyway' : 'Record it anyway' }}</label>
                @endif
            </div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Confirm</button></div>
        </form>

        <form method="POST" action="{{ route('recurring.skip', $o) }}" class="no-print" style="padding: 0 24px 20px; display: flex; gap: 8px;" onsubmit="return confirm('Skip this item?')">
            @csrf
            <input type="text" name="reason" required maxlength="200" list="skipReasons" placeholder="Skip it: why? (e.g. already recorded)" class="sm-input" style="height: 38px;">
            <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Skip</button>
        </form>
    @endif
</div>
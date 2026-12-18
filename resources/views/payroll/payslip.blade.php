@php
    use App\Support\Money;
    $emp = config('payroll.employer_name');
    $total = $slip->gross_pay + $slip->reimbursements;
    $due = $slip->nssf_employee + $slip->shif + $slip->ahl_employee + $slip->paye + $slip->pension + $slip->other_deductions + $slip->advance_recovery;
@endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">

        <div class="sm-header no-print">
            <div><h1 class="sm-title">Payslip: {{ $run->label() }}</h1><p class="sm-subtitle">{{ $slip->employee_name }} · <span class="sm-badge {{ $run->statusMeta()[1] }}">{{ $run->statusMeta()[0] }}</span></p></div>
            <div class="sm-header-actions">
                <a href="{{ $mine ? route('payslips.mine') : route('payroll.show', $run) }}" class="sm-btn sm-btn-outline">Back</a>
                <button type="button" class="sm-btn" onclick="window.print()">Print</button>
            </div>
        </div>

        @include('fees._alerts')

        @if ($canAdjust)
            <div class="sm-panel no-print">
                <div class="sm-panel-head"><div><h2>Adjust This Payslip</h2><p>One-off items for this month only. The payslip recalculates straight away.</p></div></div>
                <div class="sm-panel-body">
                    <form method="POST" action="{{ route('payslips.adjust', $slip) }}" style="display: grid; grid-template-columns: 1.2fr 2fr 1fr auto; gap: 8px;">
                        @csrf
                        <select name="type" class="sm-input"><option value="earning">Taxable earning (overtime, bonus)</option><option value="reimbursement">Reimbursement (not taxed)</option><option value="deduction">Deduction (unpaid leave, fine)</option></select>
                        <input type="text" name="label" required maxlength="150" placeholder="Description" class="sm-input">
                        <input type="number" name="amount" required min="0.01" step="0.01" placeholder="KES" class="sm-input">
                        <button type="submit" class="sm-btn">Add</button>
                    </form>
                    <form method="POST" action="{{ route('payslips.days', $slip) }}" style="margin-top: 12px; display: flex; gap: 8px; align-items: center;">
                        @csrf @method('PUT')
                        <label class="sm-label" style="margin: 0;">Days worked (of {{ $slip->days_in_month }})</label>
                        <input type="number" name="days" min="0" max="31" value="{{ $slip->days_override }}" placeholder="{{ $slip->days_worked }}" class="sm-input" style="width: 100px;">
                        <button type="submit" class="sm-btn sm-btn-outline">Set</button><span class="sm-hint">Leave empty for the automatic count.</span>
                    </form>
                </div>
            </div>
        @endif

        <div class="sm-doc">
            <div class="sm-doc-head">
                <div><h2>{{ $emp }}</h2><p>Payslip for {{ $run->label() }}{{ config('payroll.employer_pin') ? ' · Employer PIN ' . config('payroll.employer_pin') : '' }}</p></div>
                <div class="sm-doc-title"><h2 style="font-size: 16px;">{{ $slip->employee_name }}</h2><p>{{ $slip->staff_no ? 'Staff no ' . $slip->staff_no : '' }}</p></div>
            </div>
            <div class="sm-doc-body">
                <div class="sm-doc-meta" style="grid-template-columns: repeat(3, 1fr);">
                    <div><p class="sm-detail-label">Job title</p><p class="sm-detail-value">{{ $slip->job_title ?: '-' }}</p></div>
                    <div><p class="sm-detail-label">KRA PIN</p><p class="sm-detail-value">{{ $employee->kra_pin ?: '-' }}</p></div>
                    <div><p class="sm-detail-label">Days paid</p><p class="sm-detail-value">{{ $slip->days_worked }} of {{ $slip->days_in_month }}</p></div>
                    <div><p class="sm-detail-label">NSSF no</p><p class="sm-detail-value">{{ $employee->nssf_no ?: '-' }}</p></div>
                    <div><p class="sm-detail-label">SHA no</p><p class="sm-detail-value">{{ $employee->sha_no ?: '-' }}</p></div>
                    <div><p class="sm-detail-label">Paid by</p><p class="sm-detail-value">{{ ucfirst($employee->pay_method) }}</p></div>
                </div>

                <div class="sm-steps-2" style="margin-top: 20px; gap: 18px;">
                    <div>
                        <p class="sm-detail-label" style="margin-bottom: 6px;">Earnings</p>
                        <div class="sm-kv"><span>Basic pay</span><span>{{ Money::format($slip->basic_pay, false) }}</span></div>
                        @foreach ($earnings as $l)
                            <div class="sm-kv"><span>{{ $l->label }}{{ $l->taxable ? '' : ' (not taxed)' }}{{ $l->source === 'adjustment' ? ' *' : '' }}
                                @if ($canAdjust && $l->source === 'adjustment')<form method="POST" action="{{ route('payslips.adjust.remove', [$slip, $l]) }}" style="display: inline;" class="no-print">@csrf @method('DELETE')<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline" style="margin-left: 6px;">Remove</button></form>@endif</span><span>{{ Money::format($l->amount, false) }}</span></div>
                        @endforeach
                        <div class="sm-kv"><span><strong>Total earnings</strong></span><span><strong>{{ Money::format($total, false) }}</strong></span></div>
                        <div class="sm-kv"><span>Gross pay (taxable and statutory base)</span><span>{{ Money::format($slip->gross_pay, false) }}</span></div>
                    </div>
                    <div>
                        <p class="sm-detail-label" style="margin-bottom: 6px;">Deductions</p>
                        <div class="sm-kv"><span>PAYE</span><span>{{ Money::format($slip->paye, false) }}</span></div>
                        <div class="sm-kv"><span>NSSF (Tier I {{ Money::format($slip->nssf_tier1, false) }}, Tier II {{ Money::format($slip->nssf_tier2, false) }})</span><span>{{ Money::format($slip->nssf_employee, false) }}</span></div>
                        <div class="sm-kv"><span>SHIF</span><span>{{ Money::format($slip->shif, false) }}</span></div>
                        <div class="sm-kv"><span>Affordable Housing Levy</span><span>{{ Money::format($slip->ahl_employee, false) }}</span></div>
                        @foreach ($deductions as $l)
                            <div class="sm-kv"><span>{{ $l->label }}{{ $l->source === 'adjustment' ? ' *' : '' }}
                                @if ($canAdjust && $l->source === 'adjustment')<form method="POST" action="{{ route('payslips.adjust.remove', [$slip, $l]) }}" style="display: inline;" class="no-print">@csrf @method('DELETE')<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline" style="margin-left: 6px;">Remove</button></form>@endif</span><span>{{ Money::format($l->amount, false) }}</span></div>
                        @endforeach
                        <div class="sm-kv"><span><strong>Total deductions</strong></span><span><strong>{{ Money::format($due, false) }}</strong></span></div>
                    </div>
                </div>

                <div class="sm-totals" style="margin-top: 18px;"><div><span>Net pay (KES)</span><span>{{ Money::format($slip->net_pay, false) }}</span></div></div>
                <div class="sm-words"><p class="sm-detail-label">Net pay in words</p><p class="sm-words-text">{{ Money::words(max(0, $slip->net_pay)) }}</p></div>

                <p class="sm-detail-label" style="margin: 20px 0 6px;">How PAYE was worked out</p>
                <div class="sm-kv"><span>Gross pay</span><span>{{ Money::format($slip->gross_pay, false) }}</span></div>
                <div class="sm-kv"><span>Less: NSSF, pension, SHIF, Housing Levy and other allowable deductions</span><span>{{ Money::format($slip->allowable_deductions, false) }}</span></div>
                <div class="sm-kv"><span>Taxable pay</span><span>{{ Money::format($slip->taxable_pay, false) }}</span></div>
                @if ($slip->chargeable_pay != $slip->taxable_pay)<div class="sm-kv"><span>After exempt amount</span><span>{{ Money::format($slip->chargeable_pay, false) }}</span></div>@endif
                <div class="sm-kv"><span>Tax before relief</span><span>{{ Money::format($slip->tax_before_relief, false) }}</span></div>
                <div class="sm-kv"><span>Less: personal relief</span><span>{{ Money::format($slip->personal_relief, false) }}</span></div>
                @if ($slip->insurance_relief > 0)<div class="sm-kv"><span>Less: insurance relief</span><span>{{ Money::format($slip->insurance_relief, false) }}</span></div>@endif
                <div class="sm-kv"><span><strong>PAYE</strong></span><span><strong>{{ Money::format($slip->paye, false) }}</strong></span></div>

                <p class="sm-detail-label" style="margin: 18px 0 6px;">Employer contributions (not deducted from you)</p>
                <div class="sm-kv"><span>NSSF</span><span>{{ Money::format($slip->nssf_employer, false) }}</span></div>
                <div class="sm-kv"><span>Affordable Housing Levy</span><span>{{ Money::format($slip->ahl_employer, false) }}</span></div>
                @if ($slip->advance_recovery > 0)<p class="sm-meta" style="margin-top: 12px;">An item marked * is a one-off adjustment for this month.</p>@endif
            </div>
        </div>
    </div></div>
</x-app-layout>
@php use App\Support\Money; [$label, $badge] = $run->statusMeta(); @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">

        <div class="sm-header">
            <div><h1 class="sm-title">Payroll: {{ $run->label() }}</h1>
                <p class="sm-subtitle"><span class="sm-badge {{ $badge }}">{{ $label }}</span> &nbsp;{{ $run->employees }} employees · prepared by {{ $run->preparer?->name }}{{ $run->approver ? ' · approved by ' . $run->approver->name : '' }} · rates: {{ $run->rateSet?->name }}</p></div>
            <a href="{{ route('payroll.index') }}" class="sm-btn sm-btn-outline">All Payrolls</a>
        </div>

        @include('payroll._nav')
        @include('fees._alerts')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Gross Pay (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($run->gross, false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">PAYE (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($run->paye, false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Net Pay to Staff (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($run->net_pay, false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Total Cost to School (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($run->employer_cost, false) }}</p></div></div>
        </div>

        @if ($run->review_note && $run->status === 'draft')<div class="sm-alert"><div><strong>Returned:</strong> {{ $run->review_note }}</div></div>@endif

        @foreach ($checks as $c)
            <div class="sm-alert" style="{{ $c['level'] === 'info' ? 'opacity: .85;' : '' }}"><div><strong>{{ ['fail' => 'Fix:', 'warn' => 'Check:', 'info' => 'Note:'][$c['level']] }}</strong> {{ $c['text'] }}</div></div>
        @endforeach

        {{-- Actions --}}
        @if ($run->status === 'draft' && $canManage)
            <div class="sm-panel no-print"><div class="sm-panel-body" style="display: flex; gap: 12px; flex-wrap: wrap;">
                <form method="POST" action="{{ route('payroll.recalc', $run) }}">@csrf<button type="submit" class="sm-btn sm-btn-outline">Recalculate</button></form>
                <form method="POST" action="{{ route('payroll.submit', $run) }}" onsubmit="return confirm('Submit this payroll to the headteacher for approval?')">@csrf<button type="submit" class="sm-btn">Submit for Approval</button></form>
                <p class="sm-hint" style="margin: 0; align-self: center;">Open a payslip to add an adjustment (overtime, bonus, unpaid leave) or change days worked, then recalculate.</p>
            </div></div>
        @endif

        @if ($run->status === 'submitted')
            @if ($canApprove)
                <form method="POST" action="{{ route('payroll.approve', $run) }}" class="sm-panel no-print">@csrf
                    <div class="sm-panel-head"><div><h2>Approve This Payroll?</h2><p>Approving adds the salary and statutory payments to Expenses and locks the figures</p></div></div>
                    <div class="sm-panel-body"><div class="sm-field"><label class="sm-label">Comment (needed if you return it)</label><input type="text" name="note" maxlength="300" class="sm-input @error('note') sm-input-error @enderror">@error('note') <p class="sm-error">{{ $message }}</p> @enderror</div></div>
                    <div class="sm-form-footer"><button type="submit" formaction="{{ route('payroll.reject', $run) }}" class="sm-btn sm-btn-outline">Return to Bursar</button><button type="submit" class="sm-btn" onclick="return confirm('Approve this payroll?')">Approve</button></div>
                </form>
            @endif
            @if ($canManage)
                <form method="POST" action="{{ route('payroll.reopen', $run) }}" class="no-print" style="margin-bottom: 20px; display: flex; gap: 8px;">@csrf
                    <input type="text" name="reason" required maxlength="300" placeholder="Reason for taking it back to a draft" class="sm-input"><button type="submit" class="sm-btn sm-btn-outline">Recall to Draft</button></form>
            @endif
        @endif

        @if ($run->status === 'approved' && $canManage)
            <form method="POST" action="{{ route('payroll.pay', $run) }}" class="sm-panel no-print">@csrf
                <div class="sm-panel-head"><div><h2>Mark Salaries Paid</h2><p>Record how the net salaries of {{ Money::format($run->net_pay) }} were paid. This pays the "Net salaries" expense and releases the payslips to staff.</p></div></div>
                <div class="sm-panel-body"><div class="sm-form-grid">
                    <div class="sm-field"><label class="sm-label">Paid by</label><select name="method" class="sm-input">@foreach ($methods as $k => $l)<option value="{{ $k }}" @selected($k === 'bank')>{{ $l }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Date paid</label><input type="date" name="paid_on" required max="{{ today()->format('Y-m-d') }}" value="{{ today()->format('Y-m-d') }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Reference</label><input type="text" name="reference" maxlength="40" placeholder="Bulk payment reference" class="sm-input"></div>
                </div></div>
                <div class="sm-form-footer"><button type="submit" class="sm-btn" onclick="return confirm('Mark all salaries as paid?')">Mark Paid</button></div>
            </form>
        @endif

        @if ($run->status === 'approved' && $isAdmin)
            <form method="POST" action="{{ route('payroll.reopen', $run) }}" class="no-print" style="margin-bottom: 20px; display: flex; gap: 8px;" onsubmit="return confirm('Reopen this payroll? Its expenses are voided.')">@csrf
                <input type="text" name="reason" required maxlength="300" placeholder="Administrator: reason for reopening an approved payroll" class="sm-input"><button type="submit" class="sm-btn sm-btn-outline">Reopen</button></form>
        @endif

        {{-- Payslips --}}
        <div class="sm-panel">
            <div class="sm-panel-head"><div><h2>Payslips</h2><p>Open one to see the full calculation</p></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 1000px;">
                <thead><tr><th>Employee</th><th>Days</th><th class="sm-num">Gross</th><th class="sm-num">NSSF</th><th class="sm-num">SHIF</th><th class="sm-num">Housing levy</th><th class="sm-num">PAYE</th><th class="sm-num">Other</th><th class="sm-num">Net pay</th><th></th></tr></thead>
                <tbody>
                    @foreach ($slips as $s)
                        <tr>
                            <td><a href="{{ route('payslips.show', $s) }}" class="sm-name" style="text-decoration: none;">{{ $s->employee_name }}</a><div class="sm-meta">{{ $s->job_title }}</div></td>
                            <td>{{ $s->days_worked }}/{{ $s->days_in_month }}</td>
                            <td class="sm-num">{{ Money::format($s->gross_pay, false) }}</td><td class="sm-num">{{ Money::format($s->nssf_employee, false) }}</td>
                            <td class="sm-num">{{ Money::format($s->shif, false) }}</td><td class="sm-num">{{ Money::format($s->ahl_employee, false) }}</td><td class="sm-num">{{ Money::format($s->paye, false) }}</td>
                            <td class="sm-num">{{ Money::format($s->pension + $s->other_deductions + $s->advance_recovery - $s->reimbursements, false) }}</td>
                            <td class="sm-num sm-total {{ $s->net_pay < 0 ? 'sm-over' : '' }}">{{ Money::format($s->net_pay, false) }}</td>
                            <td><a href="{{ route('payslips.show', $s) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                        </tr>
                    @endforeach
                    <tr class="sm-grand-row"><td>Total</td><td></td><td class="sm-num">{{ Money::format($run->gross, false) }}</td><td class="sm-num">{{ Money::format($run->nssf_employee, false) }}</td><td class="sm-num">{{ Money::format($run->shif, false) }}</td><td class="sm-num">{{ Money::format($run->ahl_employee, false) }}</td><td class="sm-num">{{ Money::format($run->paye, false) }}</td><td class="sm-num">{{ Money::format($run->pension + $run->other_deductions + $run->advance_recovery - $run->reimbursements, false) }}</td><td class="sm-num">{{ Money::format($run->net_pay, false) }}</td><td></td></tr>
                </tbody></table></div>
        </div>

        {{-- What the school owes the authorities --}}
        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;">
                <div class="sm-panel-head"><div><h2>Employer Costs</h2><p>On top of gross pay, not deducted from staff</p></div></div>
                <div class="sm-panel-body">
                    <div class="sm-kv"><span>Employer NSSF</span><span>{{ Money::format($run->nssf_employer) }}</span></div>
                    <div class="sm-kv"><span>Employer Housing Levy</span><span>{{ Money::format($run->ahl_employer) }}</span></div>
                    <div class="sm-kv"><span>NITA levy</span><span>{{ Money::format($run->nita) }}</span></div>
                    <div class="sm-kv"><span><strong>Total cost to the school</strong></span><span><strong>{{ Money::format($run->employer_cost) }}</strong></span></div>
                    <p class="sm-hint" style="margin-top: 10px;">Rates: {{ $run->rateSet?->name }}, from {{ $run->rateSet?->effective_from?->format('d M Y') }}.</p>
                </div>
            </div>

            <div class="sm-panel" style="margin-bottom: 0;">
                <div class="sm-panel-head"><div><h2>Payments in Expenses</h2><p>{{ $expenses->isEmpty() ? 'Created when the payroll is approved' : 'Statutory payments are paid from the Expenses page by their due dates' }}</p></div></div>
                <div class="sm-panel-body">
                    @forelse ($expenses as $e)
                        @php [$l, $b] = $e->statusMeta(); @endphp
                        <div class="sm-kv"><span><a href="{{ route('expenses.show', $e) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $e->payee }}</a><br><small>{{ $e->notes }}</small></span><span>{{ Money::format($e->amount) }}<br><span class="sm-badge {{ $b }}">{{ $l }}</span></span></div>
                    @empty
                        <p class="sm-meta" style="margin: 0;">Nothing yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        @if ($canManage)
            <div class="sm-panel no-print"><div class="sm-panel-head"><div><h2>Schedules</h2><p>Download for filing and payment. Check the layout against the authority's current template before uploading.</p></div></div>
                <div class="sm-panel-body" style="display: flex; gap: 8px; flex-wrap: wrap;">@foreach ($types as $k => $l)<a href="{{ route('payroll.schedule', [$run, $k]) }}" class="sm-btn sm-btn-sm sm-btn-outline">{{ $l }}</a>@endforeach</div></div>
        @endif

    </div></div>
</x-app-layout>
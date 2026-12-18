@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">

        <div class="sm-header">
            <div><h1 class="sm-title">{{ $employee->name }}</h1><p class="sm-subtitle"><span class="sm-badge {{ $employee->status === 'active' ? 'sm-badge-graduated' : 'sm-badge-suspended' }}">{{ $employee->status === 'active' ? 'Active' : 'Left' }}</span> &nbsp;{{ $employee->job_title }} {{ $employee->staff_no ? '· ' . $employee->staff_no : '' }}</p></div>
            <div class="sm-header-actions">
                <a href="{{ route('employees.index') }}" class="sm-btn sm-btn-outline">All Employees</a>
                <a href="{{ route('employees.annual', $employee) }}" class="sm-btn sm-btn-outline">Annual Summary</a>
                <a href="{{ route('employees.edit', $employee) }}" class="sm-btn">Edit</a>
            </div>
        </div>

        @include('payroll._nav')
        @include('fees._alerts')

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div>
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Pay</h2></div></div><div class="sm-panel-body">
                    <div class="sm-kv"><span>Basic salary</span><span>{{ Money::format($employee->basic_salary) }}</span></div>
                    @foreach ($employee->payItems as $link)<div class="sm-kv"><span>{{ $link->item?->name }}</span><span>{{ Money::format($link->amount) }}</span></div>@endforeach
                    <div class="sm-kv"><span>Paid by</span><span>{{ ucfirst($employee->pay_method) }}{{ $employee->bank_name ? ', ' . $employee->bank_name : '' }}</span></div>
                    @if ($employee->pension > 0)<div class="sm-kv"><span>Pension contribution</span><span>{{ Money::format($employee->pension) }}</span></div>@endif
                    @if ($employee->insurance_premium > 0)<div class="sm-kv"><span>Insurance premium</span><span>{{ Money::format($employee->insurance_premium) }}</span></div>@endif
                    @if ($employee->disability_exempt)<div class="sm-kv"><span>Disability exemption</span><span>Yes</span></div>@endif
                </div></div>

                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Employment</h2></div></div><div class="sm-panel-body">
                    <div class="sm-kv"><span>Started</span><span>{{ $employee->start_date?->format('d M Y') ?? '-' }}</span></div>
                    <div class="sm-kv"><span>Last day</span><span>{{ $employee->end_date?->format('d M Y') ?? '-' }}</span></div>
                    <div class="sm-kv"><span>KRA PIN</span><span>{{ $employee->kra_pin ?: '-' }}</span></div>
                    <div class="sm-kv"><span>NSSF no</span><span>{{ $employee->nssf_no ?: '-' }}</span></div>
                    <div class="sm-kv"><span>SHA no</span><span>{{ $employee->sha_no ?: '-' }}</span></div>
                    <div class="sm-kv"><span>Login</span><span>{{ $employee->user?->email ?? 'None' }}</span></div>
                    @if ($employee->status === 'active')
                        <form method="POST" action="{{ route('employees.leave', $employee) }}" style="margin-top: 14px; display: flex; gap: 8px;" onsubmit="return confirm('Record this as their last day?')">
                            @csrf<input type="date" name="end_date" required class="sm-input"><button type="submit" class="sm-btn sm-btn-outline">Record Last Day</button></form>
                    @else
                        <form method="POST" action="{{ route('employees.rejoin', $employee) }}" style="margin-top: 14px;">@csrf<button type="submit" class="sm-btn sm-btn-outline">Make Active Again</button></form>
                    @endif
                </div></div>
            </div>

            <div>
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Salary Advances</h2><p>Paid now, recovered from later salaries</p></div></div><div class="sm-panel-body">
                    @forelse ($employee->advances as $a)
                        <div class="sm-kv"><span>{{ $a->issued_on->format('d M Y') }}: {{ Money::format($a->amount) }}<br><small>{{ $a->status }} · recovering {{ Money::format($a->installment) }} a month</small></span>
                            <span>{{ Money::format($a->balance) }} left
                                @if ($a->status === 'active' && round($a->balance, 2) === round($a->amount, 2))<form method="POST" action="{{ route('employees.advance.cancel', [$employee, $a]) }}" style="display: inline;" onsubmit="return confirm('Cancel this advance?')">@csrf @method('DELETE')<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline" style="margin-left: 8px;">Cancel</button></form>@endif</span></div>
                    @empty<p class="sm-meta" style="margin: 0 0 10px;">No advances.</p>@endforelse

                    <form method="POST" action="{{ route('employees.advance', $employee) }}" style="margin-top: 14px; display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                        @csrf
                        <input type="number" name="amount" min="1" step="0.01" required placeholder="Advance (KES)" class="sm-input">
                        <input type="number" name="installment" min="1" step="0.01" required placeholder="Recover a month (KES)" class="sm-input">
                        <input type="date" name="issued_on" required max="{{ today()->format('Y-m-d') }}" value="{{ today()->format('Y-m-d') }}" class="sm-input">
                        <select name="method" class="sm-input">@foreach ($methods as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                        <input type="text" name="reference" maxlength="40" placeholder="Reference" class="sm-input">
                        <input type="text" name="reason" maxlength="200" placeholder="Reason" class="sm-input">
                        <button type="submit" class="sm-btn" style="grid-column: span 2;">Record Advance</button>
                    </form>
                </div></div>

                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Recent Payslips</h2></div></div><div class="sm-panel-body">
                    @forelse ($slips as $s)<div class="sm-kv"><span><a href="{{ route('payslips.show', $s) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $s->run->label() }}</a><br><small>{{ $s->run->statusMeta()[0] }}</small></span><span>{{ Money::format($s->net_pay) }}</span></div>
                    @empty<p class="sm-meta" style="margin: 0;">No payslips yet.</p>@endforelse
                </div></div>
            </div>
        </div>
    </div></div>
</x-app-layout>
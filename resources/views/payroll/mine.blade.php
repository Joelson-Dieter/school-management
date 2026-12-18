@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">My Payslips</h1><p class="sm-subtitle">{{ $employee ? $employee->name : 'Your payslips appear here once payroll is paid.' }}</p></div></div>
        @include('fees._alerts')

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 520px;">
            <thead><tr><th>Month</th><th class="sm-num">Gross</th><th class="sm-num">PAYE</th><th class="sm-num">Net pay</th><th></th></tr></thead>
            <tbody>
                @forelse ($slips as $s)
                    <tr><td><strong>{{ $s->run->label() }}</strong><div class="sm-meta">Paid {{ $s->run->paid_on?->format('d M Y') }}</div></td><td class="sm-num">{{ Money::format($s->gross_pay, false) }}</td><td class="sm-num">{{ Money::format($s->paye, false) }}</td><td class="sm-num sm-total">{{ Money::format($s->net_pay, false) }}</td><td><a href="{{ route('payslips.mine.show', $s) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>
                @empty
                    <tr><td colspan="5"><div class="sm-empty"><h3>No payslips yet</h3><p>{{ $employee ? 'A payslip appears here after each month\'s salaries are paid.' : 'Your login is not linked to an employee record. Ask the bursar to link it.' }}</p></div></td></tr>
                @endforelse
            </tbody></table></div></div>
    </div></div>
</x-app-layout>
@php use App\Support\Money; $t = $a['totals']; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header">
            <div><h1 class="sm-title">Annual Pay Summary {{ $year }}</h1><p class="sm-subtitle">{{ $employee->name }} · KRA PIN {{ $employee->kra_pin ?: 'not set' }}</p></div>
            <div class="sm-header-actions no-print">
                <a href="{{ route('employees.show', $employee) }}" class="sm-btn sm-btn-outline">Back</a>
                <a href="{{ route('employees.annual', [$employee, 'year' => $year - 1]) }}" class="sm-btn sm-btn-outline">&larr; {{ $year - 1 }}</a>
                <a href="{{ route('employees.annual', [$employee, 'year' => $year + 1]) }}" class="sm-btn sm-btn-outline">{{ $year + 1 }} &rarr;</a>
                <button type="button" class="sm-btn" onclick="window.print()">Print</button>
            </div>
        </div>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 1000px;">
            <thead><tr><th>Month</th><th class="sm-num">Gross pay</th><th class="sm-num">Allowable deductions</th><th class="sm-num">Taxable pay</th><th class="sm-num">Tax before relief</th><th class="sm-num">Personal relief</th><th class="sm-num">Insurance relief</th><th class="sm-num">PAYE</th><th class="sm-num">Net pay</th></tr></thead>
            <tbody>
                @forelse ($a['rows'] as $s)
                    <tr><td>{{ \Carbon\Carbon::create($year, $s->run->month, 1)->format('F') }}</td><td class="sm-num">{{ Money::format($s->gross_pay, false) }}</td><td class="sm-num">{{ Money::format($s->allowable_deductions, false) }}</td><td class="sm-num">{{ Money::format($s->taxable_pay, false) }}</td><td class="sm-num">{{ Money::format($s->tax_before_relief, false) }}</td><td class="sm-num">{{ Money::format($s->personal_relief, false) }}</td><td class="sm-num">{{ Money::format($s->insurance_relief, false) }}</td><td class="sm-num">{{ Money::format($s->paye, false) }}</td><td class="sm-num">{{ Money::format($s->net_pay, false) }}</td></tr>
                @empty
                    <tr><td colspan="9"><div class="sm-empty" style="padding: 24px;"><p>No approved or paid payroll for {{ $year }}.</p></div></td></tr>
                @endforelse
                @if ($a['rows']->isNotEmpty())<tr class="sm-grand-row"><td>Total</td><td class="sm-num">{{ Money::format($t['gross'], false) }}</td><td class="sm-num">{{ Money::format($t['allowable'], false) }}</td><td class="sm-num">{{ Money::format($t['taxable'], false) }}</td><td class="sm-num">{{ Money::format($t['before'], false) }}</td><td class="sm-num">{{ Money::format($t['personal'], false) }}</td><td class="sm-num">{{ Money::format($t['insurance'], false) }}</td><td class="sm-num">{{ Money::format($t['paye'], false) }}</td><td class="sm-num">{{ Money::format($t['net'], false) }}</td></tr>@endif
            </tbody></table></div></div>

        <div class="sm-howto">This is a summary of the school's own payroll records, to help prepare year-end tax records. It is <strong>not</strong> the KRA P9 form. File the P9 and returns through iTax using KRA's current templates.</div>
    </div></div>
</x-app-layout>
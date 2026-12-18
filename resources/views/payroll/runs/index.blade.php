@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Payroll</h1><p class="sm-subtitle">Monthly salaries, statutory deductions and payslips.</p></div></div>

        @include('payroll._nav')
        @include('fees._alerts')

        @if ($canManage)
            <form method="POST" action="{{ route('payroll.store') }}" class="sm-panel">
                @csrf
                <div class="sm-panel-head"><div><h2>Start a Payroll</h2><p>Every employee with a salary gets a payslip, calculated from the statutory rates in force for that month</p></div></div>
                <div class="sm-panel-body" style="display: flex; gap: 12px; align-items: end; flex-wrap: wrap;">
                    <div class="sm-field"><label class="sm-label">Month</label><select name="month" class="sm-input">@foreach (range(1, 12) as $m)<option value="{{ $m }}" @selected($m === $month)>{{ \Carbon\Carbon::create(2000, $m, 1)->format('F') }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Year</label><input type="number" name="year" min="2024" max="2100" value="{{ $year }}" class="sm-input" style="width: 110px;"></div>
                    <button type="submit" class="sm-btn">Start Payroll</button>
                    @unless ($rates)<span class="sm-meta">No statutory rates are set for this month yet.</span>@endunless
                </div>
            </form>
        @endif

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 900px;">
            <thead><tr><th>Month</th><th>Employees</th><th class="sm-num">Gross (KES)</th><th class="sm-num">PAYE</th><th class="sm-num">Net pay</th><th class="sm-num">Total cost</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($runs as $r)
                    @php [$l, $b] = $r->statusMeta(); @endphp
                    <tr>
                        <td><a href="{{ route('payroll.show', $r) }}" class="sm-name" style="text-decoration: none;">{{ $r->label() }}</a><div class="sm-meta">{{ $r->preparer?->name }}</div></td>
                        <td>{{ $r->employees }}</td>
                        <td class="sm-num">{{ Money::format($r->gross, false) }}</td><td class="sm-num">{{ Money::format($r->paye, false) }}</td>
                        <td class="sm-num sm-total">{{ Money::format($r->net_pay, false) }}</td><td class="sm-num">{{ Money::format($r->employer_cost, false) }}</td>
                        <td><span class="sm-badge {{ $b }}">{{ $l }}</span></td>
                        <td><a href="{{ route('payroll.show', $r) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="sm-empty"><h3>No payroll yet</h3><p>Add employees, then start the first payroll.</p></div></td></tr>
                @endforelse
            </tbody></table></div>
            @if ($runs->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $runs->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $runs->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $runs->currentPage() }} of {{ $runs->lastPage() }}</span><a href="{{ $runs->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $runs->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
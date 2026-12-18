@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">

        <div class="sm-header">
            <div><h1 class="sm-title">Employees</h1><p class="sm-subtitle">Everyone the school pays. Teachers paid directly by the TSC are not on the school payroll.</p></div>
            <a href="{{ route('employees.create') }}" class="sm-btn">Add Employee</a>
        </div>

        @include('payroll._nav')
        @include('fees._alerts')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Active Employees</p><p class="sm-stat-value">{{ $stats['active'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Basic Salaries a Month (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($stats['monthly'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">No Salary Set</p><p class="sm-stat-value">{{ $stats['no_pay'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">No KRA PIN</p><p class="sm-stat-value">{{ $stats['no_pin'] }}</p></div></div>
        </div>

        @if ($teachers->isNotEmpty())
            <details class="sm-panel">
                <summary class="sm-panel-summary">Add teachers as employees ({{ $teachers->count() }} not yet on the payroll)</summary>
                <form method="POST" action="{{ route('employees.import') }}" class="sm-inline-form" style="border-bottom: none;">
                    @csrf
                    <p class="sm-hint" style="margin: 0 0 10px;">Tick only teachers the <strong>school</strong> pays. TSC-employed teachers are paid by the TSC.</p>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 8px;">
                        @foreach ($teachers as $t)<label class="sm-check"><input type="checkbox" name="teachers[]" value="{{ $t->id }}"> {{ $t->user?->name }}</label>@endforeach
                    </div>
                    <div class="sm-inline-actions"><button type="submit" class="sm-btn">Add Selected</button></div>
                </form>
            </details>
        @endif

        <form method="GET" action="{{ route('employees.index') }}" class="sm-panel">
            <div class="sm-filters" style="grid-template-columns: 2fr 1fr auto;">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, staff number or job title..." class="sm-input">
                <select name="status" class="sm-input"><option value="active" @selected(request('status', 'active') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Left</option><option value="all" @selected(request('status') === 'all')>All</option></select>
                <button type="submit" class="sm-btn">Filter</button>
            </div>
        </form>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 800px;">
            <thead><tr><th>Name</th><th>Job</th><th>Started</th><th class="sm-num">Basic salary (KES)</th><th>Pay by</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($employees as $e)
                    <tr style="{{ $e->status === 'active' ? '' : 'opacity: .55;' }}">
                        <td><a href="{{ route('employees.show', $e) }}" class="sm-name" style="text-decoration: none;">{{ $e->name }}</a><div class="sm-meta">{{ $e->staff_no }}</div></td>
                        <td>{{ $e->job_title }}<div class="sm-meta">{{ $e->department }}</div></td>
                        <td>{{ $e->start_date?->format('d M Y') ?? '-' }}</td>
                        <td class="sm-num">{!! $e->basic_salary > 0 ? Money::format($e->basic_salary, false) : '<span class="sm-badge sm-badge-active">Not set</span>' !!}</td>
                        <td>{{ ucfirst($e->pay_method) }}</td>
                        <td><span class="sm-badge {{ $e->status === 'active' ? 'sm-badge-graduated' : 'sm-badge-suspended' }}">{{ $e->status === 'active' ? 'Active' : 'Left' }}</span></td>
                        <td><a href="{{ route('employees.show', $e) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="sm-empty"><h3>No employees yet</h3><p>Add the staff the school pays, with their salary and statutory numbers.</p></div></td></tr>
                @endforelse
            </tbody></table></div>
            @if ($employees->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $employees->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $employees->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $employees->currentPage() }} of {{ $employees->lastPage() }}</span><a href="{{ $employees->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $employees->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
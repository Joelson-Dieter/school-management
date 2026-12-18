<div class="sm-tabs no-print">
    <a href="{{ route('payroll.index') }}" class="sm-tab {{ request()->routeIs('payroll.index', 'payroll.show') ? 'is-active' : '' }}">Payroll Runs</a>
    @hasanyrole('admin|bursar')
        <a href="{{ route('employees.index') }}" class="sm-tab {{ request()->routeIs('employees.*') ? 'is-active' : '' }}">Employees</a>
        <a href="{{ route('payroll.items') }}" class="sm-tab {{ request()->routeIs('payroll.items') ? 'is-active' : '' }}">Pay Items</a>
        <a href="{{ route('payroll.rates') }}" class="sm-tab {{ request()->routeIs('payroll.rates') ? 'is-active' : '' }}">Statutory Rates</a>
    @endhasanyrole
</div>
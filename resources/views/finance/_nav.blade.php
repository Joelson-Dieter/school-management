@php $isFinance = auth()->user()->hasAnyRole(['admin', 'headteacher', 'bursar']); @endphp

@if ($isFinance)
    <div class="sm-tabs no-print">
        <a href="{{ route('finance.overview') }}" class="sm-tab {{ request()->routeIs('finance.overview') ? 'is-active' : '' }}">Overview</a>
        <a href="{{ route('income.index') }}" class="sm-tab {{ request()->routeIs('income.*', 'payers.*') ? 'is-active' : '' }}">Other Income</a>
        <a href="{{ route('expenses.index') }}" class="sm-tab {{ request()->routeIs('expenses.*') && ! request()->routeIs('expenses.categories*') ? 'is-active' : '' }}">Expenses</a>
        <a href="{{ route('recurring.index') }}" class="sm-tab {{ request()->routeIs('recurring.*') ? 'is-active' : '' }}">Recurring</a>
        <a href="{{ route('requisitions.index') }}" class="sm-tab {{ request()->routeIs('requisitions.*') ? 'is-active' : '' }}">Requisitions</a>
        <a href="{{ route('vendors.index') }}" class="sm-tab {{ request()->routeIs('vendors.*') ? 'is-active' : '' }}">Vendors</a>
        <a href="{{ route('budgets.index') }}" class="sm-tab {{ request()->routeIs('budgets.*') ? 'is-active' : '' }}">Budgets</a>
        <a href="{{ route('finance.cashbook') }}" class="sm-tab {{ request()->routeIs('finance.cashbook') ? 'is-active' : '' }}">Cash Book</a>
        <a href="{{ route('statements.index') }}" class="sm-tab {{ request()->routeIs('statements.*') ? 'is-active' : '' }}">Statements</a>
        <a href="{{ route('expenses.categories') }}" class="sm-tab {{ request()->routeIs('expenses.categories*') ? 'is-active' : '' }}">Categories</a>
    </div>
@endif
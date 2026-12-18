<div class="sm-tabs no-print">
    <a href="{{ route('recurring.index') }}" class="sm-tab {{ request()->routeIs('recurring.index') ? 'is-active' : '' }}">To Confirm</a>
    <a href="{{ route('recurring.templates') }}" class="sm-tab {{ request()->routeIs('recurring.templates', 'recurring.create', 'recurring.edit') ? 'is-active' : '' }}">Recurring Items</a>
    <a href="{{ route('recurring.plan') }}" class="sm-tab {{ request()->routeIs('recurring.plan') ? 'is-active' : '' }}">Plan the Year</a>
</div>
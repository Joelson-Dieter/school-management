<div class="sm-tabs no-print">
    <a href="{{ route('assets.index') }}" class="sm-tab {{ request()->routeIs('assets.index', 'assets.show', 'assets.create', 'assets.edit') ? 'is-active' : '' }}">Register</a>
    <a href="{{ route('maintenance.index') }}" class="sm-tab {{ request()->routeIs('maintenance.index', 'maintenance.show') ? 'is-active' : '' }}">Maintenance</a>
    <a href="{{ route('maintenance.create') }}" class="sm-tab {{ request()->routeIs('maintenance.create') ? 'is-active' : '' }}">Report a Problem</a>
    <a href="{{ route('maintenance.plans') }}" class="sm-tab {{ request()->routeIs('maintenance.plans') ? 'is-active' : '' }}">Service Plans</a>
    <a href="{{ route('assets.verify') }}" class="sm-tab {{ request()->routeIs('assets.verify*') ? 'is-active' : '' }}">Verification</a>
    <a href="{{ route('assets.report') }}" class="sm-tab {{ request()->routeIs('assets.report') ? 'is-active' : '' }}">Report</a>
    <a href="{{ route('assets.setup') }}" class="sm-tab {{ request()->routeIs('assets.setup') ? 'is-active' : '' }}">Setup</a>
</div>
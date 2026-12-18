<div class="sm-tabs no-print">
    <a href="{{ route('transport.index') }}" class="sm-tab {{ request()->routeIs('transport.index') ? 'is-active' : '' }}">Today</a>
    <a href="{{ route('transport.trips') }}" class="sm-tab {{ request()->routeIs('transport.trips*') ? 'is-active' : '' }}">Trips</a>
    <a href="{{ route('transport.enrolments') }}" class="sm-tab {{ request()->routeIs('transport.enrolments*', 'transport.billing*') ? 'is-active' : '' }}">Learners</a>
    <a href="{{ route('transport.routes') }}" class="sm-tab {{ request()->routeIs('transport.routes*') ? 'is-active' : '' }}">Routes</a>
    <a href="{{ route('transport.vehicles') }}" class="sm-tab {{ request()->routeIs('transport.vehicles*') ? 'is-active' : '' }}">Vehicles</a>
    <a href="{{ route('transport.staff') }}" class="sm-tab {{ request()->routeIs('transport.staff*') ? 'is-active' : '' }}">Drivers</a>
    <a href="{{ route('transport.incidents') }}" class="sm-tab {{ request()->routeIs('transport.incidents*') ? 'is-active' : '' }}">Incidents</a>
    <a href="{{ route('transport.reports') }}" class="sm-tab {{ request()->routeIs('transport.reports') ? 'is-active' : '' }}">Reports</a>
    @hasanyrole('admin|transport')<a href="{{ route('transport.settings') }}" class="sm-tab {{ request()->routeIs('transport.settings') ? 'is-active' : '' }}">Settings</a>@endhasanyrole
</div>
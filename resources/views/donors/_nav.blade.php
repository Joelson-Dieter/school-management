<div class="sm-tabs no-print">
    <a href="{{ route('donors.index') }}" class="sm-tab {{ request()->routeIs('donors.index', 'donors.show', 'donors.create', 'donors.edit') ? 'is-active' : '' }}">Donors</a>
    <a href="{{ route('pledges.index') }}" class="sm-tab {{ request()->routeIs('pledges.*') ? 'is-active' : '' }}">Pledges</a>
    <a href="{{ route('campaigns.index') }}" class="sm-tab {{ request()->routeIs('campaigns.*') ? 'is-active' : '' }}">Campaigns</a>
    <a href="{{ route('sponsor.index') }}" class="sm-tab {{ request()->routeIs('sponsor.*') ? 'is-active' : '' }}">Sponsorship</a>
    <a href="{{ route('donors.report') }}" class="sm-tab {{ request()->routeIs('donors.report') ? 'is-active' : '' }}">Report</a>
</div>
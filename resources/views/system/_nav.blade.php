<div class="sm-tabs no-print">
    <a href="{{ route('audit.index') }}" class="sm-tab {{ request()->routeIs('audit.*') ? 'is-active' : '' }}">Audit Log</a>
    <a href="{{ route('backups.index') }}" class="sm-tab {{ request()->routeIs('backups.*') ? 'is-active' : '' }}">Backups</a>
    <a href="{{ route('access.index') }}" class="sm-tab {{ request()->routeIs('access.*') ? 'is-active' : '' }}">Access Review</a>
    <a href="{{ route('readiness.index') }}" class="sm-tab {{ request()->routeIs('readiness.*') ? 'is-active' : '' }}">Go-Live Checklist</a>
</div>
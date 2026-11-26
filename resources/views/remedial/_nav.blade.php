<div class="sm-tabs no-print" style="margin-top: -8px;">
    <a href="{{ route('remedial.suggest') }}" class="sm-tab {{ request()->routeIs('remedial.suggest') ? 'is-active' : '' }}">Who Needs Support</a>
    <a href="{{ route('remedial.groups') }}" class="sm-tab {{ request()->routeIs('remedial.groups*') ? 'is-active' : '' }}">Support Groups</a>
</div>
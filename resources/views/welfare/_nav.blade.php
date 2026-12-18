@php $u = auth()->user(); $isTeam = \App\Support\Welfare\Access::team($u); @endphp
<div class="sm-tabs no-print">
    @if ($isTeam)
        <a href="{{ route('welfare.index') }}" class="sm-tab {{ request()->routeIs('welfare.index') ? 'is-active' : '' }}">Overview</a>
        <a href="{{ route('concerns.index') }}" class="sm-tab {{ request()->routeIs('concerns.index', 'concerns.show') ? 'is-active' : '' }}">Concerns</a>
        <a href="{{ route('cases.index') }}" class="sm-tab {{ request()->routeIs('cases.*') ? 'is-active' : '' }}">Cases</a>
        <a href="{{ route('welfare.watchlist') }}" class="sm-tab {{ request()->routeIs('welfare.watchlist') ? 'is-active' : '' }}">Attendance Watchlist</a>
        <a href="{{ route('welfare.reports') }}" class="sm-tab {{ request()->routeIs('welfare.reports') ? 'is-active' : '' }}">Reports</a>
    @endif
    <a href="{{ route('concerns.mine') }}" class="sm-tab {{ request()->routeIs('concerns.mine') ? 'is-active' : '' }}">My Concerns</a>
    <a href="{{ route('welfare.guidance') }}" class="sm-tab {{ request()->routeIs('welfare.guidance') ? 'is-active' : '' }}">Learner Support Notes</a>
    @if ($u->hasAnyRole(['admin', 'headteacher']))<a href="{{ route('welfare.team') }}" class="sm-tab {{ request()->routeIs('welfare.team') ? 'is-active' : '' }}">Welfare Team</a>@endif
</div>
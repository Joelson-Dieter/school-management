@php $leader = auth()->user()->hasAnyRole(['admin', 'headteacher']); @endphp

<div class="sm-tabs no-print">
    <a href="{{ route('lessons.week') }}" class="sm-tab {{ request()->routeIs('lessons.week') ? 'is-active' : '' }}">Week Planner</a>
    <a href="{{ route('lessons.plans') }}" class="sm-tab {{ request()->routeIs('lessons.plans*') ? 'is-active' : '' }}">Lesson Plans</a>
    <a href="{{ route('lessons.records') }}" class="sm-tab {{ request()->routeIs('lessons.records*') ? 'is-active' : '' }}">Records of Work</a>
    <a href="{{ route('lessons.coverage') }}" class="sm-tab {{ request()->routeIs('lessons.coverage') && request('tab') !== 'monitoring' ? 'is-active' : '' }}">Coverage</a>
    <a href="{{ route('evidence.index') }}" class="sm-tab {{ request()->routeIs('evidence.index', 'evidence.show', 'evidence.create', 'evidence.edit') ? 'is-active' : '' }}">Learner Evidence</a>
        <a href="{{ route('remedial.suggest') }}" class="sm-tab {{ request()->routeIs('remedial.*') ? 'is-active' : '' }}">Remedial Support</a>
    @if ($leader)
        <a href="{{ route('lessons.coverage', ['tab' => 'monitoring']) }}" class="sm-tab {{ request('tab') === 'monitoring' ? 'is-active' : '' }}">Monitoring</a>
        <a href="{{ route('evidence.consent') }}" class="sm-tab {{ request()->routeIs('evidence.consent*') ? 'is-active' : '' }}">Photo Consent</a>
    @endif
</div>
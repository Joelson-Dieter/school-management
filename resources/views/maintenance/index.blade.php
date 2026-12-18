<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $manager ? 'Maintenance' : 'My Reports' }}</h1><p class="sm-subtitle">{{ $manager ? 'Reported problems and repairs.' : 'Problems you have reported, and what happened to them.' }}</p></div>
            <div class="sm-header-actions">@if ($canPlan)<a href="{{ route('maintenance.plans') }}" class="sm-btn sm-btn-outline">Service Plans</a>@endif<a href="{{ route('maintenance.create') }}" class="sm-btn">Report a Problem</a></div></div>
        @if ($manager)@include('assets._nav')@endif
        @include('fees._alerts')

        <div class="sm-tabs"><a href="{{ route('maintenance.index') }}" class="sm-tab {{ request()->hasAny(['status', 'mine']) ? '' : 'is-active' }}">Open</a>
            @if ($manager)<a href="{{ route('maintenance.index', ['mine' => 1]) }}" class="sm-tab {{ request()->boolean('mine') ? 'is-active' : '' }}">Assigned to me</a><a href="{{ route('maintenance.index', ['status' => 'reported']) }}" class="sm-tab {{ request('status') === 'reported' ? 'is-active' : '' }}">Not assigned</a>@endif
            <a href="{{ route('maintenance.index', ['status' => 'closed']) }}" class="sm-tab {{ request('status') === 'closed' ? 'is-active' : '' }}">Closed</a></div>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 900px;">
            <thead><tr><th>Job</th><th>What and where</th><th>Priority</th><th>Status</th><th>Assigned to</th><th>Due</th><th></th></tr></thead>
            <tbody>
                @forelse ($jobs as $j)@php [$sl, $sb] = $j->statusMeta(); @endphp
                    <tr><td><a href="{{ route('maintenance.show', $j) }}" class="sm-name" style="text-decoration: none;">{{ $j->number }}</a><div class="sm-meta">{{ $j->reported_on->format('d M') }} · {{ $j->reporter?->name ?? 'Service plan' }}</div></td>
                        <td><strong>{{ $j->title }}</strong><div class="sm-meta">{{ $j->asset ? $j->asset->tag . ' ' . $j->asset->name : '' }} {{ $j->location?->name }}</div></td>
                        <td>{{ config('assets.priorities.' . $j->priority) }}</td><td><span class="sm-badge {{ $sb }}">{{ $sl }}</span></td><td>{{ $j->assignee?->name ?? $j->vendor?->name ?? '-' }}</td>
                        <td class="{{ $j->isOverdue() ? 'sm-over' : '' }}">{{ $j->due_on?->format('d M') ?? '-' }}</td><td><a href="{{ route('maintenance.show', $j) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>
                @empty
                    <tr><td colspan="7"><div class="sm-empty"><h3>Nothing here</h3><p>{{ $manager ? 'No jobs match.' : 'Report a broken desk, a flickering light or a leaking tap, and it will appear here.' }}</p></div></td></tr>
                @endforelse
            </tbody></table></div>
            @if ($jobs->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $jobs->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $jobs->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $jobs->currentPage() }} of {{ $jobs->lastPage() }}</span><a href="{{ $jobs->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $jobs->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Incidents</h1></div><a href="{{ route('transport.incidents.create') }}" class="sm-btn">Report an Incident</a></div>
        @include('transport._nav')
        @include('fees._alerts')
        <div class="sm-tabs"><a href="{{ route('transport.incidents') }}" class="sm-tab {{ request('status', 'open') === 'open' ? 'is-active' : '' }}">Open</a><a href="{{ route('transport.incidents', ['status' => 'resolved']) }}" class="sm-tab {{ request('status') === 'resolved' ? 'is-active' : '' }}">Resolved</a></div>
        @forelse ($list as $i)
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>{{ $i->typeLabel() }} · {{ $i->number }}</h2><p>{{ $i->occurred_at->format('d M Y, H:i') }} · {{ config('transport.severity.' . $i->severity) }} · {{ $i->vehicle?->label() ?? 'no vehicle' }}{{ $i->trip ? ' · ' . $i->trip->route->name : '' }} · reported by {{ $i->reporter?->name }}</p></div></div>
                <div class="sm-panel-body"><p style="white-space: pre-line; margin: 0 0 8px;">{{ $i->description }}</p>@if ($i->action_taken)<p class="sm-meta" style="margin: 0 0 8px;">Done: {{ $i->action_taken }}</p>@endif @if ($i->job)<p class="sm-meta" style="margin: 0 0 8px;">Maintenance job <a href="{{ route('maintenance.show', $i->job) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $i->job->number }}</a></p>@endif
                    @if ($i->status === 'resolved')<div class="sm-note"><strong>Resolved</strong> {{ $i->resolved_at?->format('d M Y') }}: {{ $i->resolution }}</div>
                    @elseif ($canManage)<form method="POST" action="{{ route('transport.incidents.resolve', $i) }}" style="display: flex; gap: 8px;">@csrf<input type="text" name="resolution" required maxlength="2000" placeholder="How was it dealt with?" class="sm-input"><button type="submit" class="sm-btn">Mark Resolved</button></form>@endif</div></div>
        @empty<div class="sm-panel"><div class="sm-empty"><h3>Nothing here</h3></div></div>@endforelse
        @if ($list->hasPages())<div class="sm-pager" style="justify-content: center;"><a href="{{ $list->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $list->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $list->currentPage() }} of {{ $list->lastPage() }}</span><a href="{{ $list->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $list->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div>@endif
    </div></div>
</x-app-layout>
@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Pledges</h1><p class="sm-subtitle">Promised gifts. Each instalment is an expected payment in Other Income.</p></div>@if ($canManage)<a href="{{ route('pledges.create') }}" class="sm-btn">Record a Pledge</a>@endif</div>
        @include('donors._nav')
        @include('fees._alerts')
        <div class="sm-tabs"><a href="{{ route('pledges.index') }}" class="sm-tab {{ request()->hasAny(['status', 'overdue']) ? '' : 'is-active' }}">All</a><a href="{{ route('pledges.index', ['status' => 'active']) }}" class="sm-tab {{ request('status') === 'active' ? 'is-active' : '' }}">Active</a><a href="{{ route('pledges.index', ['overdue' => 1]) }}" class="sm-tab {{ request()->boolean('overdue') ? 'is-active' : '' }}">Overdue</a><a href="{{ route('pledges.index', ['status' => 'fulfilled']) }}" class="sm-tab {{ request('status') === 'fulfilled' ? 'is-active' : '' }}">Fulfilled</a></div>
        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 900px;">
            <thead><tr><th>Pledge</th><th>Donor</th><th>Campaign</th><th class="sm-num">Promised</th><th class="sm-num">Received</th><th class="sm-num">Outstanding</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($pledges as $p)@php [$l, $b] = $p->statusMeta(); $s = $summaries[$p->id]; @endphp
                    <tr><td><a href="{{ route('pledges.show', $p) }}" class="sm-name" style="text-decoration: none;">{{ $p->number }}</a><div class="sm-meta">{{ $p->title }}</div></td><td>{{ $p->payer->name }}</td><td>{{ $p->campaign?->name ?? '-' }}</td>
                        <td class="sm-num">{{ Money::format($s['promised'], false) }}</td><td class="sm-num">{{ Money::format($s['received'], false) }}</td><td class="sm-num {{ $s['overdue'] > 0 ? 'sm-over' : '' }}">{{ Money::format($s['outstanding'], false) }}@if ($s['overdue'] > 0)<div class="sm-meta">{{ $s['overdue'] }} overdue</div>@endif</td>
                        <td><span class="sm-badge {{ $b }}">{{ $l }}</span></td><td><a href="{{ route('pledges.show', $p) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>
                @empty<tr><td colspan="8"><div class="sm-empty"><h3>No pledges</h3><p>Record a pledge when a donor promises a gift, so it can be followed up.</p></div></td></tr>@endforelse
            </tbody></table></div>
            @if ($pledges->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $pledges->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $pledges->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $pledges->currentPage() }} of {{ $pledges->lastPage() }}</span><a href="{{ $pledges->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $pledges->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
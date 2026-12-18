<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Cases</h1><p class="sm-subtitle">Only cases you are allowed to see are listed.</p></div><a href="{{ route('cases.create') }}" class="sm-btn">Open a Case</a></div>

        @include('welfare._nav')
        @include('fees._alerts')

        <form method="GET" action="{{ route('cases.index') }}" class="sm-panel">
            <div class="sm-filters" style="grid-template-columns: 1.5fr 1fr 1fr 1.3fr 1fr auto;">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Learner name, admission no or case number..." class="sm-input">
                <select name="status" class="sm-input"><option value="">All statuses</option><option value="open" @selected(request('status') === 'open')>Not closed</option><option value="monitoring" @selected(request('status') === 'monitoring')>Monitoring</option><option value="closed" @selected(request('status') === 'closed')>Closed</option></select>
                <select name="level" class="sm-input"><option value="">Any level</option>@foreach (\App\Models\WelfareCase::LEVELS as $k => [$l])<option value="{{ $k }}" @selected(request('level') === $k)>{{ $l }}</option>@endforeach</select>
                <select name="category" class="sm-input"><option value="">Any category</option>@foreach (config('welfare.categories') as $k => $l)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $l }}</option>@endforeach</select>
                <select name="priority" class="sm-input"><option value="">Any priority</option>@foreach (\App\Models\WelfareCase::PRIORITIES as $k => [$l])<option value="{{ $k }}" @selected(request('priority') === $k)>{{ $l }}</option>@endforeach</select>
                <div class="sm-filter-actions"><button type="submit" class="sm-btn">Filter</button>@if (request()->hasAny(['q', 'status', 'level', 'category', 'priority', 'mine', 'review']))<a href="{{ route('cases.index') }}" class="sm-btn sm-btn-outline">Reset</a>@endif</div>
            </div>
            <div style="padding: 0 24px 14px; display: flex; gap: 18px;"><label class="sm-check"><input type="checkbox" name="mine" value="1" @checked(request()->boolean('mine'))> Mine</label><label class="sm-check"><input type="checkbox" name="review" value="1" @checked(request()->boolean('review'))> Review due soon</label></div>
        </form>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 1000px;">
            <thead><tr><th>Case</th><th>Learner</th><th>Level</th><th>Priority</th><th>Owner</th><th>Review</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($cases as $c)
                    @php [$ll, $lb] = $c->levelMeta(); [$pl, $pb] = $c->priorityMeta(); [$sl, $sb] = $c->statusMeta(); @endphp
                    <tr style="{{ $c->status === 'closed' ? 'opacity: .6;' : '' }}">
                        <td><a href="{{ route('cases.show', $c) }}" class="sm-name" style="text-decoration: none;">{{ $c->number }}</a><div class="sm-meta">{{ $c->categoryLabel() }}</div></td>
                        <td>{{ $c->student->full_name }}<div class="sm-meta">{{ $c->student->section?->schoolClass?->name }} {{ $c->student->section?->name }}</div></td>
                        <td><span class="sm-badge {{ $lb }}">{{ $ll }}</span></td>
                        <td><span class="sm-badge {{ $pb }}">{{ $pl }}</span></td>
                        <td>{{ $c->owner?->name ?? '-' }}</td>
                        <td class="{{ $c->review_on && $c->review_on->lt(today()) && $c->status !== 'closed' ? 'sm-over' : '' }}">{{ $c->review_on?->format('d M Y') ?? '-' }}</td>
                        <td><span class="sm-badge {{ $sb }}">{{ $sl }}</span></td>
                        <td><a href="{{ route('cases.show', $c) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="sm-empty"><h3>No cases</h3><p>Nothing matches, or no case is open that you are allowed to see.</p></div></td></tr>
                @endforelse
            </tbody></table></div>
            @if ($cases->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $cases->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $cases->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $cases->currentPage() }} of {{ $cases->lastPage() }}</span><a href="{{ $cases->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $cases->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
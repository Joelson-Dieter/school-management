<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Concerns</h1><p class="sm-subtitle">Review each concern: open a case, add it to a case, or close it with feedback.</p></div><a href="{{ route('concerns.create') }}" class="sm-btn">Raise a Concern</a></div>

        @include('welfare._nav')
        @include('fees._alerts')

        <div class="sm-tabs">
            <a href="{{ route('concerns.index') }}" class="sm-tab {{ $closed ? '' : 'is-active' }}">To review</a>
            <a href="{{ route('concerns.index', ['tab' => 'closed']) }}" class="sm-tab {{ $closed ? 'is-active' : '' }}">Dealt with</a>
        </div>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 900px;">
            <thead><tr><th>Concern</th><th>Learner</th><th>Raised by</th><th>How soon</th><th>Waiting</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($concerns as $c)
                    @php [$l, $b] = $c->statusMeta(); $late = ! $closed && $c->created_at->lt(now()->subHours($hours)); @endphp
                    <tr>
                        <td><a href="{{ route('concerns.show', $c) }}" class="sm-name" style="text-decoration: none;">{{ $c->number }}</a><div class="sm-meta">{{ $c->categoryLabel() }}{{ $c->self_referral ? ' · asked by the learner' : '' }}</div></td>
                        <td>{{ $c->student->full_name }}<div class="sm-meta">{{ $c->student->section?->schoolClass?->name }} {{ $c->student->section?->name }}</div></td>
                        <td>{{ $c->self_referral ? 'The learner' : ($c->raiser?->name ?? '-') }}</td>
                        <td>@if ($c->immediate_danger)<span class="sm-badge sm-badge-active">Immediate danger</span>@else{{ \App\Models\WelfareConcern::URGENCY[$c->urgency] ?? $c->urgency }}@endif</td>
                        <td class="{{ $late ? 'sm-over' : '' }}">{{ $c->created_at->diffForHumans(null, true) }}</td>
                        <td><span class="sm-badge {{ $b }}">{{ $l }}</span></td>
                        <td><a href="{{ route('concerns.show', $c) }}" class="sm-btn sm-btn-sm {{ $closed ? 'sm-btn-outline' : '' }}">{{ $closed ? 'Open' : 'Review' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="sm-empty"><h3>{{ $closed ? 'Nothing here yet' : 'Nothing to review' }}</h3><p>New concerns appear here as staff raise them.</p></div></td></tr>
                @endforelse
            </tbody></table></div>
            @if ($concerns->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $concerns->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $concerns->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $concerns->currentPage() }} of {{ $concerns->lastPage() }}</span><a href="{{ $concerns->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $concerns->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">My Concerns</h1><p class="sm-subtitle">What you have raised, and what happened to it.</p></div><a href="{{ route('concerns.create') }}" class="sm-btn">Raise a Concern</a></div>

        @include('welfare._nav')
        @include('fees._alerts')

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;">
            <thead><tr><th>Concern</th><th>Learner</th><th>Raised</th><th>Status</th><th>Feedback</th></tr></thead>
            <tbody>
                @forelse ($concerns as $c)
                    @php [$l, $b] = $c->statusMeta(); @endphp
                    <tr>
                        <td><a href="{{ route('concerns.show', $c) }}" class="sm-name" style="text-decoration: none;">{{ $c->number }}</a><div class="sm-meta">{{ $c->categoryLabel() }}</div></td>
                        <td>{{ $c->student->full_name }}<div class="sm-meta">{{ $c->student->section?->schoolClass?->name }} {{ $c->student->section?->name }}</div></td>
                        <td>{{ $c->created_at->format('d M Y') }}</td>
                        <td><span class="sm-badge {{ $b }}">{{ $l }}</span></td>
                        <td class="sm-meta">{{ $c->feedback ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="sm-empty"><h3>You have not raised any concerns</h3><p>If you are worried about a learner, raise a concern and the welfare team will look at it.</p></div></td></tr>
                @endforelse
            </tbody></table></div>
            @if ($concerns->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $concerns->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $concerns->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $concerns->currentPage() }} of {{ $concerns->lastPage() }}</span><a href="{{ $concerns->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $concerns->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Board Documents</h1></div></div>
        @include('board._nav')
        @include('fees._alerts')
        @if ($preview)<div class="sm-note" style="margin: 0 0 18px;">You are previewing the portal as staff.</div>@endif

        <form method="GET" action="{{ route('board.documents') }}" class="sm-panel"><div class="sm-filters" style="grid-template-columns: 2fr 1.4fr 1fr 1fr auto;">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search documents..." class="sm-input">
            <select name="category" class="sm-input"><option value="">Everything</option>@foreach (config('board.categories') as $k => $l)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $l }}</option>@endforeach</select>
            <select name="year" class="sm-input"><option value="">Any year</option>@foreach ($years as $y)<option value="{{ $y }}" @selected((int) request('year') === (int) $y)>{{ $y }}</option>@endforeach</select>
            <select name="term" class="sm-input"><option value="">Any term</option>@foreach ([1, 2, 3] as $t)<option value="{{ $t }}" @selected((int) request('term') === $t)>Term {{ $t }}</option>@endforeach</select>
            <button type="submit" class="sm-btn">Filter</button></div></form>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;">
            <thead><tr><th>Document</th><th>Type</th><th>Period</th><th>Published</th><th class="sm-num">Size</th><th></th></tr></thead>
            <tbody>
                @forelse ($docs as $doc)
                    <tr><td><strong>{{ $doc->title }}</strong>@unless (in_array($doc->id, $downloaded, true))<span class="sm-badge sm-badge-active" style="margin-left: 6px;">New</span>@endunless<div class="sm-meta">{{ $doc->summary }}</div></td><td>{{ $doc->categoryLabel() }}</td><td>{{ $doc->periodLabel() }}</td><td>{{ $doc->published_at?->format('d M Y') }}</td><td class="sm-num">{{ $doc->size ? number_format($doc->size / 1024) . ' KB' : '-' }}</td>
                        <td><a href="{{ route('board.download', $doc) }}" class="sm-btn sm-btn-sm">Download</a></td></tr>
                @empty<tr><td colspan="6"><div class="sm-empty"><h3>No documents</h3><p>Nothing matches, or nothing has been shared yet.</p></div></td></tr>@endforelse
            </tbody></table></div>
            @if ($docs->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $docs->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $docs->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $docs->currentPage() }} of {{ $docs->lastPage() }}</span><a href="{{ $docs->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $docs->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
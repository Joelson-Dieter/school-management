<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Board Documents</h1><p class="sm-subtitle">Publish approved statements, reports and papers to the board. {{ $members }} current board {{ $members === 1 ? 'member' : 'members' }}.</p></div>
            <div class="sm-header-actions"><a href="{{ route('board.members') }}" class="sm-btn sm-btn-outline">Board Members</a><a href="{{ route('board.index') }}" class="sm-btn sm-btn-outline">Preview the Portal</a></div></div>
        @include('fees._alerts')

        <form method="POST" action="{{ route('board.admin.pack') }}" class="sm-panel">@csrf
            <div class="sm-panel-head"><div><h2>Publish a Term Pack</h2><p>Creates a PDF snapshot of each ticked report from today's figures, and can add the latest approved statement. Use Preview to check one first.</p></div></div>
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field"><label class="sm-label">Term</label><select name="term" class="sm-input">@foreach ([1, 2, 3] as $t)<option value="{{ $t }}" @selected(old('term', $term) == $t)>Term {{ $t }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Year</label><input type="number" name="year" min="2020" max="2100" value="{{ old('year', $year) }}" class="sm-input"></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Reports</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 6px;">@foreach ($types as $k => $l)<label class="sm-check" style="justify-content: space-between;"><span><input type="checkbox" name="types[]" value="{{ $k }}" @checked(in_array($k, (array) old('types', array_keys($types)), true))> {{ $l }}</span><a href="{{ route('board.admin.preview', ['type' => $k, 'term' => $term, 'year' => $year]) }}" target="_blank" style="font-size: 12px; color: var(--sm-primary);">Preview</a></label>@endforeach</div></div>
                <div class="sm-field sm-field-wide"><label class="sm-check"><input type="checkbox" name="statement" value="1" @checked(old('statement', true))> Include the latest approved financial statement for that term</label><label class="sm-check" style="margin-top: 6px;"><input type="checkbox" name="notify" value="1" @checked(old('notify', true))> Email the board that new documents are available (a link only, no attachment)</label></div>
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn" onclick="return confirm('Publish to the board? Board members will be able to download these.')">Publish to the Board</button></div>
        </form>

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Approved Financial Statements</h2><p>Share a specific approved version</p></div></div><div class="sm-panel-body">
                @forelse ($statements as $s)<div class="sm-kv"><span>Term {{ $s['st']->term }}, {{ $s['st']->year }}<br><small>Version {{ $s['st']->version }} · approved {{ $s['st']->finalised_at?->format('d M Y') }}</small></span>
                    <span>@if ($s['shared'])<span class="sm-badge sm-badge-graduated">Shared</span>@else<form method="POST" action="{{ route('board.admin.share', $s['st']) }}" style="display: flex; gap: 6px; align-items: center;">@csrf<label class="sm-check" style="font-size: 12px;"><input type="checkbox" name="notify" value="1" checked> tell them</label><button type="submit" class="sm-btn sm-btn-sm">Share</button></form>@endif</span></div>
                @empty<p class="sm-meta" style="margin: 0;">No statement has been approved yet.</p>@endforelse</div></div>

            <form method="POST" action="{{ route('board.admin.upload') }}" enctype="multipart/form-data" class="sm-panel" style="margin-bottom: 0;">@csrf
                <div class="sm-panel-head"><div><h2>Upload a Paper</h2><p>An agenda, minutes, policy or other file (PDF, Word, Excel or PowerPoint)</p></div></div>
                <div class="sm-panel-body" style="display: grid; gap: 8px;">
                    <select name="category" class="sm-input"><option value="meeting">Agenda or minutes</option><option value="policy">Policy</option><option value="report">Report</option><option value="other">Other</option></select>
                    <input type="text" name="title" required maxlength="200" placeholder="Title" class="sm-input @error('title') sm-input-error @enderror"><input type="text" name="summary" maxlength="300" placeholder="Short description (optional)" class="sm-input">
                    <input type="date" name="meeting_date" class="sm-input"><input type="file" name="file" required accept=".pdf,.docx,.xlsx,.pptx" class="sm-input @error('file') sm-input-error @enderror" style="height: auto; padding: 9px 12px;">@error('file') <p class="sm-error">{{ $message }}</p> @enderror
                    <label class="sm-check"><input type="checkbox" name="notify" value="1" checked> Email the board</label><button type="submit" class="sm-btn">Upload and Publish</button></div></form>
        </div>

        <div class="sm-tabs"><a href="{{ route('board.admin') }}" class="sm-tab {{ request()->hasAny(['status', 'category']) ? '' : 'is-active' }}">All</a><a href="{{ route('board.admin', ['status' => 'published']) }}" class="sm-tab {{ request('status') === 'published' ? 'is-active' : '' }}">Published</a><a href="{{ route('board.admin', ['status' => 'withdrawn']) }}" class="sm-tab {{ request('status') === 'withdrawn' ? 'is-active' : '' }}">Withdrawn</a></div>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 900px;">
            <thead><tr><th>Document</th><th>Type</th><th>Period</th><th>Published</th><th>Status</th><th>Downloaded by</th><th></th></tr></thead>
            <tbody>
                @forelse ($docs as $doc)@php [$sl, $sb] = $doc->statusMeta(); @endphp
                    <tr style="{{ $doc->status === 'published' ? '' : 'opacity: .6;' }}"><td><a href="{{ route('board.admin.show', $doc) }}" class="sm-name" style="text-decoration: none;">{{ $doc->title }}</a><div class="sm-meta">{{ $doc->summary }}</div></td><td>{{ $doc->categoryLabel() }}</td><td>{{ $doc->periodLabel() }}</td><td>{{ $doc->published_at?->format('d M Y') }}<div class="sm-meta">{{ $doc->publisher?->name }}</div></td>
                        <td><span class="sm-badge {{ $sb }}">{{ $sl }}</span></td><td>{{ $readers[$doc->id] ?? 0 }} of {{ $members }}</td><td><a href="{{ route('board.admin.show', $doc) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>
                @empty<tr><td colspan="7"><div class="sm-empty"><h3>Nothing published yet</h3></div></td></tr>@endforelse
            </tbody></table></div>
            @if ($docs->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $docs->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $docs->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $docs->currentPage() }} of {{ $docs->lastPage() }}</span><a href="{{ $docs->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $docs->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
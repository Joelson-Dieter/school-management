<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $item->title }}</h1>
                    <p class="sm-subtitle">
                        <span class="sm-badge sm-badge-graduated">{{ $item->typeLabel() }}</span>
                        <span class="sm-badge {{ $item->shared ? 'sm-badge-active' : 'sm-badge-suspended' }}">{{ $item->shared ? 'Shared with parents' : 'Private' }}</span>
                        &nbsp;{{ $item->classLabel() }} &middot; {{ $item->subject?->name }} &middot; {{ $item->evidence_date->format('d M Y') }}
                    </p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('evidence.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                        All Evidence
                    </a>
                    @if ($owner)
                        <form method="POST" action="{{ route('evidence.share', $item) }}">@csrf
                            <button type="submit" class="sm-btn sm-btn-outline">{{ $item->shared ? 'Stop Sharing' : 'Share with Parents' }}</button>
                        </form>
                        <a href="{{ route('evidence.edit', $item) }}" class="sm-btn">Edit</a>
                    @endif
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div>
                    @if ($item->files->isNotEmpty())
                        <div class="sm-panel">
                            <div class="sm-panel-head"><div><h2>Photos and Files</h2><p>{{ $item->files->count() }} {{ $item->files->count() === 1 ? 'file' : 'files' }}</p></div></div>
                            <div class="sm-panel-body">
                                <div class="sm-photos">
                                    @foreach ($item->files as $f)
                                        <a href="{{ route('evidence.file', $f) }}" target="_blank" rel="noopener">
                                            @if ($f->isImage())<img src="{{ route('evidence.file', [$f, 'thumb' => 1]) }}" alt="{{ $item->title }}" loading="lazy">@else<div class="sm-ev-thumb" style="aspect-ratio: 4/3;">PDF</div>@endif
                                            <span>{{ $f->original_name }} &middot; {{ number_format($f->size / 1024) }} KB</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>What the Learners Did</h2></div></div>
                        <div class="sm-panel-body"><p class="sm-board-text" style="margin: 0;">{{ $item->description ?: 'No description.' }}</p></div>
                    </div>
                </div>

                <div>
                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>Learners</h2><p>{{ $item->students->count() }} tagged</p></div></div>
                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 360px;">
                                <tbody>
                                    @foreach ($item->students->sortBy('first_name') as $s)
                                        <tr>
                                            <td>
                                                <a href="{{ route('evidence.index', ['student_id' => $s->id]) }}" class="sm-name" style="text-decoration: none;">{{ $s->full_name }}</a>
                                                @if ($s->pivot->comment)<div class="sm-meta">{{ $s->pivot->comment }}</div>@endif
                                            </td>
                                            <td style="width: 70px; text-align: right;">
                                                @if ($s->pivot->level)<span class="sm-badge {{ \App\Support\Cbc::badgeClass($s->pivot->level) }}">{{ $s->pivot->level }}</span>@else<span class="sm-meta">-</span>@endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>Where It Fits</h2></div></div>
                        <div class="sm-panel-body">
                            <div class="sm-kv"><span>Strand</span><span>{{ $item->strand ? $item->strand->name : '-' }}</span></div>
                            <div class="sm-kv"><span>Sub-strand</span><span>{{ $item->subStrand ? $item->subStrand->name : '-' }}</span></div>
                            <div class="sm-kv"><span>Teacher</span><span>{{ $item->teacher?->user?->name }}</span></div>
                            @if ($item->assessment)<div class="sm-kv"><span>Assessment</span><span><a href="{{ route('assessments.show', $item->assessment) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $item->assessment->title }}</a></span></div>@endif
                            @if ($item->record && $owner)<div class="sm-kv"><span>Lesson</span><span><a href="{{ route('lessons.records.edit', $item->record) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $item->record->lesson_date->format('d M') }}</a></span></div>@endif
                        </div>
                    </div>

                    @if ($owner)
                        <form method="POST" action="{{ route('evidence.destroy', $item) }}" onsubmit="return confirm('Delete this evidence and its files? This cannot be undone.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Delete Evidence</button>
                        </form>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
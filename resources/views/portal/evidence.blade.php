<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Learning Evidence</h1>
                    <p class="sm-subtitle">{{ $student->full_name }} &middot; {{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}: work and moments the teachers have shared.</p>
                </div>
                <a href="{{ route('dashboard') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    Dashboard
                </a>
            </div>

            @include('portal._switcher', ['routeName' => 'portal.evidence'])

            <form method="GET" action="{{ route('portal.evidence', $student) }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.4fr .8fr .8fr auto;">
                    <select name="subject_id" class="sm-input"><option value="">All learning areas</option>@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((int) request('subject_id') === $s->id)>{{ $s->name }}</option>@endforeach</select>
                    <select name="term" class="sm-input"><option value="">All terms</option>@foreach ([1, 2, 3] as $t)<option value="{{ $t }}" @selected((int) request('term') === $t)>Term {{ $t }}</option>@endforeach</select>
                    <input type="number" name="year" value="{{ request('year') }}" placeholder="Year" min="2020" max="2100" class="sm-input">
                    <button type="submit" class="sm-btn">Filter</button>
                </div>
            </form>

            @forelse ($items as $item)
                @php $m = $mine->get($item->id); @endphp
                <div class="sm-panel">
                    <div class="sm-board-item">
                        <h3>{{ $item->title }}</h3>
                        <p class="sm-board-meta">
                            {{ $item->subject?->name }}{{ $item->subStrand ? ' · ' . $item->subStrand->name : '' }}
                            &middot; {{ $item->evidence_date->format('d M Y') }} &middot; {{ $item->typeLabel() }}
                        </p>

                        @if ($item->description)<p class="sm-board-text" style="margin-bottom: 14px;">{{ $item->description }}</p>@endif

                        @if ($item->files->isNotEmpty())
                            <div class="sm-photos" style="margin-bottom: 14px;">
                                @foreach ($item->files as $f)
                                    <a href="{{ route('portal.evidence.file', [$student, $f]) }}" target="_blank" rel="noopener">
                                        @if ($f->isImage())<img src="{{ route('portal.evidence.file', [$student, $f, 'thumb' => 1]) }}" alt="{{ $item->title }}" loading="lazy">@else<div class="sm-ev-thumb" style="aspect-ratio: 4/3;">PDF</div>@endif
                                        <span>{{ $f->original_name }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @if ($m && ($m->level || $m->comment))
                            <div class="sm-note" style="margin: 0;">
                                @if ($m->level)<strong>Level: <span class="sm-badge {{ \App\Support\Cbc::badgeClass($m->level) }}">{{ $m->level }}</span></strong>@endif
                                @if ($m->comment) <span style="margin-left: 8px;">Teacher's comment: {{ $m->comment }}</span>@endif
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="sm-panel"><div class="sm-empty"><h3>Nothing shared yet</h3><p>When a teacher shares photos or work from class, it appears here.</p></div></div>
            @endforelse

            @if ($items->hasPages())
                <div class="sm-pager" style="justify-content: center;">
                    <a href="{{ $items->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $items->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                    <span>Page {{ $items->currentPage() }} of {{ $items->lastPage() }}</span>
                    <a href="{{ $items->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $items->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
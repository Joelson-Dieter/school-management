<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $student ? $student->full_name . ': Evidence Portfolio' : 'Learner Evidence' }}</h1>
                    <p class="sm-subtitle">
                        @if ($student) {{ $student->admission_no }} &middot; {{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}
                        @else Work samples, photos and observations that show what learners can do.
                        @endif
                    </p>
                </div>
                <div class="sm-header-actions">
                    @if ($student)<a href="{{ route('evidence.index') }}" class="sm-btn sm-btn-outline">All Evidence</a>@endif
                    @if ($canCreate)<a href="{{ route('evidence.create') }}" class="sm-btn">Add Evidence</a>@endif
                </div>
            </div>

            @include('lessons._nav')
            @include('fees._alerts')

            @if ($student)
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>Levels Shown in Evidence</h2><p>How this learner's rated evidence is spread across the four CBC bands</p></div></div>
                    <div class="sm-panel-body">
                        @php $n = array_sum($bands); @endphp
                        @if ($n === 0)
                            <p class="sm-meta" style="margin: 0;">No rated evidence yet.</p>
                        @else
                            @include('analysis._bar', ['g' => ['n' => $n, 'bands' => $bands], 'large' => true])
                            <div class="sm-dist" style="margin-top: 14px;">
                                @foreach (['EE' => 'Exceeding', 'ME' => 'Meeting', 'AE' => 'Approaching', 'BE' => 'Below'] as $code => $name)
                                    <div class="sm-dist-item"><strong>{{ $bands[$code] }}</strong><span>{{ $name }} ({{ $code }})</span></div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <div class="sm-stats">
                    <div class="sm-stat"><div><p class="sm-stat-label">Evidence Items</p><p class="sm-stat-value">{{ $stats['total'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Files and Photos</p><p class="sm-stat-value">{{ $stats['files'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Learner Ratings</p><p class="sm-stat-value">{{ $stats['rated'] }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Shared With Parents</p><p class="sm-stat-value">{{ $stats['shared'] }}</p></div></div>
                </div>
            @endif

            <form method="GET" action="{{ route('evidence.index') }}" class="sm-panel">
                @if (request('student_id'))<input type="hidden" name="student_id" value="{{ request('student_id') }}">@endif
                <div class="sm-filters" style="grid-template-columns: 1.4fr {{ $leader ? '1.1fr' : '' }} 1fr 1.1fr 1fr .8fr auto;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title..." class="sm-input">
                    @if ($leader)<select name="teacher_id" class="sm-input"><option value="">All teachers</option>@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected((int) request('teacher_id') === $t->id)>{{ $t->user?->name }}</option>@endforeach</select>@endif
                    <select name="school_class_id" class="sm-input"><option value="">All grades</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) request('school_class_id') === $c->id)>{{ $c->name }}</option>@endforeach</select>
                    <select name="subject_id" class="sm-input"><option value="">All learning areas</option>@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((int) request('subject_id') === $s->id)>{{ $s->name }}</option>@endforeach</select>
                    <select name="type" class="sm-input"><option value="">All types</option>@foreach (config('lessons.evidence_types') as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
                    <select name="term" class="sm-input"><option value="">All terms</option>@foreach ([1, 2, 3] as $t)<option value="{{ $t }}" @selected((int) request('term') === $t)>Term {{ $t }}</option>@endforeach</select>
                    <button type="submit" class="sm-btn">Filter</button>
                </div>
            </form>

            @if ($items->isEmpty())
                <div class="sm-panel"><div class="sm-empty"><h3>No evidence yet</h3><p>Add photos, work samples or observations as learners show what they can do.</p>@if ($canCreate)<a href="{{ route('evidence.create') }}" class="sm-btn">Add Evidence</a>@endif</div></div>
            @else
                <div class="sm-gallery">
                    @foreach ($items as $item)
                        @php
                            $first = $item->files->first(fn ($f) => $f->isImage());
                            $learners = $item->students;
                        @endphp
                        <a href="{{ route('evidence.show', $item) }}" class="sm-ev">
                            <div class="sm-ev-thumb">
                                @if ($first)
                                    <img src="{{ route('evidence.file', [$first, 'thumb' => 1]) }}" alt="{{ $item->title }}" loading="lazy">
                                @else
                                    {{ $item->files->isNotEmpty() ? 'PDF document' : $item->typeLabel() }}
                                @endif
                                @if ($item->files->count() > 1)<span class="sm-ev-count">{{ $item->files->count() }} files</span>@endif
                            </div>
                            <div class="sm-ev-body">
                                <h3>{{ $item->title }}</h3>
                                <p class="sm-meta" style="margin: 0 0 8px;">{{ $item->subject?->name }} &middot; {{ $item->classLabel() }} &middot; {{ $item->evidence_date->format('d M Y') }}</p>
                                <span class="sm-badge sm-badge-graduated">{{ $item->typeLabel() }}</span>
                                @if ($item->shared)<span class="sm-badge sm-badge-active">Shared</span>@endif
                                <p class="sm-meta" style="margin: 10px 0 0;">
                                    {{ $learners->take(3)->map(fn ($s) => $s->first_name)->implode(', ') }}{{ $item->students_count > 3 ? ' +' . ($item->students_count - 3) . ' more' : '' }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($items->hasPages())
                    <div class="sm-pager" style="margin-top: 24px; justify-content: center;">
                        <a href="{{ $items->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $items->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                        <span>Page {{ $items->currentPage() }} of {{ $items->lastPage() }}</span>
                        <a href="{{ $items->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $items->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                    </div>
                @endif
            @endif

        </div>
    </div>
</x-app-layout>
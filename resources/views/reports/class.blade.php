<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Class Report Cards</h1>
                    <p class="sm-subtitle">
                        {{ $class->name }} &middot; Term {{ $term }}, {{ $year }}
                        &middot; {{ $students->count() }} {{ $students->count() === 1 ? 'learner' : 'learners' }}
                    </p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('reports.index', request()->only(['school_class_id', 'section_id', 'term', 'year'])) }}"
                       class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </a>
                    <button type="button" class="sm-btn" onclick="window.print()">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        Print all / Save as PDF
                    </button>
                </div>
            </div>

            @forelse ($students as $student)
                @include('reports._card', [
                    'student' => $student,
                    'class'   => $class,
                    'card'    => $report['cards'][$student->id],
                    'ratings' => $report['ratings'],
                    'term'    => $term,
                    'year'    => $year,
                ])
            @empty
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No active learners in this grade</h3>
                        <p>Add students to this class first.</p>
                    </div>
                </div>
            @endforelse

        </div>
    </div>
</x-app-layout>
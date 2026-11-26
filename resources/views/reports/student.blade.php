<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Progress Report</h1>
                    <p class="sm-subtitle">{{ $student->full_name }} &middot; {{ $class->name }} {{ $student->section?->name }}</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('reports.index', ['school_class_id' => $class->id, 'section_id' => $student->section_id, 'term' => $term, 'year' => $year]) }}"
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
                        Print / Save as PDF
                    </button>
                </div>
            </div>

            <form method="GET" action="{{ route('reports.student', $student) }}" class="sm-panel no-print">
                <div class="sm-filters" style="grid-template-columns: 1fr 1fr auto;">
                    <select name="term" class="sm-input">
                        @foreach ([1, 2, 3] as $t)
                            <option value="{{ $t }}" @selected($term === $t)>Term {{ $t }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="year" value="{{ $year }}" min="2020" max="2100" class="sm-input">
                    <button type="submit" class="sm-btn">Show</button>
                </div>
            </form>

            @include('reports._card', [
                'student' => $student,
                'class'   => $class,
                'card'    => $report['cards'][$student->id],
                'ratings' => $report['ratings'],
                'term'    => $term,
                'year'    => $year,
            ])

        </div>
    </div>
</x-app-layout>
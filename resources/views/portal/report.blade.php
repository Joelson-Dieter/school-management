<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Report Card</h1>
                    <p class="sm-subtitle">{{ $student->full_name }} &middot; {{ $class->name }} {{ $student->section?->name }}</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('dashboard') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Dashboard
                    </a>
                    <button type="button" class="sm-btn" onclick="window.print()">Print / Save as PDF</button>
                </div>
            </div>

            @include('portal._switcher', [
                'routeName' => 'portal.report',
                'extra'     => ['term' => $term, 'year' => $year],
            ])

            <form method="GET" action="{{ route('portal.report', $student) }}" class="sm-panel no-print">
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
                'card'    => $card,
                'ratings' => $ratings,
                'term'    => $term,
                'year'    => $year,
            ])

        </div>
    </div>
</x-app-layout>
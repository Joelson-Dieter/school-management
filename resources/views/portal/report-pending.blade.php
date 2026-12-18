<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Report Card</h1>
                    <p class="sm-subtitle">{{ $student->full_name }} &middot; {{ $class->name }} {{ $student->section?->name }}</p>
                </div>
                <a href="{{ route('dashboard') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    Dashboard
                </a>
            </div>

            @include('portal._switcher', ['routeName' => 'portal.report', 'extra' => ['term' => $term, 'year' => $year]])

            <div class="sm-panel">
                <div class="sm-empty">
                    <h3>The Term {{ $term }}, {{ $year }} report card is not ready yet</h3>
                    <p>
                        The school has not published this term's report cards for {{ $class->name }}.
                        You will receive a message by SMS or email as soon as they are ready, and they will appear here.
                    </p>
                </div>
            </div>

            @if ($available->isNotEmpty())
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>Available Report Cards</h2><p>Earlier terms that have been published</p></div></div>
                    <div class="sm-panel-body">
                        @foreach ($available as $p)
                            <div class="sm-kv">
                                <span>Term {{ $p->term }}, {{ $p->year }}</span>
                                <a href="{{ route('portal.report', [$student, 'term' => $p->term, 'year' => $p->year]) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
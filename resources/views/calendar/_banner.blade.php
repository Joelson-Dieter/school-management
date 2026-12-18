@auth
    @php
        $cal  = \App\Support\Calendar\SchoolCalendar::class;
        $user = auth()->user();
        $t    = $cal::day(today());
        $bar  = [];

        $line = match ($t['kind']) {
            'holiday', 'closure' => 'No school today: ' . $t['label'] . '.',
            'staff_only'         => 'Staff only today. Learners are not at school' . ($t['label'] ? ' (' . $t['label'] . ')' : '') . '.',
            'break'              => $t['label'] . '.',
            'half_day'           => 'Half day today' . ($t['dismissal'] ? ': learners leave at ' . $t['dismissal'] : '') . '.',
            'extra'              => 'Extra school day today' . ($t['label'] ? ': ' . $t['label'] : '') . '.',
            default              => null,
        };

        if ($line) { $bar[] = ['#fff6e0', '#f0d9a0', '#7a5200', $line, null]; }

        if (request()->routeIs('attendance.index') && request()->filled('date')) {
            try { $asked = \Carbon\Carbon::parse(request('date')); $x = $cal::day($asked); if (! $x['open']) { $bar[] = ['#fdecea', '#f1b8b3', '#b3261e', 'No school on ' . $asked->format('l j F') . ($x['label'] ? ' (' . $x['label'] . ')' : '') . ', so attendance cannot be taken for this day.', null]; } } catch (\Throwable $e) {}
        }

        if ($user->hasAnyRole(['admin', 'headteacher']) && ! $cal::complete(today()->year)) {
            $bar[] = ['#e8f0f8', '#b8cde3', '#043f77', 'The school calendar for ' . today()->year . ' is not set up, so every Monday to Friday counts as a school day.', route('calendar.manage')];
        }
    @endphp
    @foreach ($bar as [$bg, $border, $colour, $text, $link])
        <div class="no-print" style="background: {{ $bg }}; border-bottom: 1px solid {{ $border }}; color: {{ $colour }}; padding: 8px 20px; font-size: 13px;">{{ $text }}@if ($link) <a href="{{ $link }}" style="color: {{ $colour }}; font-weight: 700; text-decoration: underline;">Set it up</a>@endif</div>
    @endforeach
@endauth
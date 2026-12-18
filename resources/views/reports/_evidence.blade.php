
@php
    $ev  = $card['evidence'] ?? null;
    $sup = $card['support'] ?? [];

    $evCount = (int) ($ev['count'] ?? 0);
    $evAreas = (int) ($ev['areas'] ?? 0);
    $evRated = (int) ($ev['rated'] ?? 0);
    $evBands = $ev['bands'] ?? [];
    $evHighlights = $ev['highlights'] ?? [];
@endphp

@if ($ev || !empty($sup))
    <div class="sm-evi">
        <p class="sm-detail-label">Learning evidence and extra support</p>

        @if ($ev)
            <p class="sm-evi-line">
                {{ $student->first_name }} has
                <strong>{{ $evCount }}</strong>
                {{ $evCount === 1 ? 'piece' : 'pieces' }}
                of evidence from
                <strong>{{ $evAreas }}</strong>
                learning
                {{ $evAreas === 1 ? 'area' : 'areas' }}
                this term.

                @if ($evRated > 0)
                    Rated:
                    @foreach ($evBands as $code => $n)
                        <span class="sm-evi-band">
                            <strong>{{ $code }}</strong> {{ $n }}
                        </span>
                    @endforeach
                @endif
            </p>

            @if (!empty($evHighlights))
                <ul class="sm-evi-list">
                    @foreach ($evHighlights as $h)
                        <li>
                            <span class="sm-badge {{ \App\Support\Cbc::badgeClass($h['level'] ?? '') }}">
                                {{ $h['level'] ?? 'N/A' }}
                            </span>

                            <strong>{{ $h['subject'] ?? 'Learning area' }}:</strong>
                            {{ $h['title'] ?? 'Evidence recorded' }}

                            @if (!empty($h['date']))
                                <span class="sm-meta">
                                    ({{ \Illuminate\Support\Carbon::parse($h['date'])->format('d M') }})
                                </span>
                            @endif

                            @if (!empty($h['comment']))
                                <div class="sm-evi-comment">
                                    {{ $h['comment'] }}
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif

        @if (!empty($sup))
            @foreach ($sup as $s)
                <p class="sm-evi-line">
                    <strong>Extra support:</strong>

                    {{ $s['title'] ?? 'Additional learning support' }}

                    @if (!empty($s['topic']))
                        ({{ $s['topic'] }})
                    @endif

                    @if (!empty($s['finished']))
                        , completed
                        {{ \Illuminate\Support\Carbon::parse($s['finished'])->format('d M') }}
                    @endif.

                    @if (!empty($s['outcome']))
                        {{ $student->first_name }} {{ $s['outcome'] }}.
                    @endif

                    {{ $s['attendance'] ?? '' }}
                </p>
            @endforeach
        @endif

    </div>
@endif

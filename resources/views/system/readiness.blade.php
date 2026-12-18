<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Go-Live Checklist</h1>
                    <p class="sm-subtitle">Automatic checks of this server, and the tasks only a person can confirm.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('readiness.index', ['online' => 1]) }}" class="sm-btn sm-btn-outline">Run Online Checks</a>
                    <button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print</button>
                </div>
            </div>

            @include('system._nav')
            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div><p class="sm-stat-label">Must Fix</p><p class="sm-stat-value">{{ $summary['fail'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Worth Reviewing</p><p class="sm-stat-value">{{ $summary['warn'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Checks Passed</p><p class="sm-stat-value">{{ $summary['ok'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Tasks Confirmed</p><p class="sm-stat-value">{{ $summary['done'] }} / {{ $summary['manual'] }}</p></div></div>
            </div>

            @if (! $online)
                <div class="sm-note" style="margin: 0 0 22px;">The online checks ask this website, from the outside, whether secret files such as <code>.env</code> can be downloaded. They take a few seconds, so they run only when you ask.</div>
            @endif

            @foreach ($checks as $group => $items)
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>{{ $group }}</h2></div></div>
                    @foreach ($items as $c)
                        @php [$label, $badge] = \App\Support\AccessReview::LEVELS[$c['level']]; @endphp
                        <div class="sm-board-item" style="padding: 12px 24px;">
                            <div style="display: flex; gap: 10px; align-items: flex-start;">
                                <span class="sm-badge {{ $badge }}" style="flex-shrink: 0;">{{ $label }}</span>
                                <div><strong style="font-size: 14px;">{{ $c['title'] }}</strong><p class="sm-meta" style="margin: 2px 0 0;">{{ $c['detail'] }}</p></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach

            <h2 style="margin: 30px 0 12px; font-size: 18px; color: var(--sm-primary);">Tasks to confirm</h2>

            @foreach ($manual as $group => $items)
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>{{ $group }}</h2><p>{{ $items->where('done', true)->count() }} of {{ $items->count() }} confirmed</p></div></div>
                    @foreach ($items as $item)
                        <div class="sm-board-item" style="padding: 14px 24px;">
                            <div style="display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 260px;">
                                    <strong style="font-size: 14.5px;">{!! $item['done'] ? '&#10003; ' : '' !!}{{ $item['title'] }}</strong>
                                    <p class="sm-meta" style="margin: 2px 0 0;">{{ $item['detail'] }}</p>
                                    @if ($item['done'])<p class="sm-hint" style="margin: 4px 0 0;">Confirmed by {{ $item['by'] ?? 'someone' }}, {{ $item['at']->format('d M Y') }}{{ $item['note'] ? ': ' . $item['note'] : '' }}</p>@endif
                                </div>
                                <form method="POST" action="{{ route('readiness.toggle', $item['key']) }}" class="no-print" style="display: flex; gap: 8px; align-items: center;">
                                    @csrf
                                    @unless ($item['done'])<input type="text" name="note" maxlength="300" placeholder="Note (optional)" class="sm-input" style="height: 36px; width: 190px;">@endunless
                                    <button type="submit" class="sm-btn sm-btn-sm {{ $item['done'] ? 'sm-btn-outline' : '' }}">{{ $item['done'] ? 'Undo' : 'Mark Done' }}</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach

        </div>
    </div>
</x-app-layout>
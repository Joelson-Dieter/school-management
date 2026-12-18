@php $tint = ['holiday' => '#f6c9c5', 'closure' => '#f6c9c5', 'staff_only' => '#fbe3a7', 'half_day' => '#bfdcf3', 'extra' => '#bfe3c2', 'break' => '#f1e4e4', 'weekend' => '#eef1f5', 'school' => '#ffffff']; @endphp
<x-app-layout>
    <style>.yr { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 14px; } .ym { border: 1px solid var(--sm-border); border-radius: 8px; padding: 8px; background: #fff; page-break-inside: avoid; } .yg { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; font-size: 10px; text-align: center; } .yd { padding: 3px 0; border-radius: 3px; position: relative; }</style>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Year Planner {{ $year }}</h1><p class="sm-subtitle">{{ $terms->map(fn ($t) => 'Term ' . $t->term . ': ' . $t->opens_on->format('j M') . ' to ' . $t->closes_on->format('j M'))->implode(' · ') ?: 'Term dates have not been entered yet.' }}</p></div>
            <div class="sm-header-actions no-print"><a href="{{ route('calendar.year', ['year' => $year - 1]) }}" class="sm-btn sm-btn-outline">&larr; {{ $year - 1 }}</a><a href="{{ route('calendar.year', ['year' => $year + 1]) }}" class="sm-btn sm-btn-outline">{{ $year + 1 }} &rarr;</a><a href="{{ route('calendar.index') }}" class="sm-btn sm-btn-outline">Month View</a><button type="button" class="sm-btn" onclick="window.print()">Print</button></div></div>
        <div class="yr">
            @foreach ($months as $m)
                <div class="ym"><div style="font-weight: 700; color: var(--sm-primary); margin-bottom: 4px;">{{ $m['first']->format('F') }}{{ $m['events'] ? ' · ' . $m['events'] . ' events' : '' }}</div>
                    <div class="yg">@foreach (['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $h)<div style="font-weight: 700; color: #5b6b7b;">{{ $h }}</div>@endforeach
                        @for ($i = 1; $i < $m['first']->dayOfWeekIso; $i++)<div></div>@endfor
                        @foreach ($m['days'] as $x)<div class="yd" style="background: {{ $tint[$x['day']['kind']] ?? '#fff' }}; {{ $x['date']->isToday() ? 'outline: 2px solid var(--sm-primary);' : '' }}" title="{{ $x['day']['label'] }}">{{ $x['date']->day }}</div>@endforeach</div></div>
            @endforeach
        </div>
        <div class="sm-panel-body" style="display: flex; gap: 14px; flex-wrap: wrap; font-size: 12px; color: #5b6b7b;">@foreach ([['#f6c9c5', 'No school (holiday or closure)'], ['#f1e4e4', 'Term break'], ['#fbe3a7', 'Staff only'], ['#bfdcf3', 'Half day'], ['#bfe3c2', 'Extra school day'], ['#eef1f5', 'Weekend']] as [$bg, $l])<span><span style="display: inline-block; width: 12px; height: 12px; background: {{ $bg }}; border: 1px solid #cfd8e3; margin-right: 4px; vertical-align: middle;"></span>{{ $l }}</span>@endforeach</div>
    </div></div>
</x-app-layout>
@php
    $prev = $month->copy()->subMonth()->format('Y-m'); $next = $month->copy()->addMonth()->format('Y-m');
    $tint = ['holiday' => '#fdecea', 'closure' => '#fdecea', 'staff_only' => '#fff6e0', 'half_day' => '#e3f0fb', 'extra' => '#e8f5e9', 'break' => '#f6efef', 'weekend' => '#f3f5f8', 'school' => '#ffffff'];
@endphp
<x-app-layout>
    <style>
        .cal-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); border-top: 1px solid var(--sm-border); border-left: 1px solid var(--sm-border); }
        .cal-h { padding: 8px 6px; background: var(--sm-primary); color: #fff; font-size: 12px; font-weight: 700; text-align: center; border-right: 1px solid rgba(255,255,255,.25); }
        .cal-c { min-height: 92px; padding: 4px 5px; border-right: 1px solid var(--sm-border); border-bottom: 1px solid var(--sm-border); font-size: 11px; overflow: hidden; }
        .cal-c.dim { opacity: .45; } .cal-c.today { outline: 2px solid var(--sm-primary); outline-offset: -2px; }
        .cal-n { font-weight: 700; font-size: 12px; } .cal-chip { display: block; margin-top: 2px; padding: 1px 5px; border-radius: 4px; color: #fff; font-size: 10.5px; line-height: 1.35; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        @media (max-width: 720px) { .cal-c { min-height: 54px; } .cal-chip { font-size: 0; height: 6px; padding: 0; } }
    </style>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">School Calendar</h1><p class="sm-subtitle">Term dates, holidays and events.</p></div>
            <div class="sm-header-actions no-print"><a href="{{ route('calendar.year') }}" class="sm-btn sm-btn-outline">Year Planner</a><a href="{{ route('calendar.export') }}" class="sm-btn sm-btn-outline">Download for My Calendar</a>@if ($canManage)<a href="{{ route('calendar.manage') }}" class="sm-btn">Set Up and Edit</a>@endif</div></div>
        @include('fees._alerts')

        <div class="sm-steps-2" style="margin-bottom: 20px;">
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Key Dates</h2></div></div><div class="sm-panel-body">
                <div class="sm-kv"><span>Today</span><span>{{ match ($key['today']['kind']) { 'school' => 'School day', 'half_day' => 'Half day, leave ' . $key['today']['dismissal'], 'extra' => 'Extra school day', 'staff_only' => 'Staff only', 'weekend' => 'Weekend', default => 'No school: ' . $key['today']['label'] } }}</span></div>
                @if ($key['current'])<div class="sm-kv"><span>Term {{ $key['current']->term }} closes</span><span>{{ $key['current']->closes_on->format('D j M Y') }}</span></div>@endif
                @if ($key['next'])<div class="sm-kv"><span>Term {{ $key['next']->term }} opens</span><span>{{ $key['next']->opens_on->format('D j M Y') }}</span></div>@endif
                @foreach ($key['holidays'] as $h)<div class="sm-kv"><span>{{ $h->title }}</span><span>{{ $h->isMultiDay() ? $h->starts_on->format('j M') . ' to ' . $h->ends_on->format('j M') : $h->starts_on->format('D j M') }}</span></div>@endforeach
                @if (! $key['current'] && ! $key['next'])<p class="sm-meta" style="margin: 0;">Term dates have not been entered yet.</p>@endif</div></div>
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Coming Up</h2></div></div><div class="sm-panel-body">@forelse ($key['events'] as $e)<div class="sm-kv"><span><span style="display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: {{ $e->colour() }}; margin-right: 6px;"></span>{{ $e->title }}</span><span>{{ $e->starts_on->format('D j M') }}</span></div>@empty<p class="sm-meta" style="margin: 0;">No events in the next few weeks.</p>@endforelse</div></div>
        </div>

        <div class="sm-panel">
            <div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>{{ $month->format('F Y') }}</h2></div>
                <div class="no-print" style="display: flex; gap: 6px; flex-wrap: wrap;"><a href="{{ route('calendar.index', ['month' => $prev, 'category' => $category]) }}" class="sm-btn sm-btn-sm sm-btn-light">&larr;</a><a href="{{ route('calendar.index') }}" class="sm-btn sm-btn-sm sm-btn-light">Today</a><a href="{{ route('calendar.index', ['month' => $next, 'category' => $category]) }}" class="sm-btn sm-btn-sm sm-btn-light">&rarr;</a>
                    <form method="GET" action="{{ route('calendar.index') }}" style="display: inline;"><input type="hidden" name="month" value="{{ $month->format('Y-m') }}"><select name="category" onchange="this.form.submit()" class="sm-input" style="height: 32px; padding: 0 8px; font-size: 12px;"><option value="">Everything</option>@foreach (config('calendar.categories') as $k => [$l])<option value="{{ $k }}" @selected($category === $k)>{{ $l }}</option>@endforeach</select></form></div></div></div>
            <div class="sm-panel-body" style="padding: 0;"><div class="cal-grid">
                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $h)<div class="cal-h">{{ $h }}</div>@endforeach
                @foreach ($weeks as $week)@foreach ($week as $c)@php $dt = $c['date']; $kind = $c['day']['kind']; @endphp
                    <div class="cal-c {{ $dt->month !== $month->month ? 'dim' : '' }} {{ $dt->isToday() ? 'today' : '' }}" style="background: {{ $tint[$kind] ?? '#fff' }};">
                        <div class="cal-n">{{ $dt->day }}</div>
                        @foreach ($c['entries']->take(3) as $e)<span class="cal-chip" style="background: {{ $e->colour() }};" title="{{ $e->title }}">{{ $e->start_time && ! $e->isMultiDay() ? $e->start_time . ' ' : '' }}{{ $e->title }}</span>@endforeach
                        @if ($c['entries']->count() > 3)<span style="font-size: 10px; color: #5b6b7b;">+{{ $c['entries']->count() - 3 }} more</span>@endif
                    </div>
                @endforeach @endforeach
            </div></div>
            <div class="sm-panel-body" style="display: flex; gap: 14px; flex-wrap: wrap; font-size: 12px; color: #5b6b7b;">@foreach ([['#fdecea', 'No school'], ['#fff6e0', 'Staff only'], ['#e3f0fb', 'Half day'], ['#e8f5e9', 'Extra school day'], ['#f3f5f8', 'Weekend']] as [$bg, $l])<span><span style="display: inline-block; width: 12px; height: 12px; background: {{ $bg }}; border: 1px solid #cfd8e3; margin-right: 4px; vertical-align: middle;"></span>{{ $l }}</span>@endforeach</div>
        </div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>{{ $month->format('F') }} in Detail</h2></div></div><div class="sm-panel-body">
            @forelse ($agenda as $e)<div class="sm-kv"><span><span style="display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: {{ $e->colour() }}; margin-right: 6px;"></span><strong>{{ $e->title }}</strong><br><small>{{ $e->categoryLabel() }}{{ $e->location ? ' · ' . $e->location : '' }}{{ $e->audience === 'staff' ? ' · staff only' : ($e->audience === 'parents' ? ' · parents' : ($e->audience === 'class' ? ' · ' . $e->schoolClass?->name : '')) }}@if ($e->effect === 'half_day') · learners leave at {{ $e->dismissal_time }}@endif @if ($e->description)<br>{{ $e->description }}@endif</small></span><span>{{ $e->whenLabel() }}</span></div>
            @empty<p class="sm-meta" style="margin: 0;">Nothing is planned this month.</p>@endforelse</div></div>

        <div class="sm-panel no-print"><div class="sm-panel-head"><div><h2>Add to My Phone's Calendar</h2><p>This keeps itself up to date when the school changes something.</p></div></div><div class="sm-panel-body">
            <p style="margin: 0 0 8px;">Copy this link and choose "Add calendar from URL" (Google Calendar) or "New Calendar Subscription" (Apple Calendar):</p>
            <input type="text" readonly value="{{ $feed }}" onclick="this.select()" class="sm-input" style="font-size: 12px;">
            <form method="POST" action="{{ route('calendar.feed.reset') }}" style="margin-top: 10px;" onsubmit="return confirm('Make a new link? The old one stops working.')">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Make a New Link</button></form>
            <p class="sm-hint">Anyone with this link can see the events meant for you, so do not share it. You only see events for you, so parents never see staff events.</p></div></div>
    </div></div>
</x-app-layout>
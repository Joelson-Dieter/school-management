@php [$sl, $sb] = $b->statusMeta(); $url = route('transport.trips.mark', [$trip, $b]); $am = $trip->direction === 'am'; @endphp
<div id="b{{ $b->id }}" style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 16px; border-bottom: 1px solid var(--sm-border); {{ in_array($b->status, ['skipped', 'absent'], true) ? 'opacity: .65;' : '' }}">
    <div style="min-width: 0;"><strong style="font-size: 16px;">{{ $b->student->full_name }}</strong><div class="sm-meta">{{ $b->student->section?->schoolClass?->name }} {{ $b->student->section?->name }}</div><span class="sm-badge {{ $sb }}">{{ $sl }}</span>@if ($b->boarded_at && $b->status === 'boarded') <span class="sm-meta">since {{ $b->boarded_at->format('H:i') }}</span>@endif @if ($b->alighted_at && $b->status === 'alighted') <span class="sm-meta">at {{ $b->alighted_at->format('H:i') }}</span>@endif</div>
    @if ($can && $trip->status === 'in_progress')
        <div style="display: flex; gap: 6px; flex: none;">
            @if (in_array($b->status, ['expected', 'absent', 'skipped'], true))
                <button type="button" class="sm-btn" style="padding: 12px 18px; font-size: 15px;" data-mark="board" data-url="{{ $url }}">Boarded</button>
                @if ($b->status === 'expected')<button type="button" class="sm-btn sm-btn-outline" style="padding: 12px 14px;" data-mark="absent" data-url="{{ $url }}">Not here</button>@endif
            @elseif ($b->status === 'boarded')
                <button type="button" class="sm-btn" style="padding: 12px 18px; font-size: 15px;" data-mark="alight" data-url="{{ $url }}">{{ $am ? 'Off at school' : 'Dropped off' }}</button>
                <button type="button" class="sm-btn sm-btn-outline" style="padding: 12px 14px;" data-mark="undo" data-url="{{ $url }}">Undo</button>
            @else
                <button type="button" class="sm-btn sm-btn-outline" style="padding: 12px 14px;" data-mark="undo" data-url="{{ $url }}">Undo</button>
            @endif
        </div>
    @endif
</div>
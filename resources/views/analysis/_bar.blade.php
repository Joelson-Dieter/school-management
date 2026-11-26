@php
    $n = $g['n'] ?? 0;
    $tip = collect(\App\Support\Analysis::BANDS)
        ->map(fn ($label, $code) => $code . ' ' . ($g['bands'][$code] ?? 0))
        ->implode(' · ');
@endphp

<div class="sm-dbar {{ ! empty($large) ? 'is-large' : '' }}" title="{{ $tip }}">
    @if ($n > 0)
        @foreach (['EE' => 'b-ee', 'ME' => 'b-me', 'AE' => 'b-ae', 'BE' => 'b-be'] as $code => $class)
            @php $w = round(($g['bands'][$code] ?? 0) / $n * 100, 1); @endphp
            @if ($w > 0)
                <span class="{{ $class }}" style="width: {{ $w }}%"></span>
            @endif
        @endforeach
    @endif
</div>
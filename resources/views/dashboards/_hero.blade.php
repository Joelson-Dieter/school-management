<div class="sm-hero">
    <div>
        <h1>{{ $greeting }}, {{ $firstName }}</h1>
        <p>{{ $subtitle }}</p>

        @if (! empty($chips))
            <div class="sm-hero-chips">
                @foreach ($chips as $chip)
                    <span>{{ $chip }}</span>
                @endforeach
            </div>
        @endif
    </div>

    @if (! empty($action))
        <a href="{{ $action['url'] }}" class="sm-btn sm-btn-light">{{ $action['label'] }}</a>
    @endif
</div>
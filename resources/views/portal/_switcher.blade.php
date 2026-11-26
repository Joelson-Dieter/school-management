@if ($children->count() > 1)
    <div class="sm-tabs no-print">
        @foreach ($children as $c)
            <a href="{{ route($routeName, array_merge(['student' => $c->id], $extra ?? [])) }}"
               class="sm-tab {{ $c->id === $student->id ? 'is-active' : '' }}">{{ $c->first_name }}</a>
        @endforeach
    </div>
@endif
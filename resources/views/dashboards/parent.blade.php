@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            @include('dashboards._top')

            @if ($children->isEmpty())
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No learners are linked to your account yet</h3>
                        <p>Please contact the school office so your children can be linked to this login.</p>
                    </div>
                </div>
            @else

                @include('dashboards._hero', [
                    'subtitle' => now()->format('l, d F Y'),
                    'chips'    => array_filter([
                        $child->section?->schoolClass?->name . ' ' . $child->section?->name,
                        $child->admission_no,
                        'Term ' . $o['term'] . ', ' . $o['year'],
                    ]),
                    'action'   => ['url' => route('portal.report', $child), 'label' => "{$child->first_name}'s Report Card"],
                ])
                @include('portal._latest_notice')
                @if ($children->count() > 1)
                    <div class="sm-tabs">
                        @foreach ($children as $c)
                            @php $owed = (float) ($balances[$c->id] ?? 0); @endphp
                            <a href="{{ route('dashboard', ['child' => $c->id]) }}"
                               class="sm-tab {{ $c->id === $child->id ? 'is-active' : '' }}">
                                {{ $c->first_name }}
                                <small>{{ $owed > 0 ? Money::format($owed, false) . ' due' : 'paid up' }}</small>
                            </a>
                        @endforeach
                    </div>
                @endif

                @include('dashboards._child', ['student' => $child, 'o' => $o, 'showFees' => true])

            @endif

        </div>
    </div>
</x-app-layout>
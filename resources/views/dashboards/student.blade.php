<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            @include('dashboards._top')

            @if (! $child)
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>Your account is not linked to a learner record</h3>
                        <p>Please ask the school office to connect your login to your learner profile.</p>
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
                    'action'   => ['url' => route('portal.report', $child), 'label' => 'My Report Card'],
                ])

                @include('dashboards._child', ['student' => $child, 'o' => $o, 'showFees' => false])

            @endif

        </div>
    </div>
</x-app-layout>
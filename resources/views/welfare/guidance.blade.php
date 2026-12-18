<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Learner Support Notes</h1><p class="sm-subtitle">What you need to know to keep your learners safe and help them learn. This is confidential: do not share it with other learners or families.</p></div></div>

        @include('welfare._nav')
        @include('fees._alerts')

        @forelse ($learners as $l)
            @php $s = $l['student']; $p = $l['profile']; @endphp
            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>{{ $s->full_name }}</h2><p>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }} · {{ $s->admission_no }}</p></div></div>
                <div class="sm-panel-body">
                    @if ($p && $p->hasMedicalAlert())<div class="sm-alert" style="margin: 0 0 12px;"><div><strong>Medical alert.</strong> {{ collect([$p->allergies, $p->conditions, $p->medication])->filter()->implode(' · ') }}</div></div>@endif
                    @foreach ($l['guidance'] as $g)<div class="sm-note" style="margin: 0 0 10px;">{{ $g }}</div>@endforeach
                    @if ($p)
                        @if ($p->accommodations)<div class="sm-kv"><span>In the classroom</span><span style="white-space: pre-line; max-width: 62%; text-align: left;">{{ $p->accommodations }}</span></div>@endif
                        @if ($p->special_needs)<div class="sm-kv"><span>Learning needs</span><span>{{ $p->special_needs }}</span></div>@endif
                        @if ($p->collection_restrictions)<div class="sm-kv"><span>Who may collect them</span><span style="white-space: pre-line; max-width: 62%; text-align: left;">{{ $p->collection_restrictions }}</span></div>@endif
                        @if ($p->emergency_phone)<div class="sm-kv"><span>Emergency contact</span><span>{{ $p->emergency_name }} · {{ $p->emergency_phone }}</span></div>@endif
                    @endif
                </div>
            </div>
        @empty
            <div class="sm-panel"><div class="sm-empty"><h3>Nothing to know right now</h3><p>When the welfare team shares guidance or medical information about a learner you teach, it appears here.</p></div></div>
        @endforelse
    </div></div>
</x-app-layout>
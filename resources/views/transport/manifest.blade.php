<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $route->name }}: {{ $am ? 'Morning' : 'Afternoon' }} List</h1><p class="sm-subtitle">{{ $date->format('l, d F Y') }} · {{ $route->vehicle?->label() ?? 'no bus' }} · driver {{ $route->driver?->name ?? '-' }}{{ $route->conductor ? ' · conductor ' . $route->conductor->name : '' }}</p></div><button type="button" class="sm-btn no-print" onclick="window.print()">Print</button></div>
        <div class="sm-note no-print" style="margin: 0 0 18px;">Print this as a back-up in case a phone fails. It shows who is expected at each stop today and who may collect them.</div>
        @php $shown = 0; @endphp
        @foreach ($stops as $rs)
            @php $list = $enrols->filter(fn ($e) => (int) ($am ? $e->pickup_stop_id : $e->drop_stop_id) === $rs->stop_id)->sortBy(fn ($e) => $e->student->first_name); $shown += $list->count(); @endphp
            <div class="sm-panel" style="page-break-inside: avoid;"><div class="sm-panel-head"><div><h2>{{ $loop->iteration }}. {{ $rs->stop->name }}</h2><p>{{ $am ? $rs->am_time : $rs->pm_time }} · {{ $list->count() }} {{ $list->count() === 1 ? 'learner' : 'learners' }}</p></div></div>
                <div class="sm-table-wrap"><table class="sm-table" style="min-width: 560px;"><thead><tr><th style="width: 30px;"></th><th>Learner</th><th>Class</th><th>{{ $am ? 'Parent phone' : 'May collect' }}</th></tr></thead>
                    <tbody>@forelse ($list as $e)@php $s = $e->student; $skip = in_array($s->id, $skip_ids = $skips, true); @endphp
                        <tr style="{{ $skip ? 'opacity: .5; text-decoration: line-through;' : '' }}"><td>☐</td><td><strong>{{ $s->full_name }}</strong>{{ $skip ? ' (not travelling today)' : '' }}</td><td>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}</td>
                            <td>@if ($am){{ $s->guardian_phone ?: $s->guardians->first()?->phone }}@else @forelse ($pickers[$s->id] ?? [] as $p){{ $p->name }} ({{ $p->relationship }} {{ $p->phone }})@if (! $loop->last), @endif @empty {{ $s->guardian_name }} {{ $s->guardian_phone }} @endforelse @endif</td></tr>
                    @empty<tr><td colspan="4" class="sm-meta">Nobody at this stop.</td></tr>@endforelse</tbody></table></div></div>
        @endforeach
        <p class="sm-meta">{{ $shown }} learners on the list. Seats: {{ $route->vehicle?->seats ?? '-' }}.</p>
    </div></div>
</x-app-layout>
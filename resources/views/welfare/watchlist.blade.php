<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Attendance Watchlist</h1><p class="sm-subtitle">Learners with {{ $min }} or more unexcused absences in the last 30 days and no open attendance case.</p></div></div>

        @include('welfare._nav')
        @include('fees._alerts')

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 700px;">
            <thead><tr><th>Learner</th><th>Class</th><th class="sm-num">Absences (30 days)</th><th>Last absent</th><th></th></tr></thead>
            <tbody>
                @forelse ($rows as $r)
                    @php $s = $students[$r->id] ?? null; @endphp
                    @if ($s)<tr>
                        <td><strong>{{ $s->full_name }}</strong><div class="sm-meta">{{ $s->admission_no }}</div></td>
                        <td>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}</td>
                        <td class="sm-num sm-total">{{ $r->absences }}</td>
                        <td>{{ \Carbon\Carbon::parse($r->last_absent)->format('d M Y') }}</td>
                        <td><a href="{{ route('concerns.create', ['student' => $s->id, 'category' => 'attendance', 'note' => $r->absences . ' unexcused absences in the last 30 days, most recently on ' . \Carbon\Carbon::parse($r->last_absent)->format('j M Y') . '.']) }}" class="sm-btn sm-btn-sm">Raise a Concern</a></td>
                    </tr>@endif
                @empty
                    <tr><td colspan="5"><div class="sm-empty"><h3>No one is on the watchlist</h3><p>Learners appear here when they are absent often and no attendance case is open.</p></div></td></tr>
                @endforelse
            </tbody></table></div></div>
        <div class="sm-howto">Absences marked <em>excused</em> are not counted. A learner with repeated absences may be unwell, caring for someone, or facing a problem at home, so the first step is to find out, not to punish.</div>
    </div></div>
</x-app-layout>
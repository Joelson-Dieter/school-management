@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $programme->name }}</h1><p class="sm-subtitle">Sponsor: <a href="{{ route('donors.show', $programme->sponsor) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $programme->sponsor->name }}</a> · covers {{ $programme->coversLabel() }} · {{ $programme->status }}</p></div>
            <div class="sm-header-actions"><a href="{{ route('sponsor.index') }}" class="sm-btn sm-btn-outline">Sponsorship</a>
                <a href="{{ route('sponsor.report', [$programme, 'term' => $term, 'year' => $year]) }}" target="_blank" class="sm-btn sm-btn-outline">Sponsor Report PDF (Term {{ $term }})</a>
                @if ($canManage)<a href="{{ route('sponsor.programmes.edit', $programme) }}" class="sm-btn sm-btn-outline">Edit</a>@endif
                <a href="{{ route('sponsor.create', ['programme' => $programme->id]) }}" class="sm-btn">Propose a Learner</a></div></div>
        @include('donors._nav')
        @include('fees._alerts')

        <div class="sm-stats" style="grid-template-columns: repeat(3, 1fr);">
            <div class="sm-stat"><div><p class="sm-stat-label">Due From the Sponsor, All Terms (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($totals['due'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Paid (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($totals['paid'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Still Owed (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($totals['due'] - $totals['paid'], false) }}</p></div></div>
        </div>
        @if ($programme->description)<div class="sm-note" style="margin: 0 0 22px;">{{ $programme->description }}</div>@endif

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;">
            <thead><tr><th>Learner</th><th>Class</th><th class="sm-num">Per term</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($sponsorships as $s)@php [$l, $b] = $s->statusMeta(); @endphp
                    <tr><td><a href="{{ route('sponsor.show', $s) }}" class="sm-name" style="text-decoration: none;">{{ $s->student->full_name }}</a><div class="sm-meta">{{ $s->number }}</div></td>
                        <td>{{ $s->student->section?->schoolClass?->name }} {{ $s->student->section?->name }}</td>
                        <td class="sm-num">{{ $s->fee_percent ? $s->fee_percent . '% of fees' : Money::format($s->amount_per_term, false) }}</td>
                        <td><span class="sm-badge {{ $b }}">{{ $l }}</span></td>
                        <td><a href="{{ route('sponsor.show', $s) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>
                @empty
                    <tr><td colspan="5"><div class="sm-empty"><h3>No learners yet</h3><p>Propose the learners this sponsor will support.</p></div></td></tr>
                @endforelse
            </tbody></table></div></div>
    </div></div>
</x-app-layout>
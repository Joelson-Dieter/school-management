@php use App\Support\Money; $bySponsor = $rows->groupBy(fn ($t) => $t->sponsorship->programme->income_payer_id); @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Sponsor Dues and Payments</h1><p class="sm-subtitle">What each sponsor owes for Term {{ $term }}, {{ $year }}, and what has been paid.</p></div>
            <div class="sm-header-actions no-print">@foreach ([1, 2, 3] as $t)<a href="{{ route('sponsor.dues', ['term' => $t, 'year' => $year]) }}" class="sm-btn {{ $t === $term ? '' : 'sm-btn-outline' }}">Term {{ $t }}</a>@endforeach @if ($canPay)<a href="{{ route('sponsor.payment') }}" class="sm-btn">Record a Sponsor Payment</a>@endif</div></div>
        @include('donors._nav')
        @include('fees._alerts')

        <form method="POST" action="{{ route('sponsor.generate') }}" class="sm-panel no-print">@csrf<input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="term" value="{{ $term }}">
            <div class="sm-panel-body" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;"><div><strong>Generate the dues for Term {{ $term }}, {{ $year }}</strong><p class="sm-meta" style="margin: 2px 0 0;">Creates what each sponsor owes for each active sponsored learner. Safe to run again: learners that already have a due are skipped. A percentage needs the learner's invoice to exist first.</p></div>@if ($canPay)<button type="submit" class="sm-btn sm-btn-outline">Generate Dues</button>@endif</div></form>

        <div class="sm-stats" style="grid-template-columns: repeat(3, 1fr);">
            <div class="sm-stat"><div><p class="sm-stat-label">Due (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($totals['due'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Paid (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($totals['paid'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Still Owed (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($totals['due'] - $totals['paid'], false) }}</p></div></div>
        </div>

        @forelse ($bySponsor as $sponsorId => $items)@php $sponsor = $items->first()->sponsorship->programme->sponsor; $owed = $items->sum(fn ($t) => $t->outstanding()); @endphp
            <div class="sm-panel"><div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>{{ $sponsor->name }}</h2><p>{{ $items->count() }} {{ $items->count() === 1 ? 'learner' : 'learners' }} · owes KES {{ number_format($owed, 2) }}</p></div>@if ($canPay && $owed > 0)<a href="{{ route('sponsor.payment', ['sponsor' => $sponsorId]) }}" class="sm-btn sm-btn-sm sm-btn-light">Record Payment</a>@endif</div></div>
                <div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;"><thead><tr><th>Learner</th><th>Programme</th><th class="sm-num">Due</th><th class="sm-num">Paid</th><th>Status</th></tr></thead>
                    <tbody>@foreach ($items as $t)<tr><td><a href="{{ route('sponsor.show', $t->sponsorship) }}" class="sm-name" style="text-decoration: none;">{{ $t->sponsorship->student->full_name }}</a><div class="sm-meta">{{ $t->sponsorship->student->section?->schoolClass?->name }} {{ $t->sponsorship->student->section?->name }}</div></td><td>{{ $t->sponsorship->programme->name }}</td><td class="sm-num">{{ Money::format($t->due, false) }}</td><td class="sm-num">{{ Money::format($t->applied, false) }}</td><td>{{ ucfirst($t->status) }}</td></tr>@endforeach</tbody></table></div></div>
        @empty
            <div class="sm-panel"><div class="sm-empty"><h3>No dues for this term</h3><p>Click Generate Dues once learners are sponsored and approved.</p></div></div>
        @endforelse
    </div></div>
</x-app-layout>
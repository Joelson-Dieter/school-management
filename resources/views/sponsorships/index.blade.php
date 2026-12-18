@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Sponsorship</h1><p class="sm-subtitle">Sponsors who pay for learners' fees, meals and other costs, and the learners they support.</p></div>
            <div class="sm-header-actions"><a href="{{ route('sponsor.dues') }}" class="sm-btn sm-btn-outline">Dues and Payments</a><a href="{{ route('sponsor.create') }}" class="sm-btn sm-btn-outline">Propose a Learner</a>@if ($canManage)<a href="{{ route('sponsor.programmes.create') }}" class="sm-btn">New Programme</a>@endif</div></div>
        @include('donors._nav')
        @include('fees._alerts')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Learners Sponsored</p><p class="sm-stat-value">{{ $stats['active'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Waiting for Approval</p><p class="sm-stat-value">{{ $stats['proposed'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Owed by Sponsors (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($stats['owed'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Open Dues</p><p class="sm-stat-value">{{ $stats['owed_count'] }}</p></div></div>
        </div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Programmes</h2></div></div><div class="sm-table-wrap"><table class="sm-table" style="min-width: 720px;">
            <thead><tr><th>Programme</th><th>Sponsor</th><th>Covers</th><th class="sm-num">Per learner a term</th><th>Learners</th><th></th></tr></thead>
            <tbody>@forelse ($programmes as $p)<tr style="{{ $p->status === 'closed' ? 'opacity: .55;' : '' }}"><td><a href="{{ route('sponsor.programmes.show', $p) }}" class="sm-name" style="text-decoration: none;">{{ $p->name }}</a></td><td>{{ $p->sponsor->name }}</td><td>{{ $p->coversLabel() }}</td><td class="sm-num">{{ $p->amount_per_learner > 0 ? Money::format($p->amount_per_learner, false) : '-' }}</td><td>{{ $p->active_count }}{{ $p->max_learners ? ' of ' . $p->max_learners : '' }}</td><td><a href="{{ route('sponsor.programmes.show', $p) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>
            @empty<tr><td colspan="6"><div class="sm-empty"><h3>No programmes yet</h3><p>A programme is an agreement with a sponsor, for example a church paying fees for ten learners.</p></div></td></tr>@endforelse</tbody></table></div></div>

        <form method="GET" action="{{ route('sponsor.index') }}" class="sm-panel"><div class="sm-filters" style="grid-template-columns: 2fr 1fr auto;"><input type="text" name="q" value="{{ request('q') }}" placeholder="Learner name or admission number..." class="sm-input"><select name="status" class="sm-input"><option value="">Current</option>@foreach (\App\Models\Sponsorship::STATUSES as $k => [$l])<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select><button type="submit" class="sm-btn">Filter</button></div></form>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 820px;">
            <thead><tr><th>Sponsorship</th><th>Learner</th><th>Programme</th><th class="sm-num">Per term</th><th>Status</th><th></th></tr></thead>
            <tbody>@forelse ($sponsorships as $s)@php [$l, $b] = $s->statusMeta(); @endphp<tr><td><a href="{{ route('sponsor.show', $s) }}" class="sm-name" style="text-decoration: none;">{{ $s->number }}</a></td><td>{{ $s->student->full_name }}<div class="sm-meta">{{ $s->student->section?->schoolClass?->name }} {{ $s->student->section?->name }}</div></td><td>{{ $s->programme->name }}<div class="sm-meta">{{ $s->programme->sponsor->name }}</div></td><td class="sm-num">{{ $s->fee_percent ? $s->fee_percent . '% of fees' : Money::format($s->amount_per_term, false) }}</td><td><span class="sm-badge {{ $b }}">{{ $l }}</span></td><td><a href="{{ route('sponsor.show', $s) }}" class="sm-btn sm-btn-sm {{ $s->status === 'proposed' ? '' : 'sm-btn-outline' }}">{{ $s->status === 'proposed' ? 'Review' : 'Open' }}</a></td></tr>
            @empty<tr><td colspan="6"><div class="sm-empty"><h3>No sponsorships</h3></div></td></tr>@endforelse</tbody></table></div>
            @if ($sponsorships->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $sponsorships->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $sponsorships->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $sponsorships->currentPage() }} of {{ $sponsorships->lastPage() }}</span><a href="{{ $sponsorships->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $sponsorships->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif</div>
    </div></div>
</x-app-layout>
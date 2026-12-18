@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Donors</h1><p class="sm-subtitle">The people and organisations who give to the school, and how we look after the relationship.</p></div>
            @if ($canManage)<a href="{{ route('donors.create') }}" class="sm-btn">Add a Donor</a>@endif</div>

        @include('donors._nav')
        @include('fees._alerts')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Given in {{ now()->year }} (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($stats['raised'], false) }}</p><p class="sm-meta" style="margin: 2px 0 0;">last year {{ Money::format($stats['last_year'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Donors</p><p class="sm-stat-value">{{ $stats['donors'] }}</p><p class="sm-meta" style="margin: 2px 0 0;">{{ $stats['new'] }} new this year</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Pledged, Not Yet Received (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($stats['pledged'], false) }}</p><p class="sm-meta" style="margin: 2px 0 0;">{{ $stats['overdue'] }} overdue</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Lapsed (no gift in 12 months)</p><p class="sm-stat-value">{{ $stats['lapsed'] }}</p></div></div>
        </div>

        @if ($followups > 0)<div class="sm-alert"><div>{{ $followups }} {{ $followups === 1 ? 'follow-up is' : 'follow-ups are' }} due. <a href="{{ route('donors.index', ['followups' => 1]) }}">See them</a>.</div></div>@endif

        @if ($canManage && $existing->isNotEmpty())
            <details class="sm-panel"><summary class="sm-panel-summary">Add an existing person or organisation as a donor</summary>
                <form method="POST" action="{{ route('donors.mark') }}" class="sm-inline-form" style="border-bottom: none; display: flex; gap: 8px;">@csrf
                    <select name="payer_id" class="sm-input">@foreach ($existing as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach</select><button type="submit" class="sm-btn">Add</button></form></details>
        @endif

        <form method="GET" action="{{ route('donors.index') }}" class="sm-panel">
            <div class="sm-filters" style="grid-template-columns: 1.6fr 1.2fr 1fr 1.2fr 1.1fr auto;">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, contact, phone or email..." class="sm-input">
                <select name="type" class="sm-input"><option value="">Any type</option>@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
                <input type="text" name="tag" value="{{ request('tag') }}" placeholder="Tag" class="sm-input">
                <select name="manager" class="sm-input"><option value="">Any manager</option>@foreach ($managers as $m)<option value="{{ $m->id }}" @selected((int) request('manager') === $m->id)>{{ $m->name }}</option>@endforeach</select>
                <select name="sort" class="sm-input"><option value="given" @selected(request('sort', 'given') === 'given')>Most given</option><option value="recent" @selected(request('sort') === 'recent')>Most recent gift</option><option value="name" @selected(request('sort') === 'name')>Name</option></select>
                <button type="submit" class="sm-btn">Filter</button>
            </div>
            <div style="padding: 0 24px 14px; display: flex; gap: 18px;"><label class="sm-check"><input type="checkbox" name="lapsed" value="1" @checked(request()->boolean('lapsed'))> Lapsed</label><label class="sm-check"><input type="checkbox" name="consent" value="1" @checked(request()->boolean('consent'))> Agreed to updates</label><label class="sm-check"><input type="checkbox" name="followups" value="1" @checked(request()->boolean('followups'))> Follow-up due</label></div>
        </form>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 900px;">
            <thead><tr><th>Donor</th><th>Type</th><th class="sm-num">Given (KES)</th><th class="sm-num">Gifts</th><th>Last gift</th><th>Manager</th><th></th></tr></thead>
            <tbody>
                @forelse ($donors as $d)
                    <tr style="{{ $d->active ? '' : 'opacity: .55;' }}">
                        <td><a href="{{ route('donors.show', $d) }}" class="sm-name" style="text-decoration: none;">{{ $d->name }}</a>@if ($d->isAnonymous())<span class="sm-badge sm-badge-suspended" style="margin-left: 6px;">Anonymous</span>@endif<div class="sm-meta">{{ $d->contact_person }} {{ $d->tags ? '· ' . $d->tags : '' }}</div></td>
                        <td>{{ $types[$d->type] ?? $d->type }}</td>
                        <td class="sm-num sm-total">{{ Money::format($d->given ?? 0, false) }}</td><td class="sm-num">{{ $d->gifts ?? 0 }}</td>
                        <td>{{ $d->last_gift ? \Carbon\Carbon::parse($d->last_gift)->format('d M Y') : '-' }}</td><td>{{ $d->manager?->name ?? '-' }}</td>
                        <td><a href="{{ route('donors.show', $d) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="sm-empty"><h3>No donors</h3><p>Add the people and organisations who give to the school.</p></div></td></tr>
                @endforelse
            </tbody></table></div>
            @if ($donors->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $donors->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $donors->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $donors->currentPage() }} of {{ $donors->lastPage() }}</span><a href="{{ $donors->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $donors->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
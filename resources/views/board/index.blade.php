@php use App\Support\Money; $d = $statement?->data; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Board Portal</h1><p class="sm-subtitle">{{ $member ? $member->position . ($member->represents ? ' · ' . $member->represents : '') . ' · ' : '' }}Documents the school has shared with the board.</p></div></div>

        @include('board._nav')
        @include('fees._alerts')

        @if ($preview)<div class="sm-note" style="margin: 0 0 18px;">You are previewing the portal as staff. Board members see exactly this.</div>@endif
        <div class="sm-note" style="margin: 0 0 22px;">These documents are confidential and are for board members only. Please do not share or forward them. Every download is recorded.</div>

        @if ($d)
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>At a Glance</h2><p>From the approved financial statement for Term {{ $statement->term }}, {{ $statement->year }} (version {{ $statement->version }}){{ ! empty($d['meta']['interim']) ? ', interim' : '' }}</p></div></div>
                <div class="sm-panel-body"><div class="sm-stats" style="margin: 0;">
                    <div class="sm-stat"><div><p class="sm-stat-label">Income (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($d['summary']['income_total'], false) }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Paid Out (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($d['summary']['paid_out'], false) }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">{{ $d['summary']['net'] >= 0 ? 'Surplus' : 'Deficit' }} (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format(abs($d['summary']['net']), false) }}</p></div></div>
                    <div class="sm-stat"><div><p class="sm-stat-label">Cash at End (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($d['summary']['closing'], false) }}</p></div></div>
                </div>
                <p class="sm-meta" style="margin: 12px 0 0;">Fee collection {{ ($d['ratios']['fee_rate'] ?? null) !== null ? $d['ratios']['fee_rate'] . '%' : '-' }} of fees billed · {{ ($d['ratios']['budget_used'] ?? null) !== null ? $d['ratios']['budget_used'] . '% of budget used' : 'no budget set' }}.
                    @if ($statementDoc)<a href="{{ route('board.download', $statementDoc) }}" style="color: var(--sm-primary); font-weight: 600;">Download the full statement (PDF)</a>@endif</p></div></div>
        @endif

        @if ($unread->isNotEmpty())
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>New for You</h2><p>Not downloaded yet</p></div></div><div class="sm-panel-body">
                @foreach ($unread as $doc)<div class="sm-kv"><span><strong>{{ $doc->title }}</strong><br><small>{{ $doc->categoryLabel() }} · published {{ $doc->published_at?->format('d M Y') }}</small></span><span><a href="{{ route('board.download', $doc) }}" class="sm-btn sm-btn-sm">Download</a></span></div>@endforeach</div></div>
        @endif

        <div class="sm-panel"><div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>Latest Documents</h2></div><a href="{{ route('board.documents') }}" class="sm-btn sm-btn-sm sm-btn-light">See All</a></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;"><tbody>
                @forelse ($recent as $doc)<tr><td><strong>{{ $doc->title }}</strong>@unless (in_array($doc->id, $downloaded, true))<span class="sm-badge sm-badge-active" style="margin-left: 6px;">New</span>@endunless<div class="sm-meta">{{ $doc->summary }}</div></td><td>{{ $doc->categoryLabel() }}</td><td>{{ $doc->published_at?->format('d M Y') }}</td><td><a href="{{ route('board.download', $doc) }}" class="sm-btn sm-btn-sm sm-btn-outline">Download</a></td></tr>
                @empty<tr><td><div class="sm-empty"><h3>Nothing has been shared yet</h3><p>The school will publish statements, reports and papers here.</p></div></td></tr>@endforelse</tbody></table></div></div>
    </div></div>
</x-app-layout>
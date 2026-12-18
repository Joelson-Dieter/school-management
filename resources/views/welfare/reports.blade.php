@php $show = $r['show']; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Welfare Report</h1><p class="sm-subtitle">Counts only, never names. {{ $r['suppress'] ? 'Numbers of one or two are hidden as "<3" to protect learners.' : 'Exact numbers: do not share outside the welfare team.' }}</p></div>
            <div class="sm-header-actions no-print"><a href="{{ route('welfare.reports', $r['suppress'] ? ['exact' => 1] : []) }}" class="sm-btn sm-btn-outline">{{ $r['suppress'] ? 'Show Exact Numbers' : 'Board Version' }}</a><button type="button" class="sm-btn" onclick="window.print()">Print</button></div></div>

        @include('welfare._nav')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Open Cases</p><p class="sm-stat-value">{{ $show($r['open']) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Learners Supported Now</p><p class="sm-stat-value">{{ $show($r['learners']) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Reviews Overdue</p><p class="sm-stat-value">{{ $show($r['overdue']) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Cases Ever Opened</p><p class="sm-stat-value">{{ $show($r['total']) }}</p></div></div>
        </div>

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>By Category</h2></div></div><div class="sm-panel-body">
                @forelse ($r['category'] as $c)<div class="sm-kv"><span>{{ $c['label'] }}</span><span>{{ $show($c['n']) }}</span></div>@empty<p class="sm-meta" style="margin: 0;">No cases.</p>@endforelse</div></div>
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>By Level, Priority and Status</h2></div></div><div class="sm-panel-body">
                @foreach (['level' => 'Level', 'priority' => 'Priority', 'status' => 'Status'] as $k => $title)
                    <p class="sm-detail-label" style="margin: 8px 0 2px;">{{ $title }}</p>
                    @foreach ($r[$k] as $name => $n)<div class="sm-kv"><span>{{ ucfirst($name) }}</span><span>{{ $show((int) $n) }}</span></div>@endforeach
                @endforeach</div></div>
        </div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Term by Term</h2></div></div><div class="sm-table-wrap"><table class="sm-table" style="min-width: 520px;">
            <thead><tr><th>Term</th><th class="sm-num">Concerns raised</th><th class="sm-num">Cases opened</th><th class="sm-num">Cases closed</th></tr></thead>
            <tbody>@foreach ($r['terms'] as $t)<tr><td>{{ $t['label'] }}</td><td class="sm-num">{{ $show($t['concerns']) }}</td><td class="sm-num">{{ $show($t['opened']) }}</td><td class="sm-num">{{ $show($t['closed']) }}</td></tr>@endforeach</tbody></table></div></div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>How Quickly</h2></div></div><div class="sm-panel-body">
            <div class="sm-kv"><span>Average time for a concern to be reviewed</span><span>{{ $r['avg_triage'] !== null ? $r['avg_triage'] . ' hours' : 'No data yet' }}</span></div>
            <div class="sm-kv"><span>Average length of a closed case</span><span>{{ $r['avg_close'] !== null ? $r['avg_close'] . ' days' : 'No data yet' }}</span></div>
        </div></div>
    </div></div>
</x-app-layout>
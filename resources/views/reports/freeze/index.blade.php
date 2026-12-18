<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Report Freeze</h1><p class="sm-subtitle">Once report cards are published, their marks, comments and attendance are frozen. Changes need an approved correction.</p></div>
            <div class="sm-header-actions no-print">@foreach ([1, 2, 3] as $t)<a href="{{ route('freeze.index', ['term' => $t, 'year' => $year]) }}" class="sm-btn {{ $t === $term ? '' : 'sm-btn-outline' }}">Term {{ $t }}</a>@endforeach</div></div>

        @include('fees._alerts')

        @foreach ($broken as $b)<div class="sm-alert"><div><strong>Data changed outside a correction:</strong> Term {{ $b->term }}, {{ $b->year }}, {{ $b->schoolClass->name }}. <a href="{{ route('freeze.show', $b) }}">Look into it</a>.</div></div>@endforeach

        @if ($isApprover && $unfrozen > 0)
            <div class="sm-alert"><div>{{ $unfrozen }} published {{ $unfrozen === 1 ? 'grade is' : 'grades are' }} not frozen yet.
                <form method="POST" action="{{ route('freeze.published') }}" style="display: inline;">@csrf<button type="submit" class="sm-btn sm-btn-sm">Freeze All Published</button></form></div></div>
        @endif

        @if ($waiting->isNotEmpty())
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Corrections Waiting for Approval</h2></div></div><div class="sm-panel-body">
                @foreach ($waiting as $w)<div class="sm-kv"><span><strong>{{ $w->freeze->schoolClass->name }}, Term {{ $w->freeze->term }} {{ $w->freeze->year }}</strong><br><small>{{ $w->requester?->name }} · {{ $w->scopeLabel() }} · {{ \Illuminate\Support\Str::limit($w->reason, 90) }}</small></span><span><a href="{{ route('freeze.override', $w) }}" class="sm-btn sm-btn-sm">Review</a></span></div>@endforeach</div></div>
        @endif

        <form method="POST" action="{{ route('freeze.freeze') }}" class="sm-panel">@csrf<input type="hidden" name="term" value="{{ $term }}"><input type="hidden" name="year" value="{{ $year }}">
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 860px;">
                <thead><tr>@if ($isApprover)<th style="width: 36px;"></th>@endif<th>Grade</th><th>Published</th><th>Frozen</th><th class="sm-num">Revision</th><th>Correction</th><th></th></tr></thead>
                <tbody>
                    @foreach ($rows as $r)@php $f = $r['freeze']; $o = $r['open']; @endphp
                        <tr>@if ($isApprover)<td>@unless ($f)<input type="checkbox" name="classes[]" value="{{ $r['class']->id }}" style="width: 16px; height: 16px; accent-color: var(--sm-primary);">@endunless</td>@endif
                            <td><strong>{{ $r['class']->name }}</strong></td>
                            <td>{!! $r['pub'] ? '<span class="sm-badge sm-badge-graduated">Published</span><div class="sm-meta">' . $r['pub']->published_at?->format('d M Y') . '</div>' : '<span class="sm-meta">No</span>' !!}</td>
                            <td>{!! $f ? '<span class="sm-badge sm-badge-active">Frozen</span><div class="sm-meta">' . $f->frozen_at->format('d M Y') . ($f->integrity_ok ? '' : ' · <span class="sm-over">data changed</span>') . '</div>' : '<span class="sm-meta">Not frozen</span>' !!}</td>
                            <td class="sm-num">{{ $f?->revision ?? '-' }}</td>
                            <td>@if ($o)<a href="{{ route('freeze.override', $o) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $o->statusMeta()[0] }}</a>@else<span class="sm-meta">None</span>@endif</td>
                            <td>@if ($f)<a href="{{ route('freeze.show', $f) }}" class="sm-btn sm-btn-sm {{ $r['canRequest'] && ! $o ? '' : 'sm-btn-outline' }}">{{ $r['canRequest'] && ! $o ? 'Request a Correction' : 'Open' }}</a>@endif</td></tr>
                    @endforeach
                </tbody></table></div>
            @if ($isApprover)<div class="sm-form-footer"><span class="sm-meta" style="margin-right: auto;">Freeze a grade before it is published, if you need to.</span><button type="submit" class="sm-btn sm-btn-outline">Freeze the Ticked Grades</button></div>@endif
        </form>

        @if ($mine->isNotEmpty())<div class="sm-panel"><div class="sm-panel-head"><div><h2>My Requests</h2></div></div><div class="sm-panel-body">@foreach ($mine as $m)@php [$l, $b] = $m->statusMeta(); @endphp<div class="sm-kv"><span><a href="{{ route('freeze.override', $m) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $m->freeze->schoolClass->name }}, Term {{ $m->freeze->term }} {{ $m->freeze->year }}</a><br><small>{{ $m->scopeLabel() }}</small></span><span class="sm-badge {{ $b }}">{{ $l }}</span></div>@endforeach</div></div>@endif
    </div></div>
</x-app-layout>
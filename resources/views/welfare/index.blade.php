<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Learner Welfare</h1><p class="sm-subtitle">Concerns, cases and support. Everything here is confidential.</p></div>
            <div class="sm-header-actions"><a href="{{ route('concerns.create') }}" class="sm-btn sm-btn-outline">Raise a Concern</a><a href="{{ route('cases.create') }}" class="sm-btn">Open a Case</a></div></div>

        @include('welfare._nav')
        @include('fees._alerts')

        @if ($noLead)
            <div class="sm-alert"><div><strong>No designated safeguarding lead is set.</strong> Safeguarding concerns will go to the headteacher only. @role('admin|headteacher')<a href="{{ route('welfare.team') }}">Choose one under Welfare Team</a>.@endrole</div></div>
        @endif

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Concerns to Review</p><p class="sm-stat-value">{{ $stats['untriaged'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Open Cases</p><p class="sm-stat-value">{{ $stats['open'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">High Priority</p><p class="sm-stat-value">{{ $stats['critical'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Reviews Due This Week</p><p class="sm-stat-value">{{ $stats['reviews'] }}</p></div></div>
        </div>

        @if ($stats['old'] > 0)<div class="sm-alert"><div>{{ $stats['old'] }} {{ $stats['old'] === 1 ? 'concern has' : 'concerns have' }} been waiting for review for more than {{ config('welfare.triage_hours') }} hours. <a href="{{ route('concerns.index') }}">Review now</a>.</div></div>@endif
        @if ($stats['overdue'] > 0)<div class="sm-alert"><div>{{ $stats['overdue'] }} case {{ $stats['overdue'] === 1 ? 'review is' : 'reviews are' }} overdue. <a href="{{ route('cases.index', ['review' => 1]) }}">See them</a>.</div></div>@endif

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;">
                <div class="sm-panel-head"><div><h2>Waiting for Review</h2><p>Oldest first</p></div></div>
                <div class="sm-panel-body">
                    @forelse ($untriaged as $c)
                        <div class="sm-kv"><span><a href="{{ route('concerns.show', $c) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $c->number }}</a> {{ $c->immediate_danger ? '· URGENT' : '' }}<br><small>{{ $c->student->full_name }} · {{ $c->categoryLabel() }}</small></span><span>{{ $c->created_at->diffForHumans() }}</span></div>
                    @empty<p class="sm-meta" style="margin: 0;">Nothing is waiting.</p>@endforelse
                </div>
            </div>
            <div class="sm-panel" style="margin-bottom: 0;">
                <div class="sm-panel-head"><div><h2>Reviews Due</h2><p>Within 7 days or overdue</p></div></div>
                <div class="sm-panel-body">
                    @forelse ($reviews as $c)
                        <div class="sm-kv"><span><a href="{{ route('cases.show', $c) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $c->number }}</a><br><small>{{ $c->student->full_name }}</small></span><span class="{{ $c->review_on->lt(today()) ? 'sm-over' : '' }}">{{ $c->review_on->format('d M') }}</span></div>
                    @empty<p class="sm-meta" style="margin: 0;">No reviews are due.</p>@endforelse
                </div>
            </div>
        </div>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>My Actions</h2></div></div><div class="sm-panel-body">
            @forelse ($actions as $a)
                <div class="sm-kv"><span>{{ $a->title }}<br><small><a href="{{ route('cases.show', $a->case) }}" style="color: var(--sm-primary);">{{ $a->case->number }}</a> · {{ $a->case->student->full_name }}</small></span><span class="{{ $a->isOverdue() ? 'sm-over' : '' }}">{{ $a->due_on?->format('d M') ?? 'No date' }}</span></div>
            @empty<p class="sm-meta" style="margin: 0;">You have no open actions.</p>@endforelse
        </div></div>

        <div class="sm-howto"><strong>If a child is in immediate danger,</strong> act first, then record it. Call the police, or Childline Kenya on 116 (free, 24 hours). Then raise the concern here so the safeguarding lead and headteacher are alerted.</div>
    </div></div>
</x-app-layout>
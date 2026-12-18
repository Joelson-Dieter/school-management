@php [$label, $badge] = $concern->statusMeta(); @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header">
            <div><h1 class="sm-title">{{ $concern->number }}</h1><p class="sm-subtitle"><span class="sm-badge {{ $badge }}">{{ $label }}</span> &nbsp;{{ $concern->categoryLabel() }} · {{ $concern->student->full_name }} · {{ $concern->student->section?->schoolClass?->name }} {{ $concern->student->section?->name }}</p></div>
            <a href="{{ $mine && ! $triage ? route('concerns.mine') : route('concerns.index') }}" class="sm-btn sm-btn-outline">Back</a>
        </div>

        @include('fees._alerts')

        @if ($concern->immediate_danger)<div class="sm-alert"><div><strong>Raised as immediate danger.</strong> If this is still a danger to the child, contact the police or Childline Kenya on 116 now.</div></div>@endif

        <div class="sm-panel">
            <div class="sm-panel-head"><div><h2>What Was Reported</h2><p>Raised {{ $concern->created_at->format('d M Y, H:i') }} by {{ $concern->self_referral ? 'the learner' : ($concern->raiser?->name ?? '-') }} · seen on {{ $concern->observed_on->format('d M Y') }} · {{ \App\Models\WelfareConcern::URGENCY[$concern->urgency] ?? '' }}</p></div></div>
            <div class="sm-panel-body"><p class="sm-board-text" style="white-space: pre-line; margin: 0;">{{ $concern->description }}</p></div>
        </div>

        @if ($concern->status === 'case_opened' || $concern->status === 'closed')
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>What Happened</h2></div></div><div class="sm-panel-body">
                @if ($concern->feedback)<p style="margin: 0 0 10px;">{{ $concern->feedback }}</p>@endif
                <p class="sm-meta" style="margin: 0;">Reviewed by {{ $concern->triager?->name ?? 'the welfare team' }}{{ $concern->triaged_at ? ', ' . $concern->triaged_at->format('d M Y') : '' }}.
                    @if ($canSeeCase && $concern->case)<a href="{{ route('cases.show', $concern->case) }}" style="color: var(--sm-primary); font-weight: 600;">Open case {{ $concern->case->number }}</a>@endif</p>
            </div></div>
        @endif

        @if ($triage)
            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Open a Case</h2><p>For a concern that needs support, a plan and follow-up</p></div></div>
                    <div class="sm-panel-body">
                        <a href="{{ route('cases.create', ['concern' => $concern->id]) }}" class="sm-btn" style="width: 100%;">Open a Case From This Concern</a>
                        @if ($cases->isNotEmpty())
                            <form method="POST" action="{{ route('concerns.link', $concern) }}" style="margin-top: 16px;">@csrf
                                <label class="sm-label">Or add it to a case already open for this learner</label>
                                <select name="case_id" class="sm-input" style="margin-bottom: 8px;">@foreach ($cases as $c)<option value="{{ $c->id }}">{{ $c->number }} · {{ $c->categoryLabel() }}</option>@endforeach</select>
                                <button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Add to That Case</button></form>
                        @endif
                    </div>
                </div>

                <form method="POST" action="{{ route('concerns.close', $concern) }}" class="sm-panel" style="margin-bottom: 0;">@csrf
                    <div class="sm-panel-head"><div><h2>Close Without a Case</h2><p>The person who raised it sees only the feedback you write</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-field" style="margin-bottom: 10px;"><label class="sm-label">Reason</label><select name="reason" class="sm-input">@foreach (\App\Models\WelfareConcern::CLOSE_REASONS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                        <div class="sm-field"><label class="sm-label">Feedback for the teacher (keep it general)</label><input type="text" name="feedback" maxlength="300" placeholder="e.g. Thank you. Please keep an eye on attendance and tell us if it continues." class="sm-input"></div>
                    </div>
                    <div class="sm-form-footer"><button type="submit" class="sm-btn sm-btn-outline" onclick="return confirm('Close this concern without opening a case?')">Close Concern</button></div>
                </form>
            </div>
        @endif
    </div></div>
</x-app-layout>
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Who Eats at School</h1><p class="sm-subtitle">Learners on the meal programme: paying, free or sponsored. Anyone not listed does not eat at school.</p></div></div>
        @include('stores._nav')
        @include('fees._alerts')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Active Learners</p><p class="sm-stat-value">{{ number_format($total) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Paying</p><p class="sm-stat-value">{{ $counts['paying'] ?? 0 }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Free Meals</p><p class="sm-stat-value">{{ $counts['free'] ?? 0 }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Sponsored</p><p class="sm-stat-value">{{ $counts['sponsored'] ?? 0 }}</p></div></div>
        </div>

        @if ($suggest->isNotEmpty() && $canManage)
            <form method="POST" action="{{ route('feeding.enrolment.bulk') }}" class="sm-panel">@csrf<input type="hidden" name="status" value="free">
                <div class="sm-panel-head"><div><h2>Vulnerable Children Without Free Meals</h2><p>From the welfare team's records. Only the welfare team sees this list, and no reason is shown to catering staff.</p></div></div>
                <div class="sm-panel-body" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 6px;">@foreach ($suggest as $s)<label class="sm-check"><input type="checkbox" name="students[]" value="{{ $s->id }}" checked> {{ $s->full_name }} <small>({{ $s->section?->schoolClass?->name }} {{ $s->section?->name }})</small></label>@endforeach</div>
                <div class="sm-form-footer"><button type="submit" class="sm-btn">Give Free Meals to the Ticked</button></div></form>
        @endif

        <form method="GET" action="{{ route('feeding.enrolment') }}" class="sm-panel"><div class="sm-filters" style="grid-template-columns: 2fr auto;"><select name="class" class="sm-input"><option value="">Choose a grade</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected($classId === $c->id)>{{ $c->name }}</option>@endforeach</select><button type="submit" class="sm-btn">Show Learners</button></div></form>

        @if ($classId && $students->isNotEmpty())
            @if ($canManage)
                <form method="POST" action="{{ route('feeding.enrolment.bulk') }}" class="no-print" style="margin-bottom: 14px; display: flex; gap: 8px; align-items: center;" onsubmit="return confirm('Set every learner in this grade?')">@csrf<input type="hidden" name="class" value="{{ $classId }}">
                    <select name="status" class="sm-input" style="width: 200px;">@foreach (\App\Models\FeedingEnrolment::STATUSES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select><button type="submit" class="sm-btn sm-btn-outline">Set the Whole Grade</button></form>
            @endif
            <form method="POST" action="{{ route('feeding.enrolment.save') }}" class="sm-panel">@csrf
                <div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;">
                    <thead><tr><th>Learner</th><th style="width: 190px;">Meals</th><th>Sponsor</th><th>Diet note</th></tr></thead>
                    <tbody>@foreach ($students as $s)@php $e = $enrolled[$s->id] ?? null; @endphp
                        <tr><td><strong>{{ $s->full_name }}</strong><div class="sm-meta">{{ $s->admission_no }}</div></td>
                            <td><select name="status[{{ $s->id }}]" class="sm-input" style="height: 38px;" @disabled(! $canManage)><option value="none">Does not eat at school</option>@foreach (\App\Models\FeedingEnrolment::STATUSES as $k => $l)<option value="{{ $k }}" @selected($e?->status === $k)>{{ $l }}</option>@endforeach</select></td>
                            <td><input type="text" name="sponsor[{{ $s->id }}]" maxlength="120" value="{{ $e?->sponsor }}" class="sm-input" style="height: 38px;" @disabled(! $canManage)></td>
                            <td><input type="text" name="diet[{{ $s->id }}]" maxlength="200" value="{{ $e?->diet_note }}" placeholder="e.g. No pork" class="sm-input" style="height: 38px;" @disabled(! $canManage)></td></tr>@endforeach</tbody></table></div>
                @if ($canManage)<div class="sm-form-footer"><button type="submit" class="sm-btn">Save</button></div>@endif
            </form>
        @elseif ($classId)<div class="sm-panel"><div class="sm-empty"><p>No active learners in that grade.</p></div></div>@endif
    </div></div>
</x-app-layout>
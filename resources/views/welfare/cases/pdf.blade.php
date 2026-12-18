@php $c = $brand['colour']; $s = $case->student; @endphp
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Case {{ $case->number }}</title>
<style>
    @page { margin: 70px 40px 56px 40px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.6pt; color: #1b2733; line-height: 1.4; }
    #hdr { position: fixed; top: -52px; left: 0; right: 0; } #ftr { position: fixed; bottom: -38px; left: 0; right: 0; font-size: 7pt; color: #5b6b7b; }
    .rule { border-top: 1.2pt solid {{ $c }}; margin-top: 3px; } .conf { color: #b3261e; font-weight: bold; letter-spacing: 1px; }
    h1 { font-size: 16pt; color: {{ $c }}; margin: 6px 0 2px; } h2 { font-size: 10.5pt; color: {{ $c }}; margin: 16px 0 4px; border-bottom: 1pt solid {{ $c }}; padding-bottom: 2px; page-break-after: avoid; }
    table { border-collapse: collapse; width: 100%; } td, th { padding: 3.5px 6px; border-bottom: 0.5pt solid #d5dfe9; vertical-align: top; text-align: left; } th { background: {{ $c }}; color: #fff; font-size: 7.6pt; }
    tr { page-break-inside: avoid; } .k { color: #5b6b7b; width: 28%; } .entry { margin-bottom: 8px; page-break-inside: avoid; } .pre { white-space: pre-line; }
</style></head><body>
<div id="hdr"><table><tr><td style="border: none;"><strong style="color: {{ $c }};">{{ $brand['name'] }}</strong></td><td style="border: none; text-align: right;" class="conf">CONFIDENTIAL: CHILD WELFARE RECORD</td></tr></table><div class="rule"></div></div>
<div id="ftr"><div class="rule"></div>Exported by {{ $by->name }} on {{ now()->format('j F Y, H:i') }}. For the named recipient only. Do not copy or pass on.</div>

<h1>Case summary {{ $case->number }}</h1>
<table>
    <tr><td class="k">Learner</td><td><strong>{{ $s->full_name }}</strong> ({{ $s->admission_no }})</td></tr>
    <tr><td class="k">Class and age</td><td>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }} · {{ $s->date_of_birth?->format('j F Y') }} ({{ $s->date_of_birth?->age }} years)</td></tr>
    <tr><td class="k">Guardian</td><td>{{ $s->guardian_name }} · {{ $s->guardian_phone }}</td></tr>
    <tr><td class="k">Category and level</td><td>{{ $case->categoryLabel() }} · {{ $case->levelMeta()[0] }} · priority {{ $case->priorityMeta()[0] }}</td></tr>
    <tr><td class="k">Opened</td><td>{{ $case->opened_on->format('j F Y') }} · status {{ $case->statusMeta()[0] }}{{ $case->closed_on ? ', closed ' . $case->closed_on->format('j F Y') : '' }}</td></tr>
    <tr><td class="k">Case owner</td><td>{{ $case->owner?->name }}{{ $case->team->isNotEmpty() ? ' · with ' . $case->team->pluck('name')->implode(', ') : '' }}</td></tr>
</table>

<h2>Summary</h2><div class="pre">{{ $case->summary }}</div>
@if ($case->outcome)<h2>Outcome</h2><div>{{ config('welfare.outcomes.' . $case->outcome, $case->outcome) }}</div><div class="pre">{{ $case->outcome_note }}</div>@endif

@if ($case->referrals->isNotEmpty())
    <h2>Referrals</h2>
    <table><tr><th>Agency</th><th>Date</th><th>Reference</th><th>Status</th></tr>@foreach ($case->referrals as $r)<tr><td>{{ $r->agency }}<br>{{ $r->typeLabel() }}</td><td>{{ $r->referred_on->format('j M Y') }}</td><td>{{ $r->reference }}</td><td>{{ \App\Models\WelfareReferral::STATUSES[$r->status] ?? $r->status }}</td></tr>@endforeach</table>
@endif

@if ($case->actions->isNotEmpty())
    <h2>Actions</h2>
    <table><tr><th>Action</th><th>Who</th><th>Due</th><th>Status</th></tr>@foreach ($case->actions as $a)<tr><td>{{ $a->title }}</td><td>{{ $a->assignee?->name }}</td><td>{{ $a->due_on?->format('j M Y') }}</td><td>{{ ucfirst($a->status) }}</td></tr>@endforeach</table>
@endif

<h2>The record</h2>
@foreach ($case->entries->sortBy('occurred_on') as $e)
    <div class="entry"><strong>{{ $e->occurred_on->format('j M Y') }} · {{ $e->typeLabel() }}</strong> <span style="color: #5b6b7b;">· {{ $e->author?->name }}</span><div class="pre">{{ $e->body }}</div></div>
@endforeach

@if ($case->level === 'safeguarding')<h2>Helplines</h2>@foreach ($helplines as $h)<div>{{ $h['name'] }}: <strong>{{ $h['number'] }}</strong></div>@endforeach @endif
</body></html>
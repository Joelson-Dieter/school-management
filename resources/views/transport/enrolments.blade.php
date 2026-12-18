@php use App\Models\TransportEnrolment; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Learners on the Bus</h1><p class="sm-subtitle">Who travels, where they are picked up, and applications from families.</p></div>
            <div class="sm-header-actions"><a href="{{ route('transport.roll') }}" class="sm-btn sm-btn-outline">Download Roll (CSV)</a>@hasanyrole('admin|bursar')<a href="{{ route('transport.billing') }}" class="sm-btn sm-btn-outline">Bill Transport Fees</a>@endhasanyrole @if ($canManage)<a href="{{ route('transport.enrolments.create') }}" class="sm-btn">Enrol Learners</a>@endif</div></div>
        @include('transport._nav')
        @include('fees._alerts')
        @if ($pending > 0 && request('status') !== 'pending')<div class="sm-alert"><div>{{ $pending }} {{ $pending === 1 ? 'application is' : 'applications are' }} waiting. <a href="{{ route('transport.enrolments', ['status' => 'pending']) }}">Review</a>.</div></div>@endif

        <form method="GET" action="{{ route('transport.enrolments') }}" class="sm-panel"><div class="sm-filters" style="grid-template-columns: 2fr 1.2fr 1.2fr auto;">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Learner name or admission number..." class="sm-input">
            <select name="route" class="sm-input"><option value="">All routes</option>@foreach ($routes as $r)<option value="{{ $r->id }}" @selected((int) request('route') === $r->id)>{{ $r->name }}</option>@endforeach</select>
            <select name="status" class="sm-input"><option value="">Current</option>@foreach (TransportEnrolment::STATUSES as $k => [$l])<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select><button type="submit" class="sm-btn">Filter</button></div></form>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 900px;"><thead><tr><th>Learner</th><th>Route and stops</th><th>Runs</th><th class="sm-num">Fee</th><th>Status</th><th></th></tr></thead>
            <tbody>@forelse ($rows as $e)@php [$sl, $sb] = $e->statusMeta(); @endphp
                <tr><td><strong>{{ $e->student->full_name }}</strong><div class="sm-meta">{{ $e->student->section?->schoolClass?->name }} {{ $e->student->section?->name }}</div></td>
                    <td>@if ($e->route){{ $e->route->name }}<div class="sm-meta">{{ $e->pickup?->name ?? 'no stop' }} / {{ $e->drop?->name ?? 'no stop' }}</div>@else<span class="sm-meta">Not assigned</span>@if ($e->request_note)<div class="sm-meta">"{{ $e->request_note }}"</div>@endif @endif</td>
                    <td>{{ $e->modeLabel() }}<div class="sm-meta">{{ $e->daysLabel() }}</div></td><td class="sm-num">{{ number_format($e->fee, 2) }}</td><td><span class="sm-badge {{ $sb }}">{{ $sl }}</span>{!! $e->source === 'parent' && $e->status === 'pending' ? '<div class="sm-meta">from the parent</div>' : '' !!}</td>
                    <td><a href="{{ route('transport.enrolments.edit', $e) }}" class="sm-btn sm-btn-sm {{ $e->status === 'pending' && $canManage ? '' : 'sm-btn-outline' }}">{{ $e->status === 'pending' && $canManage ? 'Decide' : 'Open' }}</a></td></tr>
            @empty<tr><td colspan="6"><div class="sm-empty"><h3>No learners</h3><p>Use Enrol Learners to add a group at one stop.</p></div></td></tr>@endforelse</tbody></table></div>
            @if ($rows->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $rows->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $rows->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span><a href="{{ $rows->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $rows->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif</div>
    </div></div>
</x-app-layout>
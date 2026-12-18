<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Audit Log</h1>
                    <p class="sm-subtitle">Who changed what, and when. Entries cannot be edited or deleted here.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('audit.export', request()->query()) }}" class="sm-btn sm-btn-outline">Export CSV</a>
                </div>
            </div>

            @include('system._nav')
            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div><p class="sm-stat-label">Entries Today</p><p class="sm-stat-value">{{ number_format($stats['today']) }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Last 7 Days</p><p class="sm-stat-value">{{ number_format($stats['week']) }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Failed Sign-ins (24h)</p><p class="sm-stat-value">{{ $stats['failed'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Total Entries</p><p class="sm-stat-value">{{ number_format($stats['total']) }}</p></div></div>
            </div>

            <form method="GET" action="{{ route('audit.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.4fr 1fr 1fr 1fr 1fr 1fr auto;">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search a name, receipt, field or value..." class="sm-input">

                    <select name="user" class="sm-input">
                        <option value="">Anyone</option>
                        @foreach ($people as $p)<option value="{{ $p->user_id }}" @selected((int) request('user') === (int) $p->user_id)>{{ $p->user_name }}</option>@endforeach
                    </select>

                    <select name="event" class="sm-input">
                        <option value="">Any event</option>
                        @foreach (\App\Support\Audit::EVENTS as $value => [$label])<option value="{{ $value }}" @selected(request('event') === $value)>{{ $label }}</option>@endforeach
                    </select>

                    <select name="type" class="sm-input">
                        <option value="">Any record</option>
                        @foreach ($types as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ \Illuminate\Support\Str::headline($t) }}</option>@endforeach
                    </select>

                    <input type="date" name="from" value="{{ request('from') }}" class="sm-input" title="From">
                    <input type="date" name="to" value="{{ request('to') }}" class="sm-input" title="To">

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['q', 'user', 'event', 'type', 'from', 'to', 'id']))<a href="{{ route('audit.index') }}" class="sm-btn sm-btn-outline">Reset</a>@endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 980px;">
                        <thead>
                            <tr><th style="width: 150px;">When</th><th style="min-width: 160px;">Who</th><th>Event</th><th style="min-width: 380px;">What</th><th>From</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $r)
                                @php
                                    [$label, $badge] = \App\Support\Audit::EVENTS[$r->event] ?? [ucfirst($r->event), 'sm-badge-suspended'];
                                    $changes = json_decode((string) $r->changes, true) ?: [];
                                @endphp
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($r->created_at)->format('d M Y') }}<div class="sm-meta">{{ \Carbon\Carbon::parse($r->created_at)->format('H:i:s') }}</div></td>
                                    <td><div class="sm-name">{{ $r->user_name ?: '-' }}</div><div class="sm-meta">{{ $r->user_roles }}</div></td>
                                    <td><span class="sm-badge {{ $badge }}">{{ $label }}</span></td>
                                    <td>
                                        {{ \App\Support\Audit::describe($r) }}
                                        @if ($r->auditable_type && $r->auditable_id)
                                            <a href="{{ route('audit.index', ['type' => $r->auditable_type, 'id' => $r->auditable_id]) }}" style="font-size: 12px; font-weight: 600; color: var(--sm-primary);">History</a>
                                        @endif
                                        @if ($changes)
                                            <details class="sm-msg">
                                                <summary><small>{{ count($changes) }} {{ count($changes) === 1 ? 'field' : 'fields' }}</small></summary>
                                                <div class="sm-bubble">@foreach (array_slice($changes, 0, 25, true) as $field => $c){{ \Illuminate\Support\Str::headline($field) }}: @if (array_key_exists('old', $c)){{ is_null($c['old']) ? '(empty)' : (is_bool($c['old']) ? ($c['old'] ? 'yes' : 'no') : $c['old']) }}@endif @if (array_key_exists('old', $c) && array_key_exists('new', $c)) → @endif @if (array_key_exists('new', $c)){{ is_null($c['new']) ? '(empty)' : (is_bool($c['new']) ? ($c['new'] ? 'yes' : 'no') : $c['new']) }}@endif{{ "\n" }}@endforeach</div>
                                            </details>
                                        @endif
                                    </td>
                                    <td class="sm-meta">{{ $r->ip ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="sm-empty"><h3>No entries</h3><p>Nothing matches. Changes appear here as people use the system.</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($rows->total() > 0)
                    <div class="sm-footer">
                        <p>Showing <strong>{{ $rows->firstItem() }}</strong> to <strong>{{ $rows->lastItem() }}</strong> of <strong>{{ number_format($rows->total()) }}</strong> entries</p>
                        @if ($rows->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $rows->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $rows->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>
                                <a href="{{ $rows->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $rows->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="sm-howto">
                <strong>What is recorded.</strong> Changes made through the system to learners, staff, classes, learning areas, assessments and results, comments, fees, invoices, payments, announcements, report publishing, promotions, lesson plans, evidence and support groups; plus sign-ins, failed sign-ins and role changes.
                Passwords are never shown. Attendance marks, and changes made directly in the database, are not recorded here. Entries are kept {{ round(config('audit.keep_days') / 365, 1) }} years.
            </div>

        </div>
    </div>
</x-app-layout>
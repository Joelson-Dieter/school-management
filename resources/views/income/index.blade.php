@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div><h1 class="sm-title">Other Income</h1><p class="sm-subtitle">Capitation, grants, donations, hire of facilities and anything else the school earns besides fees.</p></div>
                <div class="sm-header-actions">
                    <a href="{{ route('payers.index') }}" class="sm-btn sm-btn-outline">Donors &amp; Clients</a>
                    <a href="{{ route('income.sources') }}" class="sm-btn sm-btn-outline">Income Sources</a>
                    <a href="{{ route('income.export', request()->query()) }}" class="sm-btn sm-btn-outline">Export CSV</a>
                    @if ($canManage)<a href="{{ route('income.create') }}" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" /></svg>
                        Record Income</a>@endif
                </div>
            </div>

            @include('finance._nav')
            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div><p class="sm-stat-label">Received, Term {{ $term }} (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['received'], false) }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Still Expected (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['outstanding'], false) }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Overdue</p><p class="sm-stat-value">{{ $stats['overdue_count'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Gifts in Kind (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['in_kind'], false) }}</p></div></div>
            </div>

            @if ($stats['overdue_count'] > 0)
                <div class="sm-alert"><div>{{ $stats['overdue_count'] }} expected {{ $stats['overdue_count'] === 1 ? 'payment is' : 'payments are' }} past the date it was expected ({{ Money::format($stats['overdue_amount']) }}). <a href="{{ route('income.index', ['overdue' => 1]) }}">See them</a>.</div></div>
            @endif

            {{-- Capitation planner --}}
            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Capitation Planner: Term {{ $term }}, {{ $year }}</h2><p>Learners times the per-learner amount from the Ministry's notice</p></div></div>
                    <div class="sm-panel-body">
                        @php $cap = $capitation; @endphp
                        <div class="sm-kv"><span>Learners counted</span><span>{{ number_format($cap['learners']) }}{{ $cap['rate']?->learners ? '' : ' (active now)' }}</span></div>
                        <div class="sm-kv"><span>Rate per learner</span><span>{{ $cap['rate'] ? Money::format($cap['rate']->rate) : 'Not set' }}</span></div>
                        <div class="sm-kv"><span>Expected</span><span>{{ Money::format($cap['expected']) }}</span></div>
                        <div class="sm-kv"><span>Recorded as expected</span><span>{{ Money::format($cap['booked']) }}</span></div>
                        <div class="sm-kv"><span>Actually received</span><span>{{ Money::format($cap['received']) }}</span></div>
                        @if ($cap['booked'] > 0 && $cap['expected'] > 0 && abs($cap['booked'] - $cap['expected']) > 1)
                            <p class="sm-hint" style="margin-top: 10px;">The recorded amount differs from the planner by {{ Money::format(abs($cap['booked'] - $cap['expected'])) }}. Record what the Ministry actually pays.</p>
                        @endif

                        @if ($canManage)
                            <form method="POST" action="{{ route('capitation.save') }}" style="margin-top: 16px; display: grid; grid-template-columns: 1fr 1fr auto; gap: 8px; align-items: end;">
                                @csrf @method('PUT')
                                <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="term" value="{{ $term }}">
                                <div class="sm-field"><label class="sm-label">Rate per learner (KES)</label><input type="number" name="rate" min="0" step="0.01" required value="{{ old('rate', $cap['rate']?->rate) }}" class="sm-input"></div>
                                <div class="sm-field"><label class="sm-label">Learners (blank = count)</label><input type="number" name="learners" min="0" value="{{ old('learners', $cap['rate']?->learners) }}" class="sm-input"></div>
                                <button type="submit" class="sm-btn sm-btn-outline">Save Rate</button>
                            </form>
                            @if ($cap['rate'] && $cap['booked'] <= 0)
                                <form method="POST" action="{{ route('capitation.expect') }}" style="margin-top: 10px;">@csrf<input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="term" value="{{ $term }}">
                                    <button type="submit" class="sm-btn" style="width: 100%;">Record {{ Money::format($cap['expected']) }} as Expected Capitation</button></form>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Upcoming Hires</h2><p>Bookings of the hall, field, bus and so on</p></div></div>
                    <div class="sm-panel-body">
                        @forelse ($bookings as $b)
                            <div class="sm-kv"><span><a href="{{ route('income.show', $b) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $b->facility }}</a><br><small>{{ $b->payerName() }}</small></span>
                                <span>{{ $b->hire_from->format('d M') }}{{ $b->hire_to ? ' to ' . $b->hire_to->format('d M') : '' }}<br><small>{{ $b->statusMeta()[0] }}</small></span></div>
                        @empty
                            <p class="sm-meta" style="margin: 0;">No hires are booked.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="sm-tabs">
                <a href="{{ route('income.index') }}" class="sm-tab {{ request('status') ? '' : 'is-active' }}">All</a>
                <a href="{{ route('income.index', ['status' => 'open']) }}" class="sm-tab {{ request('status') === 'open' ? 'is-active' : '' }}">Expected <small>{{ ($counts['expected'] ?? 0) + ($counts['partial'] ?? 0) }}</small></a>
                <a href="{{ route('income.index', ['status' => 'received']) }}" class="sm-tab {{ request('status') === 'received' ? 'is-active' : '' }}">Received <small>{{ $counts['received'] ?? 0 }}</small></a>
                <a href="{{ route('income.index', ['status' => 'cancelled']) }}" class="sm-tab {{ request('status') === 'cancelled' ? 'is-active' : '' }}">Cancelled <small>{{ $counts['cancelled'] ?? 0 }}</small></a>
            </div>

            <form method="GET" action="{{ route('income.index') }}" class="sm-panel">
                @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
                <div class="sm-filters" style="grid-template-columns: 1.5fr 1fr 1.2fr 1.2fr 1fr 1fr auto;">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Description, number or who from..." class="sm-input">
                    <select name="kind" class="sm-input"><option value="">Any kind</option>@foreach (\App\Support\OtherIncome::KINDS as $k => $l)<option value="{{ $k }}" @selected(request('kind') === $k)>{{ $l }}</option>@endforeach</select>
                    <select name="source" class="sm-input"><option value="">Any source</option>@foreach ($sources as $s)<option value="{{ $s->id }}" @selected((int) request('source') === $s->id)>{{ $s->name }}</option>@endforeach</select>
                    <select name="payer" class="sm-input"><option value="">Anyone</option>@foreach ($payers as $p)<option value="{{ $p->id }}" @selected((int) request('payer') === $p->id)>{{ $p->name }}</option>@endforeach</select>
                    <input type="date" name="from" value="{{ request('from') }}" class="sm-input" title="From">
                    <input type="date" name="to" value="{{ request('to') }}" class="sm-input" title="To">
                    <div class="sm-filter-actions"><button type="submit" class="sm-btn">Filter</button>@if (request()->hasAny(['q', 'kind', 'source', 'payer', 'from', 'to', 'overdue']))<a href="{{ route('income.index', array_filter(['status' => request('status')])) }}" class="sm-btn sm-btn-outline">Reset</a>@endif</div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 1000px;">
                        <thead><tr><th>Date</th><th>Number</th><th>From</th><th>What</th><th class="sm-num">Amount (KES)</th><th class="sm-num">Received</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($incomes as $i)
                                @php [$l, $b] = $i->statusMeta(); $got = $i->in_kind ? (float) $i->amount : (float) ($i->received ?? 0); @endphp
                                <tr style="{{ $i->status === 'cancelled' ? 'opacity: .55;' : '' }}">
                                    <td>{{ $i->income_date->format('d M Y') }}@if ($i->due_date && in_array($i->status, ['expected', 'partial'], true))<div class="sm-meta {{ $i->isOverdue() ? 'sm-over' : '' }}">due {{ $i->due_date->format('d M') }}</div>@endif</td>
                                    <td><a href="{{ route('income.show', $i) }}" class="sm-name" style="text-decoration: none;">{{ $i->number }}</a></td>
                                    <td>{{ $i->payerName() }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($i->title, 50) }}<div class="sm-meta">{{ $i->source?->name }}{{ $i->in_kind ? ' · in kind' : '' }}{{ $i->restricted ? ' · restricted' : '' }}</div></td>
                                    <td class="sm-num sm-total">{{ Money::format($i->amount, false) }}</td>
                                    <td class="sm-num">{{ $got > 0 ? Money::format($got, false) : '-' }}</td>
                                    <td><span class="sm-badge {{ $b }}">{{ $l }}</span></td>
                                    <td><a href="{{ route('income.show', $i) }}" class="sm-btn sm-btn-sm {{ in_array($i->status, ['expected', 'partial'], true) && $canManage ? '' : 'sm-btn-outline' }}">{{ in_array($i->status, ['expected', 'partial'], true) && $canManage ? 'Receive' : 'Open' }}</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="8"><div class="sm-empty"><h3>No income recorded</h3><p>Record capitation, a grant, a donation or a hire booking.</p>@if ($canManage)<a href="{{ route('income.create') }}" class="sm-btn">Record Income</a>@endif</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($incomes->total() > 0)
                    <div class="sm-footer"><p>Showing <strong>{{ $incomes->firstItem() }}</strong> to <strong>{{ $incomes->lastItem() }}</strong> of <strong>{{ $incomes->total() }}</strong></p>
                        @if ($incomes->hasPages())<div class="sm-pager"><a href="{{ $incomes->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $incomes->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $incomes->currentPage() }} of {{ $incomes->lastPage() }}</span><a href="{{ $incomes->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $incomes->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div>@endif</div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
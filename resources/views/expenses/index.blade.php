@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Expenses</h1>
                    <p class="sm-subtitle">Everything the school spends, with receipts, approval and budgets.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('expenses.export', request()->query()) }}" class="sm-btn sm-btn-outline">Export CSV</a>
                    @if ($canManage)
                        <a href="{{ route('expenses.create') }}" class="sm-btn">
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" /></svg>
                            New Expense
                        </a>
                    @endif
                </div>
            </div>

            @include('finance._nav')
            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div><p class="sm-stat-label">Paid, Term {{ $stats['term'] }} (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['spent'], false) }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Approved, Not Yet Paid (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['committed'], false) }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Awaiting Approval</p><p class="sm-stat-value">{{ $stats['pending'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Categories Near Budget</p><p class="sm-stat-value">{{ $stats['over'] }}</p></div></div>
            </div>

            <div class="sm-tabs">
                <a href="{{ route('expenses.index') }}" class="sm-tab {{ request('status') ? '' : 'is-active' }}">All</a>
                @foreach (['pending' => 'Awaiting approval', 'approved' => 'To pay', 'paid' => 'Paid', 'rejected' => 'Rejected', 'void' => 'Void'] as $value => $label)
                    <a href="{{ route('expenses.index', ['status' => $value]) }}" class="sm-tab {{ request('status') === $value ? 'is-active' : '' }}">{{ $label }} <small>{{ $counts[$value] ?? 0 }}</small></a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('expenses.index') }}" class="sm-panel">
                @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
                <div class="sm-filters" style="grid-template-columns: 1.5fr 1.2fr 1fr 1fr 1fr 1fr auto;">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Description, vendor, number or reference..." class="sm-input">
                    <select name="category" class="sm-input"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) request('category') === $c->id)>{{ $c->name }}</option>@endforeach</select>
                    <select name="vendor" class="sm-input"><option value="">All vendors</option>@foreach ($vendors as $v)<option value="{{ $v->id }}" @selected((int) request('vendor') === $v->id)>{{ $v->name }}</option>@endforeach</select>
                    <select name="school_class_id" class="sm-input"><option value="">Any grade</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) request('school_class_id') === $c->id)>{{ $c->name }}</option>@endforeach</select>
                    <input type="date" name="from" value="{{ request('from') }}" class="sm-input" title="From">
                    <input type="date" name="to" value="{{ request('to') }}" class="sm-input" title="To">
                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['q', 'category', 'vendor', 'school_class_id', 'from', 'to', 'method', 'term', 'year']))<a href="{{ route('expenses.index', array_filter(['status' => request('status')])) }}" class="sm-btn sm-btn-outline">Reset</a>@endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 1020px;">
                        <thead>
                            <tr><th>Date</th><th>Number</th><th>Paid to</th><th>Description</th><th>Category</th><th class="sm-num">Amount (KES)</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            @forelse ($expenses as $e)
                                @php [$label, $badge] = $e->statusMeta(); @endphp
                                <tr style="{{ in_array($e->status, ['void', 'rejected'], true) ? 'opacity: .6;' : '' }}">
                                    <td>{{ $e->expense_date->format('d M Y') }}<div class="sm-meta">Term {{ $e->term }}</div></td>
                                    <td><a href="{{ route('expenses.show', $e) }}" class="sm-name" style="text-decoration: none;">{{ $e->number }}</a></td>
                                    <td>{{ $e->payeeName() }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($e->description, 60) }}@if ($e->schoolClass)<div class="sm-meta">{{ $e->schoolClass->name }}</div>@endif</td>
                                    <td>{{ $e->category?->name }}<div class="sm-meta">{{ $e->category?->group }}</div></td>
                                    <td class="sm-num sm-total">{{ Money::format($e->amount, false) }}</td>
                                    <td><span class="sm-badge {{ $badge }}">{{ $label }}</span>@if ($e->status === 'paid')<div class="sm-meta">{{ \App\Support\Finance::METHODS[$e->method] ?? '' }}{{ $e->reference ? ' ' . $e->reference : '' }}</div>@endif</td>
                                    <td><a href="{{ route('expenses.show', $e) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="8"><div class="sm-empty"><h3>No expenses</h3><p>{{ $canManage ? 'Record the first one with New Expense.' : 'Nothing matches.' }}</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($expenses->total() > 0)
                    <div class="sm-footer">
                        <p>Showing <strong>{{ $expenses->firstItem() }}</strong> to <strong>{{ $expenses->lastItem() }}</strong> of <strong>{{ $expenses->total() }}</strong>. Total of these (not counting rejected or void): <strong>{{ Money::format($listed) }}</strong></p>
                        @if ($expenses->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $expenses->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $expenses->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $expenses->currentPage() }} of {{ $expenses->lastPage() }}</span>
                                <a href="{{ $expenses->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $expenses->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
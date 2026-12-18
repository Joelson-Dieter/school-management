@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Alumni &amp; Records</h1>
                    <p class="sm-subtitle">Graduates and learners who transferred, with their final fee balance{{ $academic ? ' and report card history' : '' }}.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('alumni.export', request()->query()) }}" class="sm-btn sm-btn-outline">Export CSV</a>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Graduates / Transferred</p>
                    <p class="sm-stat-value">{{ $stats['graduated'] }} / {{ $stats['transferred'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Still Owing</p>
                    <p class="sm-stat-value">{{ $stats['owing'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Total Owed (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['owed'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Credit Held (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['credit'], false) }}</p>
                </div></div>
            </div>

            <form method="GET" action="{{ route('alumni.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.6fr .9fr .8fr 1fr .9fr 1fr auto;">
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Name, admission no or guardian..." class="sm-input">

                    <select name="status" class="sm-input">
                        <option value="">All who left</option>
                        @foreach (\App\Support\Alumni::STATUSES as $value => [$label])
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="year" class="sm-input">
                        <option value="">Any year</option>
                        @foreach ($years as $y)<option value="{{ $y }}" @selected($filters['year'] === (int) $y)>{{ $y }}</option>@endforeach
                    </select>

                    <select name="school_class_id" class="sm-input">
                        <option value="">Any last class</option>
                        @foreach ($classes as $c)<option value="{{ $c->id }}" @selected($filters['class'] === $c->id)>{{ $c->name }}</option>@endforeach
                    </select>

                    <select name="fees" class="sm-input">
                        <option value="">Any fee position</option>
                        <option value="owing" @selected($filters['fees'] === 'owing')>Still owing</option>
                        <option value="credit" @selected($filters['fees'] === 'credit')>Holding credit</option>
                        <option value="clear" @selected($filters['fees'] === 'clear')>Fully cleared</option>
                    </select>

                    <select name="sort" class="sm-input">
                        <option value="name" @selected($filters['sort'] === 'name')>Sort by name</option>
                        <option value="left" @selected($filters['sort'] === 'left')>Newest leavers</option>
                        <option value="balance" @selected($filters['sort'] === 'balance')>Highest balance</option>
                        <option value="admission" @selected($filters['sort'] === 'admission')>Admission no</option>
                    </select>

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['q', 'status', 'year', 'school_class_id', 'fees', 'sort']))
                            <a href="{{ route('alumni.index') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 1000px;">
                        <thead>
                            <tr>
                                <th>Learner</th>
                                <th>Status</th>
                                <th>Last class</th>
                                <th>Left</th>
                                <th class="sm-num">Final balance (KES)</th>
                                @if ($academic)<th>Report cards</th>@endif
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($students as $s)
                                @php
                                    [$label, $badge] = \App\Support\Alumni::STATUSES[$s->status];
                                    $t = $terms->get($s->id);
                                    $balance = (float) $s->balance;
                                    $credit  = (float) $s->credit;
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('alumni.show', $s) }}" class="sm-name" style="text-decoration: none;">{{ $s->full_name }}</a>
                                        <div class="sm-meta">{{ $s->admission_no }}</div>
                                    </td>
                                    <td><span class="sm-badge {{ $badge }}">{{ $label }}</span></td>
                                    <td>{{ $s->section?->schoolClass?->name ?? '-' }} {{ $s->section?->name }}</td>
                                    <td>
                                        {{ $s->left_year ?: '-' }}
                                        @if ($s->left_source === 'estimated')<div class="sm-meta">estimated</div>@endif
                                    </td>
                                    <td class="sm-num {{ $balance > 0 ? 'sm-total' : '' }}">
                                        {{ Money::format($balance, false) }}
                                        @if ($credit > 0)<div class="sm-meta">credit {{ Money::format($credit, false) }}</div>@endif
                                    </td>
                                    @if ($academic)
                                        <td>
                                            @if ($t)
                                                {{ $t['terms'] }} {{ $t['terms'] === 1 ? 'term' : 'terms' }}
                                                <div class="sm-meta">last: Term {{ $t['last_term'] }}, {{ $t['last_year'] }}</div>
                                            @else
                                                <span class="sm-meta">None on record</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td><a href="{{ route('alumni.show', $s) }}" class="sm-btn sm-btn-sm sm-btn-outline">Record</a></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $academic ? 7 : 6 }}">
                                        <div class="sm-empty">
                                            <h3>No one matches</h3>
                                            <p>{{ $stats['total'] === 0
                                                ? 'Learners appear here once they are graduated or transferred, for example by class promotion at year end.'
                                                : 'Try a different search or clear the filters.' }}</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($students->total() > 0)
                    <div class="sm-footer">
                        <p>Showing <strong>{{ $students->firstItem() }}</strong> to <strong>{{ $students->lastItem() }}</strong> of <strong>{{ $students->total() }}</strong> learners</p>
                        @if ($students->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $students->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $students->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $students->currentPage() }} of {{ $students->lastPage() }}</span>
                                <a href="{{ $students->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $students->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
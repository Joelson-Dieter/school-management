@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Fee Defaulters</h1>
                    <p class="sm-subtitle">Learners with an outstanding balance, largest first.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('fees.overview') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Overview
                    </a>
                    <button type="button" class="sm-btn" onclick="window.print()">Print List</button>
                </div>
            </div>

            @include('fees._alerts')

            <form method="GET" action="{{ route('fees.defaulters') }}" class="sm-panel no-print">
                <div class="sm-filters" style="grid-template-columns: 1.3fr .8fr .8fr 1fr auto auto;">
                    <select name="school_class_id" class="sm-input">
                        <option value="">All grades</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}" @selected((int) request('school_class_id') === $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>

                    <select name="term" class="sm-input">
                        <option value="">All terms</option>
                        @foreach ([1, 2, 3] as $t)
                            <option value="{{ $t }}" @selected((int) request('term') === $t)>Term {{ $t }}</option>
                        @endforeach
                    </select>

                    <select name="year" class="sm-input">
                        <option value="">All years</option>
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected((int) request('year') === (int) $y)>{{ $y }}</option>
                        @endforeach
                    </select>

                    <input type="number" min="0" step="100" name="min_balance" value="{{ request('min_balance') }}"
                           placeholder="Min balance" class="sm-input">

                    <label class="sm-check">
                        <input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue'))>
                        Overdue only
                    </label>

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['school_class_id', 'term', 'year', 'min_balance', 'overdue']))
                            <a href="{{ route('fees.defaulters') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-stats" style="grid-template-columns: repeat(3, 1fr);">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Learners Owing</p>
                    <p class="sm-stat-value">{{ number_format($stats['learners']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Total Owed (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['owed'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Largest Balance (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['largest'], false) }}</p>
                </div></div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Outstanding Balances</h2>
                        <p>Printed {{ now()->format('d M Y') }}</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 960px;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Learner</th>
                                <th>Grade</th>
                                <th>Guardian</th>
                                <th class="sm-num">Invoiced</th>
                                <th class="sm-num">Paid</th>
                                <th class="sm-num">Balance</th>
                                <th>Oldest due</th>
                                <th class="no-print">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $i => $row)
                                @php $s = $row['student']; @endphp
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>
                                        <div class="sm-name">{{ $s->full_name }}</div>
                                        <div class="sm-meta">{{ $s->admission_no }}</div>
                                    </td>
                                    <td>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}</td>
                                    <td>
                                        <div>{{ $s->guardian_name }}</div>
                                        <div class="sm-meta">{{ $s->guardian_phone }}</div>
                                    </td>
                                    <td class="sm-num">{{ Money::format($row['invoiced'], false) }}</td>
                                    <td class="sm-num">{{ Money::format($row['paid'], false) }}</td>
                                    <td class="sm-num sm-total">{{ Money::format($row['balance'], false) }}</td>
                                    <td>
                                        @if ($row['oldest_due'])
                                            {{ $row['oldest_due']->format('d M Y') }}
                                            @if ($row['oldest_due']->lt(today()))
                                                <div class="sm-meta">{{ $row['oldest_due']->diffInDays(today()) }} days overdue</div>
                                            @endif
                                        @else
                                            <span class="sm-meta">-</span>
                                        @endif
                                    </td>
                                    <td class="no-print">
                                        <div class="sm-actions">
                                            <a href="{{ route('fees.statement', $s) }}" class="sm-btn sm-btn-sm sm-btn-outline">Statement</a>
                                            <a href="{{ route('payments.create', ['student_id' => $s->id]) }}" class="sm-btn sm-btn-sm">Pay</a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9">
                                        <div class="sm-empty">
                                            <h3>No outstanding balances</h3>
                                            <p>Nobody owes anything for the filters you chose.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
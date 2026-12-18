@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div><h1 class="sm-title">Budgets</h1><p class="sm-subtitle">What each category may spend per term, with spending so far underneath.</p></div>
                <div class="sm-header-actions">
                    <a href="{{ route('budgets.index', ['year' => $year - 1]) }}" class="sm-btn sm-btn-outline">&larr; {{ $year - 1 }}</a>
                    <a href="{{ route('budgets.index', ['year' => $year + 1]) }}" class="sm-btn sm-btn-outline">{{ $year + 1 }} &rarr;</a>
                </div>
            </div>

            @include('finance._nav')
            @include('fees._alerts')

            @if ($canEdit && $hasLast)
                <form method="POST" action="{{ route('budgets.copy') }}" class="sm-panel">
                    @csrf
                    <input type="hidden" name="year" value="{{ $year }}">
                    <div class="sm-panel-body" style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
                        <strong>Start from {{ $year - 1 }}</strong>
                        <span class="sm-meta">Copies last year's figures into empty cells. Add a percentage to allow for rising prices.</span>
                        <input type="number" name="increase" step="0.5" min="-50" max="200" value="5" class="sm-input" style="width: 100px;" title="Percentage change"> %
                        <button type="submit" class="sm-btn sm-btn-outline">Copy Budget</button>
                    </div>
                </form>
            @endif

            <form method="POST" action="{{ route('budgets.save') }}" class="sm-panel">
                @csrf @method('PUT')
                <input type="hidden" name="year" value="{{ $year }}">
                <div class="sm-panel-head"><div><h2>Budget for {{ $year }}</h2><p>Spent means paid. Committed means approved but not yet paid.</p></div></div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 900px;">
                        <thead><tr><th>Category</th>@foreach ([1, 2, 3] as $t)<th style="min-width: 160px;">Term {{ $t }} (KES)</th>@endforeach<th class="sm-num">Year total</th></tr></thead>
                        <tbody>
                            @php $grand = [1 => 0, 2 => 0, 3 => 0]; @endphp
                            @foreach ($categories as $group => $items)
                                <tr><td colspan="5" style="background: var(--sm-primary-tint); font-weight: 700; color: var(--sm-primary);">{{ $group }}</td></tr>
                                @foreach ($items as $c)
                                    @php $rowTotal = 0; @endphp
                                    <tr>
                                        <td>{{ $c->name }}</td>
                                        @foreach ([1, 2, 3] as $t)
                                            @php
                                                $b = $amounts[$c->id][$t] ?? 0; $rowTotal += $b; $grand[$t] += $b;
                                                $s = $spend[$c->id][$t] ?? ['paid' => 0, 'committed' => 0];
                                                $used = $s['paid'] + $s['committed'];
                                            @endphp
                                            <td>
                                                @if ($canEdit)
                                                    <input type="number" name="budget[{{ $c->id }}][{{ $t }}]" value="{{ $b > 0 ? $b : '' }}" min="0" step="100" class="sm-input" style="height: 38px;">
                                                @else
                                                    {{ $b > 0 ? Money::format($b, false) : '-' }}
                                                @endif
                                                @if ($used > 0)
                                                    <div class="sm-meta {{ $b > 0 && $used > $b ? 'sm-over' : '' }}">spent {{ number_format($s['paid']) }}@if ($s['committed'] > 0), committed {{ number_format($s['committed']) }}@endif</div>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="sm-num">{{ $rowTotal > 0 ? Money::format($rowTotal, false) : '-' }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                            <tr class="sm-grand-row"><td>Total</td>@foreach ([1, 2, 3] as $t)<td>{{ Money::format($grand[$t], false) }}</td>@endforeach<td class="sm-num">{{ Money::format(array_sum($grand), false) }}</td></tr>
                        </tbody>
                    </table>
                </div>

                @if ($canEdit)<div class="sm-form-footer"><button type="submit" class="sm-btn">Save Budget</button></div>@endif
            </form>

        </div>
    </div>
</x-app-layout>
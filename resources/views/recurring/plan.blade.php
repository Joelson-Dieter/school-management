@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header">
            <div><h1 class="sm-title">Plan the Year {{ $year }}</h1><p class="sm-subtitle">What your recurring bills and income add up to, per term. Variable bills use their estimate.</p></div>
            <div class="sm-header-actions">
                <a href="{{ route('recurring.plan', ['year' => $year - 1]) }}" class="sm-btn sm-btn-outline">&larr; {{ $year - 1 }}</a>
                <a href="{{ route('recurring.plan', ['year' => $year + 1]) }}" class="sm-btn sm-btn-outline">{{ $year + 1 }} &rarr;</a>
            </div>
        </div>

        @include('finance._nav')
        @include('recurring._nav')
        @include('fees._alerts')

        @foreach (['expense' => 'Recurring Bills', 'income' => 'Recurring Income'] as $key => $title)
            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div class="sm-panel-head-row"><div><h2>{{ $title }}</h2><p>{{ $key === 'expense' ? 'Add up to the amounts you can use as budget' : 'Expected, before any is actually received' }}</p></div>
                        @if ($key === 'expense' && $canManage && $plan['expense']->isNotEmpty())
                            <form method="POST" action="{{ route('recurring.plan.budget') }}" onsubmit="return confirm('Fill empty budget cells for {{ $year }} from these bills? Figures already entered are not changed.')">@csrf<input type="hidden" name="year" value="{{ $year }}"><button type="submit" class="sm-btn sm-btn-sm sm-btn-light">Fill Empty Budget Cells</button></form>
                        @endif
                    </div>
                </div>
                <div class="sm-table-wrap"><table class="sm-table" style="min-width: 860px;">
                    <thead><tr><th>Item</th><th>Repeats</th><th class="sm-num">Times</th><th class="sm-num">Each</th><th class="sm-num">Term 1</th><th class="sm-num">Term 2</th><th class="sm-num">Term 3</th><th class="sm-num">Year</th></tr></thead>
                    <tbody>
                        @forelse ($plan[$key] as $r)
                            <tr><td><strong>{{ $r['template']->name }}</strong><div class="sm-meta">{{ $key === 'expense' ? $r['template']->category?->name : $r['template']->source?->name }}</div></td>
                                <td>{{ \App\Support\Recurring::describe($r['template']) }}</td><td class="sm-num">{{ $r['count'] }}</td><td class="sm-num">{{ Money::format($r['amount'], false) }}</td>
                                @foreach ([1, 2, 3] as $t)<td class="sm-num">{{ $r['terms'][$t] > 0 ? Money::format($r['terms'][$t], false) : '-' }}</td>@endforeach
                                <td class="sm-num sm-total">{{ Money::format($r['total'], false) }}</td></tr>
                        @empty
                            <tr><td colspan="8"><div class="sm-empty" style="padding: 24px;"><p>None for {{ $year }}.</p></div></td></tr>
                        @endforelse
                        @if ($plan[$key]->isNotEmpty())
                            <tr class="sm-grand-row"><td colspan="4">Total</td>@foreach ([1, 2, 3] as $t)<td class="sm-num">{{ Money::format($plan[$key]->sum(fn ($r) => $r['terms'][$t]), false) }}</td>@endforeach<td class="sm-num">{{ Money::format($plan[$key]->sum('total'), false) }}</td></tr>
                        @endif
                    </tbody></table></div>
            </div>
        @endforeach
    </div></div>
</x-app-layout>
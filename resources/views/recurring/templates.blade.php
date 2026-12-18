@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header">
            <div><h1 class="sm-title">Recurring Items</h1><p class="sm-subtitle">The bills and income that repeat. Each creates an item to confirm when it falls due.</p></div>
            @if ($canManage)<a href="{{ route('recurring.create') }}" class="sm-btn">New Recurring Item</a>@endif
        </div>

        @include('finance._nav')
        @include('recurring._nav')
        @include('fees._alerts')

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 940px;">
            <thead><tr><th>Item</th><th>Repeats</th><th>With</th><th class="sm-num">Amount (KES)</th><th>Next due</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($templates as $t)
                    <tr style="{{ $t->active ? '' : 'opacity: .55;' }}">
                        <td><strong>{{ $t->name }}</strong><div class="sm-meta"><span class="sm-badge {{ $t->isExpense() ? 'sm-badge-transferred' : 'sm-badge-graduated' }}">{{ $t->isExpense() ? 'Bill' : 'Income' }}</span> {{ $t->isExpense() ? $t->category?->name : $t->source?->name }}</div></td>
                        <td>{{ \App\Support\Recurring::describe($t) }}<div class="sm-meta">{{ $t->lead_days }} days notice</div></td>
                        <td>{{ $t->holder() }}@if ($t->facility)<div class="sm-meta">{{ $t->facility }}</div>@endif</td>
                        <td class="sm-num">{{ $t->amount > 0 ? Money::format($t->amount, false) : '-' }}<div class="sm-meta">{{ $t->amount_mode === 'variable' ? 'varies' : 'fixed' }}</div></td>
                        <td>{{ $t->next_due?->format('d M Y') ?? ($t->end_date && $t->end_date->isPast() ? 'Ended' : '-') }}@if ($t->pending_count > 0)<div class="sm-meta">{{ $t->pending_count }} waiting</div>@endif</td>
                        <td><span class="sm-badge {{ $t->active ? 'sm-badge-graduated' : 'sm-badge-suspended' }}">{{ $t->active ? 'On' : 'Off' }}</span></td>
                        <td>
                            @if ($canManage)
                                <div class="sm-actions">
                                    <a href="{{ route('recurring.edit', $t) }}" class="sm-btn sm-btn-sm sm-btn-outline">Edit</a>
                                    <form method="POST" action="{{ route('recurring.toggle', $t) }}">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">{{ $t->active ? 'Switch Off' : 'Switch On' }}</button></form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="sm-empty"><h3>Nothing set up yet</h3><p>Start from an example, or build your own.</p>
                        @if ($canManage)<div class="sm-actions" style="justify-content: center; flex-wrap: wrap;">@foreach (['rent' => 'Monthly rent', 'electricity' => 'Electricity', 'water' => 'Water', 'internet' => 'Internet', 'hall' => 'Hall hire'] as $k => $l)<a href="{{ route('recurring.create', ['preset' => $k]) }}" class="sm-btn sm-btn-outline">{{ $l }}</a>@endforeach</div>@endif</div></td></tr>
                @endforelse
            </tbody></table></div></div>
    </div></div>
</x-app-layout>
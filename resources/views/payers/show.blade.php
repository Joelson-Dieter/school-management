@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">
            <div class="sm-header"><div><h1 class="sm-title">{{ $payer->name }}</h1><p class="sm-subtitle">{{ $types[$payer->type] ?? $payer->type }} · {{ $payer->contact_person }} {{ $payer->phone }} {{ $payer->active ? '' : '· hidden' }}</p></div>
                <div class="sm-header-actions"><a href="{{ route('payers.index') }}" class="sm-btn sm-btn-outline">All</a>
                    @if ($canManage)<a href="{{ route('income.create', ['payer' => $payer->id]) }}" class="sm-btn">Record Income</a>
                        <form method="POST" action="{{ route('payers.toggle', $payer) }}">@csrf<button type="submit" class="sm-btn sm-btn-outline">{{ $payer->active ? 'Hide' : 'Show' }}</button></form>@endif</div></div>

            @include('finance._nav')
            @include('fees._alerts')

            <div class="sm-stats" style="grid-template-columns: repeat(2, 1fr);">
                <div class="sm-stat"><div><p class="sm-stat-label">Received From Them (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($received, false) }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Records</p><p class="sm-stat-value">{{ $incomes->total() }}</p></div></div>
            </div>

            @if ($canManage)
                <details class="sm-panel"><summary class="sm-panel-summary">Edit details</summary>
                    <form method="POST" action="{{ route('payers.update', $payer) }}" class="sm-inline-form" style="border-bottom: none;">@csrf @method('PUT') @include('payers._fields', ['payer' => $payer])<div class="sm-inline-actions"><button type="submit" class="sm-btn">Save</button></div></form></details>
            @endif

            <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 700px;">
                <thead><tr><th>Date</th><th>Number</th><th>What</th><th class="sm-num">Amount</th><th class="sm-num">Received</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($incomes as $i)
                        @php [$l, $b] = $i->statusMeta(); @endphp
                        <tr><td>{{ $i->income_date->format('d M Y') }}</td><td><a href="{{ route('income.show', $i) }}" class="sm-name" style="text-decoration: none;">{{ $i->number }}</a></td><td>{{ \Illuminate\Support\Str::limit($i->title, 50) }}<div class="sm-meta">{{ $i->source?->name }}</div></td><td class="sm-num">{{ Money::format($i->amount, false) }}</td><td class="sm-num">{{ Money::format($i->in_kind ? $i->amount : ($i->received ?? 0), false) }}</td><td><span class="sm-badge {{ $b }}">{{ $l }}</span></td></tr>
                    @empty
                        <tr><td colspan="6"><div class="sm-empty" style="padding: 24px;"><p>Nothing recorded yet.</p></div></td></tr>
                    @endforelse
                </tbody></table></div></div>
        </div>
    </div>
</x-app-layout>
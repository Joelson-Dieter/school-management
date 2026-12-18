@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Stores and Feeding</h1><p class="sm-subtitle">What is in the store, what is running low, and today's meals.</p></div>
            @if ($canManage)<div class="sm-header-actions"><a href="{{ route('stores.issue') }}" class="sm-btn sm-btn-outline">Issue Stock</a><a href="{{ route('stores.receive') }}" class="sm-btn">Receive a Delivery</a></div>@endif</div>

        @include('stores._nav')
        @include('fees._alerts')

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Stock Value (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($stats['value'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Items in Stores</p><p class="sm-stat-value">{{ $stats['items'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Running Low</p><p class="sm-stat-value">{{ $stats['low'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Expiring Soon</p><p class="sm-stat-value">{{ $stats['expiring'] }}</p></div></div>
        </div>

        @if ($meals->isNotEmpty())
            <div class="sm-note" style="margin: 0 0 22px;"><strong>Today:</strong> {{ $meals->map(fn ($m) => $m->mealType?->name . ' (' . number_format($m->servings) . ' served, KES ' . number_format($m->cost_per_serving, 2) . ' each)')->implode(' · ') }}</div>
        @elseif ($canManage)
            <div class="sm-note" style="margin: 0 0 22px;">No meal has been recorded today. <a href="{{ route('feeding.service.create') }}" style="color: var(--sm-primary); font-weight: 600;">Record a meal</a>.</div>
        @endif

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;">
                <div class="sm-panel-head"><div><h2>Running Low</h2><p>At or below the reorder level</p></div></div>
                <div class="sm-panel-body">
                    @forelse ($low as $i)<div class="sm-kv"><span><a href="{{ route('stores.item', $i) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $i->name }}</a><br><small>{{ $i->category?->name }}</small></span><span class="sm-over">{{ $i->fmt($i->qty) }}<br><small>reorder at {{ $i->fmt($i->reorder_level) }}</small></span></div>
                    @empty<p class="sm-meta" style="margin: 0;">Nothing is below its reorder level.</p>@endforelse
                </div>
            </div>
            <div class="sm-panel" style="margin-bottom: 0;">
                <div class="sm-panel-head"><div><h2>Expiring Soon</h2><p>Within {{ config('stores.expiry_warn_days') }} days, earliest first</p></div></div>
                <div class="sm-panel-body">
                    @forelse ($expiring as $b)<div class="sm-kv"><span><a href="{{ route('stores.item', $b->item) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $b->item->name }}</a><br><small>{{ $b->item->fmt($b->qty_left) }}</small></span><span class="{{ $b->expiry_date->isPast() ? 'sm-over' : '' }}">{{ $b->expiry_date->isPast() ? 'EXPIRED ' : '' }}{{ $b->expiry_date->format('d M Y') }}</span></div>
                    @empty<p class="sm-meta" style="margin: 0;">Nothing is about to expire.</p>@endforelse
                </div>
            </div>
        </div>

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Stock Value by Category</h2></div></div><div class="sm-panel-body">
                @forelse ($byCat as $c)<div class="sm-kv"><span>{{ $c->name }}</span><span>{{ Money::format($c->v) }}</span></div>@empty<p class="sm-meta" style="margin: 0;">No stock yet.</p>@endforelse</div></div>
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Recent Movements</h2></div></div><div class="sm-panel-body">
                @forelse ($recent as $m)<div class="sm-kv"><span>{{ $m->item?->name }}<br><small>{{ $m->typeLabel() }} · {{ $m->moved_on->format('d M') }}</small></span><span class="{{ $m->quantity < 0 ? 'sm-flow-out' : 'sm-flow-in' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($m->quantity, 3), '0'), '.') }} {{ $m->item?->unit }}</span></div>@empty<p class="sm-meta" style="margin: 0;">Nothing yet.</p>@endforelse</div></div>
        </div>
    </div></div>
</x-app-layout>
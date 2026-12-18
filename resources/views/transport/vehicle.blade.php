<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $v->name }} · {{ $v->reg_no }}</h1><p class="sm-subtitle">{{ $v->seats }} seats · {{ number_format($v->odometer) }} km · {{ number_format($km) }} km this month · {{ ucfirst($v->status) }}@if ($v->asset) · asset <a href="{{ route('assets.show', $v->asset) }}" style="color: var(--sm-primary);">{{ $v->asset->tag }}</a>@endif</p></div>
            <div class="sm-header-actions"><a href="{{ route('transport.vehicles') }}" class="sm-btn sm-btn-outline">All Vehicles</a>@if ($canManage)<a href="{{ route('transport.vehicles.edit', $v) }}" class="sm-btn">Edit</a>@endif</div></div>
        @include('transport._nav')
        @include('fees._alerts')

        @if ($v->isBlocked())
            <div class="sm-alert"><div><strong>Blocked: {{ $v->blocked_reason }}</strong> This vehicle cannot start a trip.
                @if ($canManage)<form method="POST" action="{{ route('transport.vehicles.unblock', $v) }}" style="display: flex; gap: 6px; margin-top: 8px;">@csrf<input type="text" name="note" required maxlength="200" placeholder="What was done to put it right?" class="sm-input"><button type="submit" class="sm-btn">It is fixed</button></form>@endif</div></div>
        @endif

        @include('transport._docs', ['rows' => $rows, 'owner' => 'vehicle', 'ownerId' => $v->id, 'types' => config('transport.vehicle_docs'), 'canManage' => $canManage])

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div>@if ($canManage)@include('transport._check_form', ['vehicle' => $v])@endif
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Recent Checks</h2></div></div><div class="sm-panel-body">@forelse ($checks as $c)<div class="sm-kv"><span>{{ $c->check_date->format('D d M') }}<br><small>{{ $c->staff?->name }}</small></span><span class="{{ $c->critical_failed ? 'sm-over' : '' }}">{{ $c->critical_failed ? 'Failed' : ($c->failed ? $c->failed . ' minor' : 'Passed') }}</span></div>@empty<p class="sm-meta" style="margin: 0;">No checks yet.</p>@endforelse</div></div></div>

            <div>
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Fuel</h2></div></div><div class="sm-panel-body">
                    @forelse ($fuel as $f)<div class="sm-kv"><span>{{ $f->fuel_date->format('d M') }} · {{ $f->litres }} litres<br><small>{{ $f->station }}{{ $f->expense_id ? ' · expense recorded' : '' }}</small></span><span>KES {{ number_format($f->cost, 2) }}</span></div>@empty<p class="sm-meta" style="margin: 0 0 8px;">No fuel recorded.</p>@endforelse
                    @if ($canManage)<details style="margin-top: 10px;"><summary class="sm-panel-summary" style="padding: 0; background: none; color: var(--sm-primary);">Record fuel</summary>
                        <form method="POST" action="{{ route('transport.fuel.store') }}" style="display: grid; gap: 8px; margin-top: 10px;">@csrf<input type="hidden" name="vehicle_id" value="{{ $v->id }}">
                            <input type="date" name="fuel_date" required max="{{ today()->format('Y-m-d') }}" value="{{ today()->format('Y-m-d') }}" class="sm-input"><div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;"><input type="number" name="litres" step="0.01" min="1" required placeholder="Litres" class="sm-input"><input type="number" name="cost" step="0.01" min="1" required placeholder="Cost (KES)" class="sm-input"></div>
                            <input type="number" name="odometer" min="0" placeholder="Odometer (km)" class="sm-input"><input type="text" name="station" maxlength="80" placeholder="Fuel station" class="sm-input"><label class="sm-check"><input type="checkbox" name="expense" value="1" checked> Create the expense</label><button type="submit" class="sm-btn">Save</button></form></details>@endif</div></div>

                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Recent Incidents</h2></div></div><div class="sm-panel-body">@forelse ($incidents as $i)<div class="sm-kv"><span>{{ $i->typeLabel() }} · {{ $i->occurred_at->format('d M') }}<br><small>{{ \Illuminate\Support\Str::limit($i->description, 60) }}</small></span><span>{{ ucfirst($i->status) }}</span></div>@empty<p class="sm-meta" style="margin: 0;">None.</p>@endforelse</div></div>
            </div>
        </div>
    </div></div>
</x-app-layout>
@php use App\Support\Money; [$cl, $cb] = $asset->conditionMeta(); @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $asset->tag }}: {{ $asset->name }}</h1><p class="sm-subtitle"><span class="sm-badge {{ $cb }}">{{ $cl }}</span> &nbsp;{{ $asset->statusLabel() }} · {{ $asset->category?->name }} · {{ $asset->quantity }} {{ $asset->quantity === 1 ? 'item' : 'items' }}{{ $parent ? ' · split from ' . $parent->tag : '' }}</p></div>
            <div class="sm-header-actions no-print"><a href="{{ route('assets.index') }}" class="sm-btn sm-btn-outline">Register</a><a href="{{ route('assets.labels', ['ids' => [$asset->id]]) }}" target="_blank" class="sm-btn sm-btn-outline">Label</a>
                @if ($canManage)<a href="{{ route('maintenance.create', ['tag' => $asset->tag]) }}" class="sm-btn sm-btn-outline">Report a Problem</a><a href="{{ route('assets.create', ['clone' => $asset->id]) }}" class="sm-btn sm-btn-outline">Add Another Like This</a><a href="{{ route('assets.edit', $asset) }}" class="sm-btn">Edit</a>@endif</div></div>
        @include('assets._nav')
        @include('fees._alerts')

        @if ($asset->status === 'disposal_requested')
            <div class="sm-alert"><div><strong>Disposal requested</strong> by {{ $asset->requester?->name }}: {{ config('assets.disposal_reasons.' . $asset->disposal_reason) }}. {{ $asset->disposal_note }}</div></div>
            @if ($canApprove)<div class="sm-steps-2" style="margin-bottom: 24px;">
                <form method="POST" action="{{ route('assets.dispose.approve', $asset) }}" class="sm-panel" style="margin-bottom: 0;">@csrf<div class="sm-panel-body"><button type="submit" class="sm-btn" style="width: 100%;" onclick="return confirm('Approve this disposal?')">Approve Disposal</button></div></form>
                <form method="POST" action="{{ route('assets.dispose.reject', $asset) }}" class="sm-panel" style="margin-bottom: 0;">@csrf<div class="sm-panel-body"><input type="text" name="reason" required maxlength="300" placeholder="Why not?" class="sm-input" style="margin-bottom: 8px;"><button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Do Not Approve</button></div></form></div>@endif
        @elseif ($asset->status === 'disposed')
            <div class="sm-note" style="margin: 0 0 22px;"><strong>Disposed {{ $asset->disposal_on?->format('d M Y') }}:</strong> {{ config('assets.disposal_reasons.' . $asset->disposal_reason) }}. {{ $asset->disposal_note }} Approved by {{ $asset->approver?->name }}.{{ $asset->disposal_proceeds ? ' Proceeds KES ' . number_format($asset->disposal_proceeds, 2) . '.' : '' }}</div>
        @endif

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Cost (KES)</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($v['cost'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Depreciation to Date</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($v['accum'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Net Book Value</p><p class="sm-stat-value" style="font-size: 22px;">{{ Money::format($v['nbv'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Warranty</p><p class="sm-stat-value" style="font-size: 18px;">{{ $asset->warranty_until ? ($asset->warrantyActive() ? 'Until ' : 'Ended ') . $asset->warranty_until->format('d M Y') : 'None' }}</p></div></div>
        </div>

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div>
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>Details</h2></div></div><div class="sm-panel-body">
                    <div class="sm-kv"><span>Location</span><span>{{ $asset->location?->name ?? '-' }}</span></div>
                    <div class="sm-kv"><span>Held by</span><span>{{ $asset->custodian?->name ?? $asset->custodian_note ?? '-' }}</span></div>
                    <div class="sm-kv"><span>Make and model</span><span>{{ trim($asset->make . ' ' . $asset->model) ?: '-' }}</span></div>
                    <div class="sm-kv"><span>Serial number</span><span>{{ $asset->serial ?: '-' }}</span></div>
                    <div class="sm-kv"><span>Acquired</span><span>{{ $asset->purchase_date?->format('d M Y') ?? '-' }} · {{ config('assets.funding.' . $asset->funding) }}</span></div>
                    <div class="sm-kv"><span>Supplier</span><span>{{ $asset->vendor?->name ?? '-' }}</span></div>
                    <div class="sm-kv"><span>Paid by</span><span>@if ($asset->expense)<a href="{{ route('expenses.show', $asset->expense) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $asset->expense->number }}</a>@else - @endif</span></div>
                    <div class="sm-kv"><span>Useful life</span><span>{{ $v['life'] ?: '-' }} years · KES {{ number_format($v['annual'], 2) }} a year</span></div>
                    <div class="sm-kv"><span>Condition checked</span><span>{{ $asset->condition_checked_on?->format('d M Y') ?? '-' }} · verified {{ $asset->verified_on?->format('d M Y') ?? 'never' }}</span></div>
                    @if ($asset->description)<div class="sm-note" style="margin-top: 12px;">{{ $asset->description }}</div>@endif
                </div></div>

                <div class="sm-panel"><div class="sm-panel-head"><div><h2>History</h2></div></div><div class="sm-panel-body">
                    @foreach ($asset->events as $e)<div class="sm-kv"><span><strong>{{ $e->summary }}</strong>@if ($e->detail)<br><small>{{ $e->detail }}</small>@endif</span><span>{{ $e->event_on->format('d M Y') }}<br><small>{{ $e->user?->name }}</small></span></div>@endforeach</div></div>

                @if ($asset->jobs->isNotEmpty())<div class="sm-panel"><div class="sm-panel-head"><div><h2>Maintenance</h2></div></div><div class="sm-panel-body">@foreach ($asset->jobs as $j)@php [$jl, $jb] = $j->statusMeta(); @endphp<div class="sm-kv"><span><a href="{{ route('maintenance.show', $j) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $j->number }}</a> {{ $j->title }}</span><span><span class="sm-badge {{ $jb }}">{{ $jl }}</span></span></div>@endforeach</div></div>@endif

                @if ($asset->files->isNotEmpty())<div class="sm-panel"><div class="sm-panel-head"><div><h2>Photos and Documents</h2></div></div><div class="sm-panel-body" style="display: flex; gap: 8px; flex-wrap: wrap;">@foreach ($asset->files as $f)<a href="{{ route('assets.file', $f) }}" target="_blank" rel="noopener" class="sm-btn sm-btn-sm sm-btn-outline">{{ ucfirst($f->kind) }}: {{ \Illuminate\Support\Str::limit($f->original_name, 26) }}</a>@endforeach</div></div>@endif
            </div>

            @if ($canManage && $asset->status !== 'disposed')
                <div class="no-print">
                    <form method="POST" action="{{ route('assets.move', $asset) }}" class="sm-panel">@csrf<div class="sm-panel-head"><div><h2>Move or Hand Over</h2></div></div><div class="sm-panel-body" style="display: grid; gap: 8px;">
                        <select name="location_id" class="sm-input"><option value="">No location</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected($asset->location_id === $l->id)>{{ $l->name }}</option>@endforeach</select>
                        <select name="custodian_id" class="sm-input"><option value="">Nobody in particular</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected($asset->custodian_id === $u->id)>{{ $u->name }}</option>@endforeach</select>
                        <input type="text" name="custodian_note" maxlength="120" value="{{ $asset->custodian_note }}" placeholder="Or a department" class="sm-input">
                        @if ($asset->quantity > 1)<input type="number" name="quantity" min="1" max="{{ $asset->quantity }}" value="{{ $asset->quantity }}" class="sm-input"><p class="sm-hint" style="margin: 0;">Move fewer than {{ $asset->quantity }} and that part becomes its own tagged record.</p>@endif
                        <input type="text" name="note" maxlength="500" placeholder="Reason (optional)" class="sm-input"><button type="submit" class="sm-btn">Move</button></div></form>

                    <form method="POST" action="{{ route('assets.condition', $asset) }}" class="sm-panel">@csrf<div class="sm-panel-head"><div><h2>Condition</h2></div></div><div class="sm-panel-body" style="display: grid; gap: 8px;">
                        <select name="rating" class="sm-input">@foreach (config('assets.conditions') as $k => [$l])<option value="{{ $k }}" @selected($asset->condition_rating === $k)>{{ $l }}</option>@endforeach</select><input type="text" name="note" maxlength="500" placeholder="What did you see?" class="sm-input"><button type="submit" class="sm-btn sm-btn-outline">Record Condition</button></div></form>

                    <form method="POST" action="{{ route('assets.note', $asset) }}" class="sm-panel">@csrf<div class="sm-panel-body" style="display: grid; gap: 8px;"><input type="text" name="note" required maxlength="255" placeholder="Add a note to the history" class="sm-input"><button type="submit" class="sm-btn sm-btn-outline">Add Note</button></div></form>

                    <form method="POST" action="{{ route('assets.upload', $asset) }}" enctype="multipart/form-data" class="sm-panel">@csrf<div class="sm-panel-body" style="display: grid; gap: 8px;"><select name="kind" class="sm-input"><option value="photo">Photo</option><option value="invoice">Invoice</option><option value="warranty">Warranty</option><option value="other">Other</option></select><input type="file" name="files[]" multiple required accept=".jpg,.jpeg,.png,.webp,.pdf" class="sm-input" style="height: auto; padding: 9px 12px;"><button type="submit" class="sm-btn sm-btn-outline">Add Files</button></div></form>

                    @if ($asset->status !== 'disposal_requested')
                        <details class="sm-panel"><summary class="sm-panel-summary">Dispose of, or write off</summary>
                            <form method="POST" action="{{ route('assets.dispose', $asset) }}" class="sm-inline-form" style="border-bottom: none; display: grid; gap: 8px;">@csrf
                                <select name="reason" class="sm-input">@foreach (config('assets.disposal_reasons') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                                <input type="date" name="disposal_on" required max="{{ today()->format('Y-m-d') }}" value="{{ today()->format('Y-m-d') }}" class="sm-input">
                                @if ($asset->quantity > 1)<input type="number" name="quantity" min="1" max="{{ $asset->quantity }}" value="{{ $asset->quantity }}" class="sm-input">@endif
                                <input type="number" name="proceeds" min="0" step="0.01" placeholder="Money received if sold (KES)" class="sm-input"><input type="text" name="note" required maxlength="300" placeholder="What happened?" class="sm-input">
                                <button type="submit" class="sm-btn sm-btn-outline">Request Disposal</button></form></details>
                    @endif
                </div>
            @endif
        </div>
    </div></div>
</x-app-layout>
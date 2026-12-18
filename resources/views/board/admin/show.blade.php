@php [$sl, $sb] = $d->statusMeta(); @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $d->title }}</h1><p class="sm-subtitle"><span class="sm-badge {{ $sb }}">{{ $sl }}</span> &nbsp;{{ $d->categoryLabel() }} · {{ $d->periodLabel() }} · version {{ $d->version }} · published {{ $d->published_at?->format('d M Y') }} by {{ $d->publisher?->name }}</p></div>
            <div class="sm-header-actions"><a href="{{ route('board.admin') }}" class="sm-btn sm-btn-outline">Back</a>@if ($d->status === 'published')<a href="{{ route('board.download', $d) }}" class="sm-btn sm-btn-outline">Download</a>@endif</div></div>
        @include('fees._alerts')

        @if ($d->status === 'withdrawn')<div class="sm-note" style="margin: 0 0 22px;"><strong>Withdrawn</strong> {{ $d->withdrawn_at?->format('d M Y') }}: {{ $d->withdraw_reason }}</div>@endif
        <div class="sm-note" style="margin: 0 0 22px;">{{ $d->summary }} · fingerprint {{ substr((string) $d->hash, 0, 16) }}... (checked on every download)</div>

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Downloaded by {{ $readers }} of {{ $members }}</h2></div></div><div class="sm-panel-body">
                @forelse ($log as $l)<div class="sm-kv"><span>{{ $l->user?->name }}</span><span>{{ $l->downloaded_at->format('d M Y, H:i') }}</span></div>@empty<p class="sm-meta" style="margin: 0;">Nobody has downloaded it yet.</p>@endforelse</div></div>
            <div class="sm-panel" style="margin-bottom: 0;"><div class="sm-panel-head"><div><h2>Not Yet Downloaded</h2></div></div><div class="sm-panel-body">
                @forelse ($waiting as $m)<div class="sm-kv"><span>{{ $m->user?->name }}</span><span>{{ $m->position }}</span></div>@empty<p class="sm-meta" style="margin: 0;">Every current member has it.</p>@endforelse</div></div>
        </div>

        @if ($d->status === 'published')
            <form method="POST" action="{{ route('board.admin.withdraw', $d) }}" class="sm-panel" onsubmit="return confirm('Withdraw this from the board?')">@csrf<div class="sm-panel-body"><label class="sm-label">Withdraw from the board</label><input type="text" name="reason" required maxlength="300" placeholder="Why?" class="sm-input @error('reason') sm-input-error @enderror" style="margin-bottom: 10px;">@error('reason') <p class="sm-error">{{ $message }}</p> @enderror<button type="submit" class="sm-btn sm-btn-outline">Withdraw</button></div></form>
        @elseif ($d->status === 'withdrawn')
            <form method="POST" action="{{ route('board.admin.restore', $d) }}" class="sm-panel">@csrf<div class="sm-panel-body"><button type="submit" class="sm-btn sm-btn-outline">Restore to the Board</button></div></form>
        @endif
    </div></div>
</x-app-layout>
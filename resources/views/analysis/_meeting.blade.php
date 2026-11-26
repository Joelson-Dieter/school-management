@php [$statusLabel, $statusBadge] = \App\Support\Analysis::STATUS[$g['status']]; @endphp

<div class="sm-meet">
    <strong>{{ $g['meeting'] !== null ? $g['meeting'] . '%' : '-' }}</strong>
    <span class="sm-badge {{ $statusBadge }}">{{ $statusLabel }}</span>
</div>
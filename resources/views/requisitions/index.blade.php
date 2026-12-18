@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div><h1 class="sm-title">Requisitions</h1><p class="sm-subtitle">{{ $leader ? 'Requests for materials from staff.' : 'Ask the school for what you need to teach.' }}</p></div>
                <a href="{{ route('requisitions.create') }}" class="sm-btn">New Request</a>
            </div>

            @include('finance._nav')
            @include('fees._alerts')

            <div class="sm-tabs">
                <a href="{{ route('requisitions.index') }}" class="sm-tab {{ request('status') ? '' : 'is-active' }}">All</a>
                @foreach (\App\Models\Requisition::STATUSES as $k => [$l])<a href="{{ route('requisitions.index', ['status' => $k]) }}" class="sm-tab {{ request('status') === $k ? 'is-active' : '' }}">{{ $l }} <small>{{ $counts[$k] ?? 0 }}</small></a>@endforeach
            </div>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 860px;">
                        <thead><tr><th>Request</th>@if ($leader)<th>From</th>@endif<th>Needed by</th><th class="sm-num">Estimate (KES)</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($requisitions as $q)
                                @php [$l, $b] = $q->statusMeta(); @endphp
                                <tr>
                                    <td><a href="{{ route('requisitions.show', $q) }}" class="sm-name" style="text-decoration: none;">{{ $q->title }}</a><div class="sm-meta">{{ $q->number }} · {{ $q->created_at->format('d M Y') }}</div></td>
                                    @if ($leader)<td>{{ $q->requester?->name }}</td>@endif
                                    <td>{{ $q->needed_by?->format('d M Y') ?? '-' }}</td>
                                    <td class="sm-num">{{ Money::format($q->estimated_total, false) }}</td>
                                    <td><span class="sm-badge {{ $b }}">{{ $l }}</span></td>
                                    <td>
                                        @if ($canBuy && $q->status === 'approved')<a href="{{ route('expenses.create', ['requisition' => $q->id]) }}" class="sm-btn sm-btn-sm">Record Purchase</a>
                                        @else<a href="{{ route('requisitions.show', $q) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a>@endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="sm-empty"><h3>No requests</h3><p>Need chalk, charts or lab materials? Make a request and the headteacher is told.</p><a href="{{ route('requisitions.create') }}" class="sm-btn">New Request</a></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($requisitions->hasPages())
                    <div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $requisitions->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $requisitions->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $requisitions->currentPage() }} of {{ $requisitions->lastPage() }}</span><a href="{{ $requisitions->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $requisitions->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
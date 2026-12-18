@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div><h1 class="sm-title">{{ $vendor->name }}</h1><p class="sm-subtitle">{{ $vendor->contact_person }} {{ $vendor->phone ? '· ' . $vendor->phone : '' }} {{ $vendor->active ? '' : '· hidden' }}</p></div>
                <div class="sm-header-actions">
                    <a href="{{ route('vendors.index') }}" class="sm-btn sm-btn-outline">All Vendors</a>
                    @if ($canManage)
                        <form method="POST" action="{{ route('vendors.toggle', $vendor) }}">@csrf<button type="submit" class="sm-btn sm-btn-outline">{{ $vendor->active ? 'Hide Vendor' : 'Show Vendor' }}</button></form>
                    @endif
                </div>
            </div>

            @include('finance._nav')
            @include('fees._alerts')

            <div class="sm-stats" style="grid-template-columns: repeat(2, 1fr);">
                <div class="sm-stat"><div><p class="sm-stat-label">Paid (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($paid, false) }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Approved, Still Owed (KES)</p><p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($owed, false) }}</p></div></div>
            </div>

            @if ($canManage)
                <details class="sm-panel">
                    <summary class="sm-panel-summary">Edit vendor details</summary>
                    <form method="POST" action="{{ route('vendors.update', $vendor) }}" class="sm-inline-form" style="border-bottom: none;">
                        @csrf @method('PUT')
                        @include('vendors._fields', ['vendor' => $vendor])
                        <div class="sm-inline-actions"><button type="submit" class="sm-btn">Save</button></div>
                    </form>
                </details>
            @elseif ($vendor->pay_details)
                <div class="sm-note" style="margin: 0 0 22px;">{{ $vendor->pay_details }}</div>
            @endif

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 700px;">
                        <thead><tr><th>Date</th><th>Number</th><th>Description</th><th>Category</th><th class="sm-num">Amount</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($expenses as $e)
                                @php [$l, $b] = $e->statusMeta(); @endphp
                                <tr><td>{{ $e->expense_date->format('d M Y') }}</td><td><a href="{{ route('expenses.show', $e) }}" class="sm-name" style="text-decoration: none;">{{ $e->number }}</a></td><td>{{ \Illuminate\Support\Str::limit($e->description, 60) }}</td><td>{{ $e->category?->name }}</td><td class="sm-num">{{ Money::format($e->amount, false) }}</td><td><span class="sm-badge {{ $b }}">{{ $l }}</span></td></tr>
                            @empty
                                <tr><td colspan="6"><div class="sm-empty" style="padding: 28px;"><p>No expenses recorded for this vendor.</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
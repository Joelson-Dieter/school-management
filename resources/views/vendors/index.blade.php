@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header"><div><h1 class="sm-title">Vendors</h1><p class="sm-subtitle">Suppliers and service providers, with what has been paid to each.</p></div></div>

            @include('finance._nav')
            @include('fees._alerts')

            @if ($canManage)
                <details class="sm-panel" {{ $errors->any() ? 'open' : '' }}>
                    <summary class="sm-panel-summary">Add a vendor</summary>
                    <form method="POST" action="{{ route('vendors.store') }}" class="sm-inline-form" style="border-bottom: none;">
                        @csrf
                        @include('vendors._fields', ['vendor' => null])
                        <div class="sm-inline-actions"><button type="submit" class="sm-btn">Add Vendor</button></div>
                    </form>
                </details>
            @endif

            <form method="GET" action="{{ route('vendors.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 2fr auto auto;">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, contact or phone..." class="sm-input">
                    <label class="sm-check"><input type="checkbox" name="show" value="all" @checked(request('show') === 'all')> Include hidden</label>
                    <button type="submit" class="sm-btn">Search</button>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 820px;">
                        <thead><tr><th>Vendor</th><th>Contact</th><th>Pay details</th><th>Expenses</th><th class="sm-num">Paid (KES)</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($vendors as $v)
                                <tr style="{{ $v->active ? '' : 'opacity: .55;' }}">
                                    <td><a href="{{ route('vendors.show', $v) }}" class="sm-name" style="text-decoration: none;">{{ $v->name }}</a></td>
                                    <td>{{ $v->contact_person }}<div class="sm-meta">{{ $v->phone }}{{ $v->email ? ' · ' . $v->email : '' }}</div></td>
                                    <td class="sm-meta">{{ $v->pay_details ?: '-' }}</td>
                                    <td>{{ $v->expense_count }}</td>
                                    <td class="sm-num">{{ Money::format($v->total_paid ?? 0, false) }}</td>
                                    <td><a href="{{ route('vendors.show', $v) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="sm-empty"><h3>No vendors yet</h3><p>Add the suppliers you buy from regularly.</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($vendors->hasPages())
                    <div class="sm-footer"><p></p><div class="sm-pager">
                        <a href="{{ $vendors->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $vendors->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                        <span>Page {{ $vendors->currentPage() }} of {{ $vendors->lastPage() }}</span>
                        <a href="{{ $vendors->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $vendors->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                    </div></div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
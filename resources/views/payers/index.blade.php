@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">
            <div class="sm-header"><div><h1 class="sm-title">Donors &amp; Clients</h1><p class="sm-subtitle">Who gives to the school or hires its facilities, with the total received from each.</p></div>
                <a href="{{ route('income.index') }}" class="sm-btn sm-btn-outline">Other Income</a></div>

            @include('finance._nav')
            @include('fees._alerts')

            @if ($canManage)
                <details class="sm-panel" {{ $errors->any() ? 'open' : '' }}>
                    <summary class="sm-panel-summary">Add a donor or client</summary>
                    <form method="POST" action="{{ route('payers.store') }}" class="sm-inline-form" style="border-bottom: none;">
                        @csrf @include('payers._fields', ['payer' => null])
                        <div class="sm-inline-actions"><button type="submit" class="sm-btn">Add</button></div>
                    </form>
                </details>
            @endif

            <form method="GET" action="{{ route('payers.index') }}" class="sm-panel"><div class="sm-filters" style="grid-template-columns: 2fr auto auto;">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, contact or phone..." class="sm-input">
                <label class="sm-check"><input type="checkbox" name="show" value="all" @checked(request('show') === 'all')> Include hidden</label>
                <button type="submit" class="sm-btn">Search</button></div></form>

            <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;">
                <thead><tr><th>Name</th><th>Type</th><th>Contact</th><th class="sm-num">Received (KES)</th><th></th></tr></thead>
                <tbody>
                    @forelse ($payers as $p)
                        <tr style="{{ $p->active ? '' : 'opacity: .55;' }}">
                            <td><a href="{{ route('payers.show', $p) }}" class="sm-name" style="text-decoration: none;">{{ $p->name }}</a></td>
                            <td>{{ $types[$p->type] ?? $p->type }}</td>
                            <td>{{ $p->contact_person }}<div class="sm-meta">{{ $p->phone }}{{ $p->email ? ' · ' . $p->email : '' }}</div></td>
                            <td class="sm-num">{{ Money::format($totals[$p->id] ?? 0, false) }}</td>
                            <td><a href="{{ route('payers.show', $p) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="sm-empty"><h3>No donors or clients yet</h3><p>Add the people and organisations who give to the school or hire its facilities.</p></div></td></tr>
                    @endforelse
                </tbody></table></div>
                @if ($payers->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $payers->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $payers->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $payers->currentPage() }} of {{ $payers->lastPage() }}</span><a href="{{ $payers->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $payers->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
            </div>
        </div>
    </div>
</x-app-layout>
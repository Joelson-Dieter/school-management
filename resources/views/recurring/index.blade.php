@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">

        <div class="sm-header">
            <div><h1 class="sm-title">Recurring Bills and Income</h1><p class="sm-subtitle">Rent, electricity, hire and other regular items. Check each one and confirm it with the real amount.</p></div>
            @if ($canManage)
                <div class="sm-header-actions">
                    <form method="POST" action="{{ route('recurring.check') }}">@csrf<button type="submit" class="sm-btn sm-btn-outline">Check for New Items</button></form>
                    <a href="{{ route('recurring.create') }}" class="sm-btn">New Recurring Item</a>
                </div>
            @endif
        </div>

        @include('finance._nav')
        @include('recurring._nav')
        @include('fees._alerts')

        @unless ($alive)
            <div class="sm-alert"><div>The scheduler is not running, so new items appear only when you press <strong>Check for New Items</strong>. Ask your administrator to start it (see the deployment guide).</div></div>
        @endunless

        <datalist id="skipReasons"><option value="Already recorded"><option value="No bill this month"><option value="School closed"><option value="Not needed"></datalist>

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Due Now</p><p class="sm-stat-value">{{ $counts['due'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Coming Up</p><p class="sm-stat-value">{{ $counts['upcoming'] }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Active Templates</p><p class="sm-stat-value">{{ $templates }}</p></div></div>
        </div>

        <div class="sm-tabs">
            <a href="{{ route('recurring.index') }}" class="sm-tab {{ $history ? '' : 'is-active' }}">To confirm</a>
            <a href="{{ route('recurring.index', ['tab' => 'history']) }}" class="sm-tab {{ $history ? 'is-active' : '' }}">History</a>
        </div>

        @if (! $history)

            @if ($canManage && $due->contains(fn ($o) => $o->template->amount_mode === 'fixed'))
                <form method="POST" action="{{ route('recurring.confirm_all') }}" class="sm-panel" onsubmit="return confirm('Confirm every due item with a fixed amount? They are not marked paid or received.')">
                    @csrf
                    <div class="sm-panel-body" style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
                        <strong>Routine items</strong><span class="sm-meta">Confirms every due item with a fixed amount (rent, internet). You pay or receive them afterwards. Variable bills still need their real amount.</span>
                        <button type="submit" class="sm-btn sm-btn-outline">Confirm All Fixed-Amount Items</button>
                    </div>
                </form>
            @endif

            @forelse ($due as $o)
                @include('recurring._row', ['o' => $o])
            @empty
                @if ($upcoming->isEmpty())
                    <div class="sm-panel"><div class="sm-empty"><h3>Nothing to confirm</h3><p>{{ $templates ? 'New items appear a few days before they fall due.' : 'Set up a recurring bill or income, and it will appear here when it falls due.' }}</p>
                        @if ($canManage)<a href="{{ route('recurring.create') }}" class="sm-btn">{{ $templates ? 'New Recurring Item' : 'Set One Up' }}</a>@endif</div></div>
                @endif
            @endforelse

            @if ($upcoming->isNotEmpty())
                <h2 style="margin: 28px 0 12px; font-size: 18px; color: var(--sm-primary);">Coming up</h2>
                @foreach ($upcoming as $o)
                    @include('recurring._row', ['o' => $o])
                @endforeach
            @endif

        @else

            <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 860px;">
                <thead><tr><th>Due</th><th>Item</th><th class="sm-num">Amount (KES)</th><th>Result</th><th>By</th></tr></thead>
                <tbody>
                    @forelse ($done as $o)
                        <tr>
                            <td>{{ $o->due_date->format('d M Y') }}</td>
                            <td><strong>{{ $o->template?->name }}</strong><div class="sm-meta">{{ $o->period_label }}</div></td>
                            <td class="sm-num">{{ Money::format($o->amount, false) }}</td>
                            <td>
                                @if ($o->status === 'skipped')<span class="sm-badge sm-badge-suspended">Skipped</span><div class="sm-meta">{{ $o->skip_reason }}</div>
                                @elseif ($o->expense)<a href="{{ route('expenses.show', $o->expense) }}" class="sm-name" style="text-decoration: none;">{{ $o->expense->number }}</a><div class="sm-meta">{{ $o->expense->statusMeta()[0] }}</div>
                                @elseif ($o->income)<a href="{{ route('income.show', $o->income) }}" class="sm-name" style="text-decoration: none;">{{ $o->income->number }}</a><div class="sm-meta">{{ $o->income->statusMeta()[0] }}</div>
                                @else<span class="sm-meta">The record was removed</span>@endif
                            </td>
                            <td>{{ $o->confirmer?->name }}<div class="sm-meta">{{ $o->confirmed_at?->format('d M, H:i') }}</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="sm-empty" style="padding: 28px;"><p>Nothing has been confirmed or skipped yet.</p></div></td></tr>
                    @endforelse
                </tbody></table></div>
                @if ($done->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $done->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $done->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $done->currentPage() }} of {{ $done->lastPage() }}</span><a href="{{ $done->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $done->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
            </div>

        @endif

    </div></div>

    <script>
        document.querySelectorAll('.js-pay').forEach(function (box) {
            var target = document.getElementById(box.dataset.box);
            function sync() { target.style.display = box.checked ? '' : 'none'; }
            box.addEventListener('change', sync); sync();
        });
    </script>
</x-app-layout>
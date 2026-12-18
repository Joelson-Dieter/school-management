@php use App\Support\Money; use App\Support\Finance; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header"><div><h1 class="sm-title">Cash Book</h1><p class="sm-subtitle">What each account has received and paid out, with a running balance.</p></div>
                <div class="sm-header-actions no-print"><button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print</button></div></div>

            @include('finance._nav')
            @include('fees._alerts')

            <div class="sm-stats">
                @foreach (Finance::ACCOUNTS as $key => $name)
                    <a href="{{ route('finance.cashbook', ['account' => $key]) }}" class="sm-stat" style="text-decoration: none; {{ $account === $key ? 'border-color: var(--sm-primary);' : '' }}"><div>
                        <p class="sm-stat-label">{{ $name }} (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($balances[$key], false) }}</p></div></a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('finance.cashbook') }}" class="sm-panel no-print">
                <div class="sm-filters" style="grid-template-columns: 1.2fr 1fr 1fr auto;">
                    <select name="account" class="sm-input">@foreach (Finance::ACCOUNTS as $key => $name)<option value="{{ $key }}" @selected($account === $key)>{{ $name }}</option>@endforeach</select>
                    <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="sm-input">
                    <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="sm-input">
                    <button type="submit" class="sm-btn">Show</button>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>{{ Finance::ACCOUNTS[$account] }}: {{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}</h2>
                    <p>Opening {{ Money::format($ledger['opening']) }} &middot; in {{ Money::format($ledger['in']) }} &middot; out {{ Money::format($ledger['out']) }} &middot; closing {{ Money::format($ledger['closing']) }}</p></div></div>
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 860px;">
                        <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th>Details</th><th class="sm-num">In</th><th class="sm-num">Out</th><th class="sm-num">Balance</th></tr></thead>
                        <tbody>
                            <tr><td colspan="6"><em>Opening balance</em></td><td class="sm-num">{{ Money::format($ledger['opening'], false) }}</td></tr>
                            @forelse ($ledger['rows'] as $row)
                                <tr>
                                    <td>{{ $row['date']->format('d M Y') }}</td><td>{{ $row['kind'] }}</td><td>{{ $row['ref'] }}</td><td>{{ \Illuminate\Support\Str::limit($row['text'], 70) }}</td>
                                    <td class="sm-num sm-flow-in">{{ $row['in'] ? Money::format($row['in'], false) : '' }}</td><td class="sm-num sm-flow-out">{{ $row['out'] ? Money::format($row['out'], false) : '' }}</td><td class="sm-num">{{ Money::format($row['bal'], false) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7"><div class="sm-empty" style="padding: 24px;"><p>No movements in this period.</p></div></td></tr>
                            @endforelse
                            <tr class="sm-grand-row"><td colspan="4">Closing balance</td><td class="sm-num">{{ Money::format($ledger['in'], false) }}</td><td class="sm-num">{{ Money::format($ledger['out'], false) }}</td><td class="sm-num">{{ Money::format($ledger['closing'], false) }}</td></tr>
                        </tbody>
                    </table>
                </div>
                @if ($ledger['truncated'])<div class="sm-footer"><p>Showing the first 600 lines. Narrow the dates to see the rest.</p></div>@endif
            </div>

            @if ($canManage)
                <div class="sm-steps-2 no-print" style="margin-bottom: 24px;">
                    <form method="POST" action="{{ route('finance.accounts.save') }}" class="sm-panel" style="margin-bottom: 0;">
                        @csrf @method('PUT')
                        <div class="sm-panel-head"><div><h2>Opening Balances</h2><p>What each account held at the start of the date you set. Earlier movements are ignored.</p></div></div>
                        <div class="sm-panel-body">
                            @foreach (Finance::ACCOUNTS as $key => $name)
                                <div class="sm-grid-2" style="margin-bottom: 10px;">
                                    <div class="sm-field"><label class="sm-label">{{ $name }} (KES)</label><input type="number" step="0.01" name="opening[{{ $key }}]" value="{{ old("opening.{$key}", $accounts[$key]?->opening_balance ?? 0) }}" class="sm-input"></div>
                                    <div class="sm-field"><label class="sm-label">As at</label><input type="date" name="opening_date[{{ $key }}]" value="{{ old("opening_date.{$key}", $accounts[$key]?->opening_date?->format('Y-m-d')) }}" class="sm-input"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="sm-form-footer"><button type="submit" class="sm-btn">Save Opening Balances</button></div>
                    </form>

                    <div>
                        <form method="POST" action="{{ route('finance.transfers.store') }}" class="sm-panel">
                            @csrf
                            <div class="sm-panel-head"><div><h2>Move Money Between Accounts</h2><p>Banking cash, or withdrawing from M-Pesa</p></div></div>
                            <div class="sm-panel-body">
                                <div class="sm-grid-2" style="margin-bottom: 10px;">
                                    <div class="sm-field"><label class="sm-label">From</label><select name="from_method" class="sm-input">@foreach (Finance::ACCOUNTS as $k => $n)<option value="{{ $k }}" @selected(old('from_method') === $k)>{{ $n }}</option>@endforeach</select></div>
                                    <div class="sm-field"><label class="sm-label">To</label><select name="to_method" class="sm-input @error('to_method') sm-input-error @enderror">@foreach (Finance::ACCOUNTS as $k => $n)<option value="{{ $k }}" @selected(old('to_method', 'bank') === $k)>{{ $n }}</option>@endforeach</select>@error('to_method') <p class="sm-error">{{ $message }}</p> @enderror</div>
                                    <div class="sm-field"><label class="sm-label">Amount (KES)</label><input type="number" name="amount" min="1" step="0.01" required value="{{ old('amount') }}" class="sm-input @error('amount') sm-input-error @enderror"></div>
                                    <div class="sm-field"><label class="sm-label">Date</label><input type="date" name="transfer_date" required max="{{ today()->format('Y-m-d') }}" value="{{ old('transfer_date', today()->format('Y-m-d')) }}" class="sm-input"></div>
                                </div>
                                <div class="sm-field"><label class="sm-label">Reference or note</label><input type="text" name="note" maxlength="200" value="{{ old('note') }}" placeholder="Deposit slip number" class="sm-input"></div>
                            </div>
                            <div class="sm-form-footer"><button type="submit" class="sm-btn">Record Transfer</button></div>
                        </form>

                        @if ($transfers->isNotEmpty())
                            <div class="sm-panel">
                                <div class="sm-panel-head"><div><h2>Recent Transfers</h2></div></div>
                                <div class="sm-panel-body">
                                    @foreach ($transfers as $t)
                                        <div class="sm-kv"><span>{{ $t->transfer_date->format('d M') }}: {{ Finance::ACCOUNTS[$t->from_method] }} → {{ Finance::ACCOUNTS[$t->to_method] }}<br><small>{{ $t->note }}</small></span>
                                            <span>{{ Money::format($t->amount, false) }}
                                                <form method="POST" action="{{ route('finance.transfers.destroy', $t) }}" style="display: inline;" onsubmit="return confirm('Remove this transfer?')">@csrf @method('DELETE')<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline" style="margin-left: 8px;">Remove</button></form></span></div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
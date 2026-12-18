@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Record a Sponsor Payment</h1><p class="sm-subtitle">The money is applied to each learner's fee account, oldest unpaid invoice first, and each learner gets a fee receipt.</p></div><a href="{{ route('sponsor.dues') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')

        <form method="GET" action="{{ route('sponsor.payment') }}" class="sm-panel"><div class="sm-filters" style="grid-template-columns: 2fr auto;"><select name="sponsor" class="sm-input"><option value="">Choose the sponsor</option>@foreach ($sponsors as $s)<option value="{{ $s->id }}" @selected($sponsor?->id === $s->id)>{{ $s->name }}</option>@endforeach</select><button type="submit" class="sm-btn">Show What They Owe</button></div></form>

        @if ($sponsor)
            @if ($rows->isEmpty())
                <div class="sm-panel"><div class="sm-empty"><h3>Nothing is owed</h3><p>{{ $sponsor->name }} owes nothing right now. Generate this term's dues first.</p></div></div>
            @else
                <form method="POST" action="{{ route('sponsor.payment.store') }}" class="sm-panel">@csrf<input type="hidden" name="sponsor_id" value="{{ $sponsor->id }}">
                    <div class="sm-panel-head"><div><h2>{{ $sponsor->name }}</h2><p>Enter how much of the payment goes to each learner. They must add up to what you received.</p></div></div>
                    <div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;"><thead><tr><th>Learner</th><th>Term</th><th class="sm-num">Owed by sponsor</th><th class="sm-num">Learner's fee balance</th><th style="width: 160px;">Apply now (KES)</th></tr></thead>
                        <tbody>@foreach ($rows as $r)@php $t = $r['term']; $max = min($t->outstanding(), $r['balance']); @endphp
                            <tr><td><strong>{{ $t->sponsorship->student->full_name }}</strong><div class="sm-meta">{{ $t->sponsorship->programme->name }}</div></td><td>Term {{ $t->term }}, {{ $t->year }}</td><td class="sm-num">{{ Money::format($t->outstanding(), false) }}</td><td class="sm-num {{ $r['balance'] <= 0 ? 'sm-over' : '' }}">{{ Money::format($r['balance'], false) }}@if ($r['balance'] <= 0)<div class="sm-meta">no invoice</div>@endif</td>
                                <td><input type="number" name="rows[{{ $t->id }}]" min="0" step="0.01" max="{{ $max }}" value="{{ old('rows.' . $t->id, $max > 0 ? $max : '') }}" class="sm-input row-amt" style="height: 38px;" @disabled($r['balance'] <= 0)></td></tr>@endforeach</tbody></table></div>
                    <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);"><div class="sm-form-grid">
                        <div class="sm-field"><label class="sm-label">Total received (KES) <span>*</span></label><input type="number" name="total" id="total" required min="1" step="0.01" value="{{ old('total') }}" class="sm-input sm-amount-big"><p class="sm-hint" id="diff"></p></div>
                        <div class="sm-field"><label class="sm-label">Paid by <span>*</span></label><select name="method" class="sm-input">@foreach ($methods as $k => $l)<option value="{{ $k }}" @selected(old('method', 'bank') === $k)>{{ $l }}</option>@endforeach</select></div>
                        <div class="sm-field"><label class="sm-label">Date received <span>*</span></label><input type="date" name="paid_on" required max="{{ today()->format('Y-m-d') }}" value="{{ old('paid_on', today()->format('Y-m-d')) }}" class="sm-input"></div>
                        <div class="sm-field"><label class="sm-label">Transaction code or reference</label><input type="text" name="reference" maxlength="40" value="{{ old('reference') }}" class="sm-input @error('reference') sm-input-error @enderror">@error('reference') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    </div></div>
                    <div class="sm-form-footer"><button type="submit" class="sm-btn">Record and Apply to Fees</button></div>
                </form>
                <script>
                    (function () {
                        var rows = document.querySelectorAll('.row-amt'), total = document.getElementById('total'), diff = document.getElementById('diff');
                        function sum() { var s = 0; rows.forEach(function (r) { s += parseFloat(r.value) || 0; }); return Math.round(s * 100) / 100; }
                        function show() { var s = sum(), t = parseFloat(total.value) || 0; diff.textContent = 'Applied to learners: KES ' + s.toLocaleString() + (t ? (Math.abs(s - t) < 0.005 ? ' (matches)' : ' (differs from the total by KES ' + Math.abs(s - t).toFixed(2) + ')') : ''); }
                        rows.forEach(function (r) { r.addEventListener('input', function () { total.value = sum() || ''; show(); }); }); total.addEventListener('input', show);
                        if (!total.value) total.value = sum() || ''; show();
                    })();
                </script>
            @endif
        @endif
    </div></div>
</x-app-layout>
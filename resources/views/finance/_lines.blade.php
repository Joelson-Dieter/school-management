@php
    $lineRows = old('items', $rows ?? [['description' => '', 'quantity' => 1, 'unit_price' => '']]);
    if (! $lineRows) { $lineRows = [['description' => '', 'quantity' => 1, 'unit_price' => '']]; }
@endphp

<div id="lines">
    <table class="sm-lines">
        <thead><tr><th>Item or service</th><th style="width: 90px;">Qty</th><th style="width: 140px;">Unit price</th><th style="width: 130px; text-align: right;">Amount</th><th style="width: 90px;"></th></tr></thead>
        <tbody id="lineBody">
            @foreach ($lineRows as $i => $row)
                <tr data-line>
                    <td><input type="text" name="items[{{ $i }}][description]" value="{{ $row['description'] ?? '' }}" maxlength="200" class="sm-input" placeholder="e.g. Exercise books, 40 pages"></td>
                    <td><input type="number" name="items[{{ $i }}][quantity]" value="{{ $row['quantity'] ?? 1 }}" min="0.01" step="0.01" class="sm-input" data-qty></td>
                    <td><input type="number" name="items[{{ $i }}][unit_price]" value="{{ $row['unit_price'] ?? '' }}" min="0" step="0.01" class="sm-input" data-price></td>
                    <td style="text-align: right;" data-amount>0.00</td>
                    <td><button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-remove>Remove</button></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <template id="lineTemplate">
        <tr data-line>
            <td><input type="text" name="items[__I__][description]" maxlength="200" class="sm-input" placeholder="Item or service"></td>
            <td><input type="number" name="items[__I__][quantity]" value="1" min="0.01" step="0.01" class="sm-input" data-qty></td>
            <td><input type="number" name="items[__I__][unit_price]" min="0" step="0.01" class="sm-input" data-price></td>
            <td style="text-align: right;" data-amount>0.00</td>
            <td><button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-remove>Remove</button></td>
        </tr>
    </template>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 4px;">
        <button type="button" id="addLine" class="sm-btn sm-btn-sm sm-btn-outline">+ Add a line</button>
        <span>Total <strong id="linesTotal" style="font-size: 18px; color: var(--sm-primary);">0.00</strong></span>
    </div>
</div>

<script>
    (function () {
        var body = document.getElementById('lineBody'), tpl = document.getElementById('lineTemplate').innerHTML, next = body.querySelectorAll('[data-line]').length + 100;

        function money(n) { return n.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

        function recalc() {
            var total = 0, used = 0;
            body.querySelectorAll('[data-line]').forEach(function (row) {
                var q = parseFloat(row.querySelector('[data-qty]').value) || 0, p = parseFloat(row.querySelector('[data-price]').value) || 0, a = q * p;
                row.querySelector('[data-amount]').textContent = money(a);
                total += a; if (p > 0) used++;
            });
            document.getElementById('linesTotal').textContent = money(total);
            document.dispatchEvent(new CustomEvent('lines:total', { detail: { total: Math.round(total * 100) / 100, count: used } }));
        }

        document.getElementById('addLine').addEventListener('click', function () { body.insertAdjacentHTML('beforeend', tpl.replace(/__I__/g, next++)); recalc(); });
        body.addEventListener('click', function (e) {
            if (!e.target.matches('[data-remove]')) return;
            if (body.querySelectorAll('[data-line]').length > 1) { e.target.closest('[data-line]').remove(); }
            else { e.target.closest('[data-line]').querySelectorAll('input').forEach(function (i) { if (i.dataset.qty === undefined) i.value = ''; }); }
            recalc();
        });
        body.addEventListener('input', recalc);
        recalc();
    })();
</script>
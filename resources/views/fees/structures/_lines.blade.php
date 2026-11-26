@php
    $rows = old('lines', $lines ?: [['fee_item_id' => '', 'amount' => '', 'is_optional' => false]]);
@endphp

<div class="sm-line-head">
    <span>Fee item</span>
    <span>Amount (KES)</span>
    <span>Type</span>
    <span></span>
</div>

<div id="lineRows">
    @foreach ($rows as $i => $row)
        @include('fees.structures._line', ['i' => $i, 'row' => $row, 'feeItems' => $feeItems])
    @endforeach
</div>

<template id="lineTemplate">
    @include('fees.structures._line', ['i' => '__INDEX__', 'row' => [], 'feeItems' => $feeItems])
</template>

<div style="margin-top: 12px;">
    <button type="button" id="addLine" class="sm-btn sm-btn-sm sm-btn-outline">+ Add fee item</button>
    <span class="sm-hint" style="margin-left: 10px;">
        Compulsory items go on every invoice. Optional items (like transport) are added per learner.
    </span>
</div>

<div class="sm-line-totals">
    <div><strong id="totalCompulsory">0.00</strong><span>Compulsory total (KES)</span></div>
    <div><strong id="totalOptional">0.00</strong><span>Optional items (KES)</span></div>
</div>

<script>
    (function () {
        var rows = document.getElementById('lineRows');
        var template = document.getElementById('lineTemplate').innerHTML;
        var next = rows.querySelectorAll('[data-row]').length;

        function money(n) {
            return n.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function totals() {
            var compulsory = 0, optional = 0;
            rows.querySelectorAll('[data-row]').forEach(function (row) {
                var amount = parseFloat(row.querySelector('[data-amount]').value) || 0;
                if (row.querySelector('[data-optional]').checked) optional += amount;
                else compulsory += amount;
            });
            document.getElementById('totalCompulsory').textContent = money(compulsory);
            document.getElementById('totalOptional').textContent = money(optional);
        }

        document.getElementById('addLine').addEventListener('click', function () {
            rows.insertAdjacentHTML('beforeend', template.replace(/__INDEX__/g, next++));
            totals();
        });

        rows.addEventListener('click', function (e) {
            if (!e.target.matches('[data-remove]')) return;
            if (rows.querySelectorAll('[data-row]').length === 1) return;
            e.target.closest('[data-row]').remove();
            totals();
        });

        rows.addEventListener('input', totals);
        rows.addEventListener('change', totals);
        totals();
    })();
</script>
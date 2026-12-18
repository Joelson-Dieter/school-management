{{-- Needs: $items, $mode (receive | issue | recipe), and optionally $rows --}}
@php
    $rows = old('lines', $rows ?? []) ?: [['stock_item_id' => '', 'qty' => '', 'unit_cost' => '', 'expiry' => '']];
    $cost = $mode === 'receive';
    $label = $mode === 'recipe' ? 'Per 100 servings' : 'Quantity';
@endphp

<table class="sm-lines">
    <thead><tr><th>Item</th><th style="width: 140px;">{{ $label }}</th>@if ($cost)<th style="width: 130px;">Cost each (KES)</th><th style="width: 150px;">Expiry date</th>@endif<th style="width: 80px;"></th></tr></thead>
    <tbody id="lineBody">
        @foreach ($rows as $i => $r)
            <tr data-line>
                <td><select name="lines[{{ $i }}][stock_item_id]" class="sm-input" data-item>
                    <option value="">Choose an item</option>
                    @foreach ($items as $it)<option value="{{ $it->id }}" data-unit="{{ $it->unit }}" data-cost="{{ $it->last_cost }}" data-stock="{{ $it->qty }}" data-expiry="{{ $it->track_expiry ? 1 : 0 }}" @selected((int) ($r['stock_item_id'] ?? 0) === $it->id)>{{ $it->name }} ({{ $it->unit }})</option>@endforeach
                </select><span class="sm-hint" data-hint></span></td>
                <td><input type="number" name="lines[{{ $i }}][qty]" value="{{ $r['qty'] ?? '' }}" min="0.001" step="0.001" class="sm-input"></td>
                @if ($cost)
                    <td><input type="number" name="lines[{{ $i }}][unit_cost]" value="{{ $r['unit_cost'] ?? '' }}" min="0" step="0.01" class="sm-input" data-cost></td>
                    <td><input type="date" name="lines[{{ $i }}][expiry]" value="{{ $r['expiry'] ?? '' }}" class="sm-input" data-expiry></td>
                @endif
                <td><button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-remove>Remove</button></td>
            </tr>
        @endforeach
    </tbody>
</table>
<template id="lineTemplate">
    <tr data-line>
        <td><select name="lines[__I__][stock_item_id]" class="sm-input" data-item><option value="">Choose an item</option>@foreach ($items as $it)<option value="{{ $it->id }}" data-unit="{{ $it->unit }}" data-cost="{{ $it->last_cost }}" data-stock="{{ $it->qty }}" data-expiry="{{ $it->track_expiry ? 1 : 0 }}">{{ $it->name }} ({{ $it->unit }})</option>@endforeach</select><span class="sm-hint" data-hint></span></td>
        <td><input type="number" name="lines[__I__][qty]" min="0.001" step="0.001" class="sm-input"></td>
        @if ($cost)<td><input type="number" name="lines[__I__][unit_cost]" min="0" step="0.01" class="sm-input" data-cost></td><td><input type="date" name="lines[__I__][expiry]" class="sm-input" data-expiry></td>@endif
        <td><button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-remove>Remove</button></td>
    </tr>
</template>
<button type="button" id="addLine" class="sm-btn sm-btn-sm sm-btn-outline" style="margin-top: 6px;">+ Add a line</button>

<script>
    (function () {
        var body = document.getElementById('lineBody'), tpl = document.getElementById('lineTemplate').innerHTML, next = body.querySelectorAll('[data-line]').length + 100, mode = '{{ $mode }}';
        function hint(row) {
            var sel = row.querySelector('[data-item]'), opt = sel.options[sel.selectedIndex], h = row.querySelector('[data-hint]');
            if (!opt || !opt.value) { h.textContent = ''; return; }
            h.textContent = mode === 'issue' ? 'In stock: ' + opt.dataset.stock + ' ' + opt.dataset.unit : 'Unit: ' + opt.dataset.unit;
            var cost = row.querySelector('[data-cost]'); if (cost && !cost.value) cost.value = opt.dataset.cost > 0 ? opt.dataset.cost : '';
            var exp = row.querySelector('input[data-expiry]'); if (exp) exp.required = opt.dataset.expiry === '1';
        }
        body.addEventListener('change', function (e) { if (e.target.matches('[data-item]')) hint(e.target.closest('[data-line]')); });
        document.getElementById('addLine').addEventListener('click', function () { body.insertAdjacentHTML('beforeend', tpl.replace(/__I__/g, next++)); });
        body.addEventListener('click', function (e) { if (!e.target.matches('[data-remove]')) return; var rows = body.querySelectorAll('[data-line]'); if (rows.length > 1) e.target.closest('[data-line]').remove(); else e.target.closest('[data-line]').querySelectorAll('input').forEach(function (i) { i.value = ''; }); });
        body.querySelectorAll('[data-line]').forEach(hint);
    })();
</script>
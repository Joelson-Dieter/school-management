<div class="sm-line-row" data-row>
    <select name="lines[{{ $i }}][fee_item_id]" required class="sm-input">
        <option value="">Select fee item</option>
        @foreach ($feeItems as $item)
            <option value="{{ $item->id }}" @selected((string) ($row['fee_item_id'] ?? '') === (string) $item->id)>
                {{ $item->name }}
            </option>
        @endforeach
    </select>

    <input type="number" step="0.01" min="0" name="lines[{{ $i }}][amount]" required data-amount
           value="{{ $row['amount'] ?? '' }}" placeholder="0.00" class="sm-input">

    <label class="sm-check">
        <input type="checkbox" name="lines[{{ $i }}][is_optional]" value="1" data-optional
               @checked(! empty($row['is_optional']))>
        Optional
    </label>

    <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-remove>Remove</button>
</div>
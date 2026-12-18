<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">
        <div class="sm-header"><div><h1 class="sm-title">{{ $editing ? 'Edit ' . $item->name : 'Add a Stock Item' }}</h1></div><a href="{{ $editing ? route('stores.item', $item) : route('stores.items') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')

        <form method="POST" action="{{ $editing ? route('stores.item.update', $item) : route('stores.item.store') }}" class="sm-panel">
            @csrf @if ($editing) @method('PUT') @endif
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-half"><label class="sm-label">Name <span>*</span></label><input type="text" name="name" required maxlength="120" value="{{ old('name', $item->name) }}" placeholder="e.g. Maize flour (90 kg bag)" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">Category <span>*</span></label><select name="stock_category_id" required class="sm-input">@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('stock_category_id', $item->stock_category_id) === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Unit <span>*</span></label><input type="text" name="unit" list="units" required maxlength="20" value="{{ old('unit', $item->unit) }}" class="sm-input"><datalist id="units">@foreach ($units as $u)<option value="{{ $u }}">@endforeach</datalist><p class="sm-hint">Count and price it in this unit, always.</p></div>
                <div class="sm-field"><label class="sm-label">Reorder level</label><input type="number" name="reorder_level" min="0" step="0.001" value="{{ old('reorder_level', $item->reorder_level ?: '') }}" class="sm-input"><p class="sm-hint">You are warned when stock falls to this amount.</p></div>
                <div class="sm-field"><label class="sm-label">Usual supplier</label><select name="vendor_id" class="sm-input"><option value="">None</option>@foreach ($vendors as $v)<option value="{{ $v->id }}" @selected((int) old('vendor_id', $item->vendor_id) === $v->id)>{{ $v->name }}</option>@endforeach</select></div>
                <div class="sm-field sm-field-wide"><label class="sm-check"><input type="checkbox" name="track_expiry" value="1" @checked(old('track_expiry', $item->track_expiry))> Has an expiry date (every delivery must then say when it expires, and the oldest is used first)</label></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><input type="text" name="notes" maxlength="255" value="{{ old('notes', $item->notes) }}" class="sm-input"></div>
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">{{ $editing ? 'Save Changes' : 'Add Item' }}</button></div>
        </form>
    </div></div>
</x-app-layout>
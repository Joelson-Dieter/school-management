<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Stock Categories</h1><p class="sm-subtitle">Each category maps to an expense category, used when a delivery creates its expense.</p></div><a href="{{ route('stores.items') }}" class="sm-btn sm-btn-outline">Items</a></div>
        @include('stores._nav')
        @include('fees._alerts')

        <form method="POST" action="{{ route('stores.categories.store') }}" class="sm-panel">@csrf
            <div class="sm-panel-head"><div><h2>Add a Category</h2></div></div>
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-half"><label class="sm-label">Name</label><input type="text" name="name" required maxlength="100" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">Expense category</label><select name="expense_category_id" class="sm-input"><option value="">None</option>@foreach ($expenseCategories as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-check" style="margin-top: 26px;"><input type="checkbox" name="is_food" value="1"> Food</label></div>
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Add Category</button></div>
        </form>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 560px;"><tbody>
            @foreach ($categories as $c)<tr style="{{ $c->active ? '' : 'opacity: .55;' }}"><td><strong>{{ $c->name }}</strong>{!! $c->is_food ? ' <span class="sm-badge sm-badge-graduated">Food</span>' : '' !!}<div class="sm-meta">Expense category: {{ $c->expenseCategory?->name ?? 'none' }}</div></td><td>{{ $c->items_count }} {{ $c->items_count === 1 ? 'item' : 'items' }}</td><td><form method="POST" action="{{ route('stores.categories.toggle', $c) }}">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">{{ $c->active ? 'Hide' : 'Show' }}</button></form></td></tr>@endforeach
        </tbody></table></div></div>
    </div></div>
</x-app-layout>
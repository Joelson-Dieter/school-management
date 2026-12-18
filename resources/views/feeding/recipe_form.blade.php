<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">{{ $editing ? 'Edit ' . $recipe->name : 'New Recipe' }}</h1><p class="sm-subtitle">Quantities are for 100 servings, in each item's own unit.</p></div><a href="{{ route('feeding.menu') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')

        <form method="POST" action="{{ $editing ? route('feeding.recipe.update', $recipe) : route('feeding.recipe.store') }}">@csrf @if ($editing) @method('PUT') @endif
            <div class="sm-panel"><div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-half"><label class="sm-label">Name <span>*</span></label><input type="text" name="name" required maxlength="120" value="{{ old('name', $recipe->name) }}" placeholder="e.g. Githeri" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">Meal</label><select name="meal_type_id" class="sm-input"><option value="">Any</option>@foreach ($meals as $m)<option value="{{ $m->id }}" @selected((int) old('meal_type_id', $recipe->meal_type_id) === $m->id)>{{ $m->name }}</option>@endforeach</select></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><input type="text" name="notes" maxlength="255" value="{{ old('notes', $recipe->notes) }}" class="sm-input"></div>
            </div></div></div>
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Ingredients</h2><p>For 100 servings. Add the cooking fuel too, if you want its cost counted.</p></div></div>
                <div class="sm-panel-body">@error('lines') <p class="sm-error">{{ $message }}</p> @enderror @include('stores._lines', ['items' => $items, 'mode' => 'recipe', 'rows' => $rows])</div>
                <div class="sm-form-footer"><button type="submit" class="sm-btn">{{ $editing ? 'Save Recipe' : 'Add Recipe' }}</button></div></div>
        </form>
    </div></div>
</x-app-layout>
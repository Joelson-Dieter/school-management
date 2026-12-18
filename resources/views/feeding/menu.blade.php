<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Menu and Recipes</h1><p class="sm-subtitle">What is served each weekday, and what each recipe needs per 100 servings.</p></div>@if ($canManage)<a href="{{ route('feeding.recipe.create') }}" class="sm-btn">New Recipe</a>@endif</div>
        @include('stores._nav')
        @include('fees._alerts')

        <form method="POST" action="{{ route('feeding.plan.save') }}" class="sm-panel">@csrf
 @method('PUT')
            <div class="sm-panel-head"><div><h2>Weekly Menu</h2><p>The same every week. The forecast and the meal form use it.</p></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;">
                <thead><tr><th>Day</th>@foreach ($meals as $m)<th>{{ $m->name }}</th>@endforeach</tr></thead>
                <tbody>@foreach ($days as $n => $label)<tr><td><strong>{{ $label }}</strong></td>
                    @foreach ($meals as $m)<td>@if ($canManage)<select name="plan[{{ $n }}][{{ $m->id }}]" class="sm-input" style="height: 38px;"><option value="">Nothing</option>@foreach ($recipes->where('active', true) as $r)<option value="{{ $r->id }}" @selected(($plan[$n . '-' . $m->id] ?? null) === $r->id)>{{ $r->name }}</option>@endforeach</select>@else {{ $recipes->firstWhere('id', $plan[$n . '-' . $m->id] ?? 0)?->name ?? '-' }} @endif</td>@endforeach</tr>@endforeach</tbody></table></div>
            @if ($canManage)<div class="sm-form-footer"><button type="submit" class="sm-btn">Save Weekly Menu</button></div>@endif
        </form>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Recipes</h2></div></div><div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;"><tbody>
            @forelse ($recipes as $r)<tr style="{{ $r->active ? '' : 'opacity: .55;' }}"><td><strong>{{ $r->name }}</strong><div class="sm-meta">{{ $r->mealType?->name }} · {{ $r->items->map(fn ($i) => $i->item->name . ' ' . rtrim(rtrim(number_format($i->qty_per_100, 3), '0'), '.') . ' ' . $i->item->unit)->implode(', ') }}</div></td>
                <td style="width: 200px;">@if ($canManage)<a href="{{ route('feeding.recipe.edit', $r) }}" class="sm-btn sm-btn-sm sm-btn-outline">Edit</a> <form method="POST" action="{{ route('feeding.recipe.toggle', $r) }}" style="display: inline;">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">{{ $r->active ? 'Hide' : 'Show' }}</button></form>@endif</td></tr>
            @empty<tr><td><div class="sm-empty"><h3>No recipes yet</h3><p>Add a recipe for each dish, with the quantity of each ingredient per 100 servings.</p></div></td></tr>@endforelse
        </tbody></table></div></div>
    </div></div>
</x-app-layout>
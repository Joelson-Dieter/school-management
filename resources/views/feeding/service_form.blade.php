<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Record a Meal</h1><p class="sm-subtitle">Say how many were served. The ingredients are used from stock, and the cost is worked out.</p></div><a href="{{ route('feeding.service') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')

        @if ($diet->isNotEmpty())
            <div class="sm-alert"><div><strong>Learners who need a different diet or have a food allergy ({{ $diet->count() }}).</strong> For safety only. Do not share this list.
                <ul style="margin: 6px 0 0; padding-left: 18px;">@foreach ($diet as $d)<li>{{ $d['student']->full_name }} ({{ $d['student']->section?->schoolClass?->name }} {{ $d['student']->section?->name }}): {{ collect([$d['diet'], $d['allergy'] ? 'allergy: ' . $d['allergy'] : null])->filter()->implode('; ') }}</li>@endforeach</ul></div></div>
        @endif

        <form method="POST" action="{{ route('feeding.service.store') }}">@csrf
            <div class="sm-panel"><div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field"><label class="sm-label">Date</label><input type="date" id="served_on" name="served_on" required max="{{ today()->format('Y-m-d') }}" value="{{ old('served_on', $date->format('Y-m-d')) }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Meal</label><select id="meal" name="meal_type_id" required class="sm-input">@foreach ($meals as $m)<option value="{{ $m->id }}" @selected((int) old('meal_type_id') === $m->id)>{{ $m->name }}</option>@endforeach</select></div>
                <div class="sm-field sm-field-half"><label class="sm-label">Recipe</label><select id="recipe" name="recipe_id" class="sm-input"><option value="">No recipe (nothing is deducted)</option>@foreach ($recipes as $r)<option value="{{ $r['id'] }}">{{ $r['name'] }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Learners served <span>*</span></label><input type="number" id="servings" name="servings" required min="1" value="{{ old('servings', $defaults['servings'] ?: '') }}" class="sm-input sm-amount-big @error('servings') sm-input-error @enderror">@error('servings') <p class="sm-error">{{ $message }}</p> @enderror
                    <p class="sm-hint">{{ $defaults['enrolled'] }} enrolled, {{ $defaults['absent'] }} absent that day. Change it if more or fewer ate (teachers, visitors).</p></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><input type="text" name="notes" maxlength="255" value="{{ old('notes') }}" class="sm-input"></div>
            </div></div></div>

            <div class="sm-panel" id="ingredients" style="display: none;"><div class="sm-panel-head"><div><h2>Ingredients Used</h2><p>Worked out from the recipe. Change a quantity to what was really used. If an ingredient is short, nothing is saved.</p></div></div>
                <div class="sm-table-wrap"><table class="sm-table" style="min-width: 560px;"><thead><tr><th>Ingredient</th><th class="sm-num">Recipe says</th><th style="width: 170px;">Actually used</th><th class="sm-num">In stock</th></tr></thead><tbody id="ingBody"></tbody></table></div></div>

            <div class="sm-panel"><div class="sm-form-footer"><button type="submit" class="sm-btn">Record Meal and Use the Stock</button></div></div>
        </form>
    </div></div>
    <script>
        (function () {
            var recipes = @json($recipes), plan = @json($plan), recipe = document.getElementById('recipe'), servings = document.getElementById('servings'), meal = document.getElementById('meal'), date = document.getElementById('served_on');
            var panel = document.getElementById('ingredients'), body = document.getElementById('ingBody');
            function q(n) { return (Math.round(n * 1000) / 1000).toString(); }
            function weekday() { var d = new Date(date.value); var w = d.getDay(); return w === 0 ? 7 : w; }
            function suggest() { var id = plan[weekday() + '-' + meal.value]; if (id) recipe.value = id; }
            function draw() {
                var r = recipes.filter(function (x) { return String(x.id) === recipe.value; })[0]; body.innerHTML = '';
                if (!r) { panel.style.display = 'none'; return; }
                panel.style.display = '';
                r.items.forEach(function (i) {
                    var need = i.per100 * (parseInt(servings.value) || 0) / 100, short = need > i.stock + 0.0005, tr = document.createElement('tr');
                    tr.innerHTML = '<td>' + i.name + '</td><td class="sm-num">' + q(need) + ' ' + i.unit + '</td><td><input type="number" step="0.001" min="0" name="qty[' + i.id + ']" value="' + q(need) + '" class="sm-input" style="height: 38px;"></td><td class="sm-num' + (short ? ' sm-over' : '') + '">' + q(i.stock) + ' ' + i.unit + (short ? ' (short)' : '') + '</td>';
                    body.appendChild(tr);
                });
            }
            [servings, recipe].forEach(function (e) { e.addEventListener('input', draw); }); [meal, date].forEach(function (e) { e.addEventListener('change', function () { suggest(); draw(); }); });
            suggest(); draw();
        })();
    </script>
</x-app-layout>
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Stock Take</h1><p class="sm-subtitle">Enter what you counted. Leave an item empty to skip it. Differences become adjustments.</p></div><a href="{{ route('stores.takes') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')

        <form method="GET" action="{{ route('stores.take.create') }}" class="sm-panel no-print"><div class="sm-filters" style="grid-template-columns: 2fr auto;"><select name="category" class="sm-input"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) request('category') === $c->id)>{{ $c->name }}</option>@endforeach</select><button type="submit" class="sm-btn sm-btn-outline">Show</button></div></form>

        <form method="POST" action="{{ route('stores.take.store') }}" class="sm-panel" onsubmit="return confirm('Apply this count? Differences are written into the stock records.')">@csrf
            <div class="sm-panel-body"><div class="sm-form-grid"><div class="sm-field"><label class="sm-label">Date of the count</label><input type="date" name="taken_on" required max="{{ today()->format('Y-m-d') }}" value="{{ old('taken_on', today()->format('Y-m-d')) }}" class="sm-input"></div><div class="sm-field sm-field-wide"><label class="sm-label">Note</label><input type="text" name="note" maxlength="255" value="{{ old('note') }}" placeholder="e.g. End of Term 3 count" class="sm-input"></div></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;">
                <thead><tr><th>Item</th><th>Category</th><th class="sm-num">System says</th><th style="width: 160px;">You counted</th></tr></thead>
                <tbody>@foreach ($items as $i)<tr><td><strong>{{ $i->name }}</strong></td><td>{{ $i->category?->name }}</td><td class="sm-num">{{ $i->fmt($i->qty) }}</td><td><input type="number" name="counted[{{ $i->id }}]" min="0" step="0.001" value="{{ old('counted.' . $i->id) }}" placeholder="{{ $i->unit }}" class="sm-input" style="height: 38px;"></td></tr>@endforeach</tbody></table></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Apply the Count</button></div>
        </form>
    </div></div>
</x-app-layout>
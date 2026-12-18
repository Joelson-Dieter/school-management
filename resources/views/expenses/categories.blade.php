<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div><h1 class="sm-title">Expense Categories</h1><p class="sm-subtitle">The groups you report spending against. Categories with history are hidden, never deleted.</p></div>
            </div>

            @include('finance._nav')
            @include('fees._alerts')

            <form method="POST" action="{{ route('expenses.categories.store') }}" class="sm-panel">
                @csrf
                <div class="sm-panel-head"><div><h2>Add a Category</h2></div></div>
                <div class="sm-panel-body">
                    <div class="sm-form-grid">
                        <div class="sm-field sm-field-half"><label class="sm-label">Name</label><input type="text" name="name" required maxlength="100" value="{{ old('name') }}" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        <div class="sm-field"><label class="sm-label">Group</label><input type="text" name="group" required maxlength="60" list="groups" value="{{ old('group') }}" class="sm-input"><datalist id="groups">@foreach ($groups as $g)<option value="{{ $g }}">@endforeach</datalist></div>
                        <div class="sm-field"><label class="sm-label">Kind</label><select name="kind" class="sm-input"><option value="operating">Running cost</option><option value="capital">Capital (buildings, big equipment)</option></select></div>
                    </div>
                </div>
                <div class="sm-form-footer"><button type="submit" class="sm-btn">Add Category</button></div>
            </form>

            @foreach ($categories as $group => $items)
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>{{ $group }}</h2></div></div>
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 640px;">
                            <tbody>
                                @foreach ($items as $c)
                                    <tr style="{{ $c->active ? '' : 'opacity: .55;' }}">
                                        <td>
                                            <details>
                                                <summary class="sm-name" style="cursor: pointer; list-style: none;">{{ $c->name }} @if ($c->kind === 'capital')<span class="sm-badge sm-badge-transferred">Capital</span>@endif</summary>
                                                <form method="POST" action="{{ route('expenses.categories.update', $c) }}" style="margin-top: 10px; display: grid; grid-template-columns: 2fr 1.4fr 1.2fr auto; gap: 8px;">
                                                    @csrf @method('PUT')
                                                    <input type="text" name="name" value="{{ $c->name }}" required maxlength="100" class="sm-input">
                                                    <input type="text" name="group" value="{{ $c->group }}" required maxlength="60" list="groups" class="sm-input">
                                                    <select name="kind" class="sm-input"><option value="operating" @selected($c->kind === 'operating')>Running cost</option><option value="capital" @selected($c->kind === 'capital')>Capital</option></select>
                                                    <button type="submit" class="sm-btn sm-btn-sm">Save</button>
                                                </form>
                                            </details>
                                        </td>
                                        <td style="width: 140px;">{{ $c->expenses_count }} {{ $c->expenses_count === 1 ? 'expense' : 'expenses' }}</td>
                                        <td style="width: 110px;"><form method="POST" action="{{ route('expenses.categories.toggle', $c) }}">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">{{ $c->active ? 'Hide' : 'Show' }}</button></form></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

        </div>
    </div>
</x-app-layout>
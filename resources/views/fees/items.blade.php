<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Fee Items</h1>
                    <p class="sm-subtitle">The kinds of charges your school bills. Amounts are set per grade in each fee structure.</p>
                </div>
                <a href="{{ route('fee-structures.index') }}" class="sm-btn sm-btn-outline">Fee Structures</a>
            </div>

            @include('fees._alerts')

            @if ($items->isEmpty())
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No fee items yet</h3>
                        <p>Load the usual set (tuition, transport, lunch and more), then rename or remove what you do not need. Or add your own below.</p>
                        <form method="POST" action="{{ route('fee-items.defaults') }}">
                            @csrf
                            <button type="submit" class="sm-btn">Load Common Fee Items</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Catalogue</h2>
                            <p>{{ $items->count() }} fee {{ $items->count() === 1 ? 'item' : 'items' }} &middot; edit a row and click Save</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 860px;">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Used in</th>
                                    <th>Active</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $item)
                                    <tr>
                                        <td>
                                            <input type="text" name="name" form="update-{{ $item->id }}" value="{{ $item->name }}"
                                                   maxlength="100" required class="sm-input sm-time-input">
                                        </td>
                                        <td>
                                            <input type="text" name="description" form="update-{{ $item->id }}" value="{{ $item->description }}"
                                                   maxlength="255" class="sm-input sm-time-input">
                                        </td>
                                        <td>{{ $item->structure_items_count }} {{ $item->structure_items_count === 1 ? 'structure' : 'structures' }}</td>
                                        <td>
                                            <label class="sm-check">
                                                <input type="checkbox" name="is_active" value="1" form="update-{{ $item->id }}"
                                                       @checked($item->is_active)>
                                                Active
                                            </label>
                                        </td>
                                        <td>
                                            <div class="sm-actions">
                                                <button type="submit" form="update-{{ $item->id }}" class="sm-btn sm-btn-sm">Save</button>
                                                <button type="submit" form="delete-{{ $item->id }}" class="sm-btn sm-btn-sm sm-btn-outline"
                                                        onclick="return confirm('Delete {{ addslashes($item->name) }}?')">Delete</button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @foreach ($items as $item)
                        <form id="update-{{ $item->id }}" method="POST" action="{{ route('fee-items.update', $item) }}">
                            @csrf
                            @method('PUT')
                        </form>
                        <form id="delete-{{ $item->id }}" method="POST" action="{{ route('fee-items.destroy', $item) }}">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('fee-items.store') }}" class="sm-panel">
                @csrf
                <div class="sm-panel-head">
                    <div>
                        <h2>Add a Fee Item</h2>
                        <p>For example Swimming, Library or Computer Lab.</p>
                    </div>
                </div>
                <div class="sm-filters" style="grid-template-columns: 1fr 1.6fr auto;">
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="Name" maxlength="100" required class="sm-input">
                    <input type="text" name="description" value="{{ old('description') }}" placeholder="Description (optional)" maxlength="255" class="sm-input">
                    <button type="submit" class="sm-btn">Add Item</button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
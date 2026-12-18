<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">
            <div class="sm-header"><div><h1 class="sm-title">Income Sources</h1><p class="sm-subtitle">The kinds of income you report. The <strong>kind</strong> decides what the form asks for. Sources with history are hidden, never deleted.</p></div>
                <a href="{{ route('income.index') }}" class="sm-btn sm-btn-outline">Other Income</a></div>

            @include('finance._nav')
            @include('fees._alerts')

            @if (auth()->user()->hasAnyRole(['admin', 'bursar']))
                <form method="POST" action="{{ route('income.sources.store') }}" class="sm-panel">
                    @csrf
                    <div class="sm-panel-head"><div><h2>Add a Source</h2></div></div>
                    <div class="sm-panel-body"><div class="sm-form-grid">
                        <div class="sm-field sm-field-half"><label class="sm-label">Name</label><input type="text" name="name" required maxlength="100" value="{{ old('name') }}" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        <div class="sm-field"><label class="sm-label">Group</label><input type="text" name="group" required maxlength="60" list="groups" value="{{ old('group') }}" class="sm-input"><datalist id="groups">@foreach ($groups as $g)<option value="{{ $g }}">@endforeach</datalist></div>
                        <div class="sm-field"><label class="sm-label">Kind</label><select name="kind" class="sm-input">@foreach ($kinds as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    </div></div>
                    <div class="sm-form-footer"><button type="submit" class="sm-btn">Add Source</button></div>
                </form>
            @endif

            @foreach ($sources as $group => $items)
                <div class="sm-panel"><div class="sm-panel-head"><div><h2>{{ $group }}</h2></div></div>
                    <div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;"><tbody>
                        @foreach ($items as $s)
                            <tr style="{{ $s->active ? '' : 'opacity: .55;' }}">
                                <td>
                                    <details>
                                        <summary class="sm-name" style="cursor: pointer; list-style: none;">{{ $s->name }} <span class="sm-badge sm-badge-transferred">{{ $kinds[$s->kind] ?? $s->kind }}</span></summary>
                                        @if (auth()->user()->hasAnyRole(['admin', 'bursar']))
                                            <form method="POST" action="{{ route('income.sources.update', $s) }}" style="margin-top: 10px; display: grid; grid-template-columns: 2fr 1.4fr 1.4fr auto; gap: 8px;">
                                                @csrf @method('PUT')
                                                <input type="text" name="name" value="{{ $s->name }}" required maxlength="100" class="sm-input">
                                                <input type="text" name="group" value="{{ $s->group }}" required maxlength="60" list="groups" class="sm-input">
                                                <select name="kind" class="sm-input">@foreach ($kinds as $k => $l)<option value="{{ $k }}" @selected($s->kind === $k)>{{ $l }}</option>@endforeach</select>
                                                <button type="submit" class="sm-btn sm-btn-sm">Save</button>
                                            </form>
                                        @endif
                                    </td>
                                <td style="width: 140px;">{{ $s->incomes_count }} {{ $s->incomes_count === 1 ? 'record' : 'records' }}</td>
                                <td style="width: 110px;">@if (auth()->user()->hasAnyRole(['admin', 'bursar']))<form method="POST" action="{{ route('income.sources.toggle', $s) }}">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">{{ $s->active ? 'Hide' : 'Show' }}</button></form>@endif</td>
                            </tr>
                        @endforeach
                    </tbody></table></div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Verify: {{ $location->name }}</h1><p class="sm-subtitle">For each item, say how many you found. Anything fewer than expected is recorded as missing.</p></div><a href="{{ route('assets.verify') }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')
        <form method="POST" action="{{ route('assets.verify.store', $location) }}" class="sm-panel">@csrf
            <div class="sm-panel-body"><div class="sm-form-grid"><div class="sm-field"><label class="sm-label">Date</label><input type="date" name="taken_on" required max="{{ today()->format('Y-m-d') }}" value="{{ today()->format('Y-m-d') }}" class="sm-input"></div><div class="sm-field sm-field-wide"><label class="sm-label">Note</label><input type="text" name="note" maxlength="255" class="sm-input"></div></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;"><thead><tr><th>Asset</th><th class="sm-num">Expected</th><th style="width: 110px;">Found</th><th style="width: 150px;">Condition seen</th><th>Note</th></tr></thead>
                <tbody>@foreach ($assets as $a)<tr><td><strong>{{ $a->tag }}</strong> {{ $a->name }}<div class="sm-meta">{{ $a->serial }}</div></td><td class="sm-num">{{ $a->quantity }}</td>
                    <td><input type="number" name="lines[{{ $a->id }}][found]" min="0" max="{{ $a->quantity }}" value="{{ $a->quantity }}" required class="sm-input" style="height: 38px;"></td>
                    <td><select name="lines[{{ $a->id }}][condition]" class="sm-input" style="height: 38px;"><option value="">Same ({{ $a->conditionMeta()[0] }})</option>@foreach (config('assets.conditions') as $k => [$l])<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></td>
                    <td><input type="text" name="lines[{{ $a->id }}][note]" maxlength="200" class="sm-input" style="height: 38px;"></td></tr>@endforeach</tbody></table></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Save Verification</button></div>
        </form>
    </div></div>
</x-app-layout>
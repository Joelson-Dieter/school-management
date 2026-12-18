<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">
        <div class="sm-header"><div><h1 class="sm-title">Public Holidays {{ $year }}</h1><p class="sm-subtitle">Tick the ones to add. A holiday on a Sunday moves to the first following day that is not a holiday.</p></div><a href="{{ route('calendar.manage', ['year' => $year]) }}" class="sm-btn sm-btn-outline">Back</a></div>
        @include('fees._alerts')
        <form method="POST" action="{{ route('calendar.holidays.add') }}" class="sm-panel">@csrf<input type="hidden" name="year" value="{{ $year }}">
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 520px;"><thead><tr><th style="width: 36px;"></th><th>Date</th><th>Holiday</th><th></th></tr></thead>
                <tbody>@foreach ($rows as $h)<tr style="{{ $h['exists'] ? 'opacity: .55;' : '' }}"><td><input type="checkbox" name="items[]" value="{{ $h['key'] }}" @checked(! $h['exists']) @disabled($h['exists']) style="width: 16px; height: 16px; accent-color: var(--sm-primary);"></td>
                    <td>{{ $h['date']->format('D j F Y') }}</td><td><strong>{{ $h['title'] }}</strong>@if ($h['note'])<div class="sm-meta">{{ $h['note'] }}</div>@endif @if ($h['weekend'])<div class="sm-meta">Falls on a weekend, so it makes no difference to school days</div>@endif</td><td>{{ $h['exists'] ? 'Already added' : '' }}</td></tr>@endforeach</tbody></table></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Add the Ticked Holidays</button></div>
        </form>
        <div class="sm-note"><strong>Add these by hand when they are confirmed:</strong> Idd-ul-Fitr and Idd-ul-Azha, which depend on the moon and are announced in the Gazette close to the date.
            @if ($election)<br>{{ $year }} is a general election year. The day of a general election is a public holiday, and schools are often used as polling stations, so check the date with the Gazette and the electoral commission, and add it as a closure.@endif
            <br>The Cabinet Secretary can also declare extra one-off holidays during the year.</div>
    </div></div>
</x-app-layout>
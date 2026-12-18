<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Set Up the Calendar</h1><p class="sm-subtitle">{{ $year }}. Four steps: term dates, public holidays, breaks and closures, then events.</p></div>
            <div class="sm-header-actions no-print"><a href="{{ route('calendar.manage', ['year' => $year - 1]) }}" class="sm-btn sm-btn-outline">&larr; {{ $year - 1 }}</a><a href="{{ route('calendar.manage', ['year' => $year + 1]) }}" class="sm-btn sm-btn-outline">{{ $year + 1 }} &rarr;</a><a href="{{ route('calendar.index') }}" class="sm-btn sm-btn-outline">View the Calendar</a></div></div>
        @include('fees._alerts')

        <form method="POST" action="{{ route('calendar.terms.save') }}" class="sm-panel">@csrf<input type="hidden" name="year" value="{{ $year }}">
            <div class="sm-panel-head"><div><h2>1. Term Dates</h2><p>When school opens and closes for learners. Use the Ministry of Education calendar for the year. Until all three terms are entered, every Monday to Friday counts as a school day.</p></div></div>
            <div class="sm-panel-body"><div class="sm-form-grid">
                @foreach ([1, 2, 3] as $n)@php $t = $terms->get($n); @endphp
                    <div class="sm-field"><label class="sm-label">Term {{ $n }} opens</label><input type="date" name="terms[{{ $n }}][opens_on]" min="{{ $year }}-01-01" max="{{ $year }}-12-31" value="{{ old("terms.$n.opens_on", $t?->opens_on?->format('Y-m-d')) }}" class="sm-input @error("terms.$n.opens_on") sm-input-error @enderror">@error("terms.$n.opens_on") <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Term {{ $n }} closes</label><input type="date" name="terms[{{ $n }}][closes_on]" min="{{ $year }}-01-01" max="{{ $year }}-12-31" value="{{ old("terms.$n.closes_on", $t?->closes_on?->format('Y-m-d')) }}" class="sm-input @error("terms.$n.closes_on") sm-input-error @enderror">@error("terms.$n.closes_on") <p class="sm-error">{{ $message }}</p> @enderror @if ($t)<p class="sm-hint">{{ $days[$n] }} school days, about {{ round($days[$n] / 5) }} weeks</p>@endif</div>
                @endforeach
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Save Term Dates</button></div>
        </form>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>2. Public Holidays</h2><p>{{ $holidayCount }} added for {{ $year }}.</p></div></div>
            <div class="sm-panel-body" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;"><span>Kenya's public holidays, with the Sunday rule applied. You choose which to add.</span><a href="{{ route('calendar.holidays', ['year' => $year]) }}" class="sm-btn">Show the {{ $year }} Holidays</a></div></div>

        <form method="POST" action="{{ route('calendar.entries.store') }}" class="sm-panel" id="entryForm">@csrf
            <div class="sm-panel-head"><div><h2>3 and 4. Breaks, Closures, Staff Days, Half Days and Events</h2><p>Choose what it is, and the form asks only what is needed.</p></div></div>
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-half"><label class="sm-label">What is it? <span>*</span></label><select name="type" id="type" class="sm-input">@foreach (\App\Models\CalendarEntry::PRESETS as $k => [$l])<option value="{{ $k }}" @selected(old('type') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="sm-field sm-field-half"><label class="sm-label">Title <span>*</span></label><input type="text" name="title" required maxlength="150" value="{{ old('title') }}" placeholder="e.g. Half-term break, Sports day, Heavy rain closure" class="sm-input @error('title') sm-input-error @enderror">@error('title') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">From <span>*</span></label><input type="date" name="starts_on" required value="{{ old('starts_on') }}" class="sm-input @error('starts_on') sm-input-error @enderror">@error('starts_on') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">To (leave empty for one day)</label><input type="date" name="ends_on" value="{{ old('ends_on') }}" class="sm-input @error('ends_on') sm-input-error @enderror">@error('ends_on') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field" data-show="half_day"><label class="sm-label">Learners leave at <span>*</span></label><input type="time" name="dismissal_time" value="{{ old('dismissal_time') }}" class="sm-input @error('dismissal_time') sm-input-error @enderror">@error('dismissal_time') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field" data-hide="holiday closure training half_day extra_day"><label class="sm-label">Starts at</label><input type="time" name="start_time" value="{{ old('start_time') }}" class="sm-input"></div>
                <div class="sm-field" data-hide="holiday closure training half_day extra_day"><label class="sm-label">Ends at</label><input type="time" name="end_time" value="{{ old('end_time') }}" class="sm-input"></div>
<div class="sm-field" data-hide="holiday closure training half_day extra_day">
    <label class="sm-label" for="audience">Who is it for</label>

    <select name="audience" id="audience" class="sm-input">
        @foreach ((config('calendar.audiences') ?? []) as $k => $l)
            <option value="{{ $k }}" @selected(old('audience', 'all') == $k)>
                {{ $l }}
            </option>
        @endforeach
    </select>
</div>
                <div class="sm-field" id="classBox" style="display: none;"><label class="sm-label">Which grade</label><select name="school_class_id" class="sm-input @error('school_class_id') sm-input-error @enderror"><option value="">Choose</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) old('school_class_id') === $c->id)>{{ $c->name }}</option>@endforeach</select>@error('school_class_id') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field sm-field-half" data-hide="holiday closure training half_day extra_day"><label class="sm-label">Where</label><input type="text" name="location" maxlength="120" value="{{ old('location') }}" class="sm-input"></div>
                <div class="sm-field sm-field-wide"><label class="sm-label">Details (optional)</label><textarea name="description" rows="2" maxlength="2000" class="sm-input">{{ old('description') }}</textarea></div>
            </div><p class="sm-hint" id="effectHint"></p></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Add to the Calendar</button></div>
        </form>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Everything in {{ $year }}</h2></div></div>
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;"><thead><tr><th>When</th><th>What</th><th>Type</th><th>For</th><th></th></tr></thead>
                <tbody>@forelse ($entries as $e)
                    <tr><td>{{ $e->whenLabel() }}</td><td><span style="display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: {{ $e->colour() }}; margin-right: 6px;"></span><strong>{{ $e->title }}</strong>{!! $e->effect === 'half_day' ? '<div class="sm-meta">Learners leave at ' . $e->dismissal_time . '</div>' : '' !!}</td><td>{{ $e->categoryLabel() }}</td><td>{{ config('calendar.audiences.' . $e->audience) }}{{ $e->audience === 'class' ? ': ' . $e->schoolClass?->name : '' }}</td>
                        <td style="white-space: nowrap;"><details style="display: inline-block;"><summary class="sm-btn sm-btn-sm sm-btn-outline" style="cursor: pointer;">Edit</summary>
                            <form method="POST" action="{{ route('calendar.entries.update', $e) }}" style="position: absolute; z-index: 5; background: #fff; border: 1px solid var(--sm-border); border-radius: 10px; box-shadow: var(--sm-shadow); padding: 12px; display: grid; gap: 6px; width: 280px;">@csrf @method('PUT')
                                <select name="type" class="sm-input">@foreach (\App\Models\CalendarEntry::PRESETS as $k => [$l, $cat])<option value="{{ $k }}" @selected($e->category === $cat)>{{ $l }}</option>@endforeach</select>
                                <input type="text" name="title" value="{{ $e->title }}" required maxlength="150" class="sm-input"><input type="date" name="starts_on" value="{{ $e->starts_on->format('Y-m-d') }}" required class="sm-input"><input type="date" name="ends_on" value="{{ $e->ends_on->format('Y-m-d') }}" class="sm-input">
                                <input type="time" name="dismissal_time" value="{{ $e->dismissal_time }}" class="sm-input" title="Learners leave at (half days)"><input type="hidden" name="audience" value="{{ $e->audience }}"><input type="hidden" name="school_class_id" value="{{ $e->school_class_id }}">
                                <input type="text" name="location" value="{{ $e->location }}" placeholder="Where" class="sm-input"><button type="submit" class="sm-btn sm-btn-sm">Save</button></form></details>
                            <form method="POST" action="{{ route('calendar.entries.destroy', $e) }}" style="display: inline;" onsubmit="return confirm('Remove this?')">@csrf @method('DELETE')<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Remove</button></form></td></tr>
                @empty<tr><td colspan="5"><div class="sm-empty" style="padding: 24px;"><p>Nothing yet for {{ $year }}.</p></div></td></tr>@endforelse</tbody></table></div></div>

        <form method="POST" action="{{ route('calendar.settings') }}" class="sm-panel">@csrf
            <div class="sm-panel-head"><div><h2>Attendance</h2></div></div>
            <div class="sm-panel-body"><div class="sm-field" style="max-width: 460px;"><label class="sm-label">On a day with no school</label><select name="attendance" class="sm-input"><option value="block" @selected($attendance === 'block')>Do not let a new attendance day be created</option><option value="allow" @selected($attendance === 'allow')>Allow it</option></select>
                <p class="sm-hint">If Saturday is a school day, set <code>SCHOOL_DAYS=123456</code> in <code>.env</code>, or add an Extra school day for each one.</p></div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn sm-btn-outline">Save</button></div></form>
    </div></div>
    <script>
        (function () {
            var type = document.getElementById('type'), aud = document.getElementById('audience'), box = document.getElementById('classBox'), hint = document.getElementById('effectHint');
            var hints = { holiday: 'Nobody is at school. No bus trips, no attendance.', closure: 'Nobody is at school. Bus trips that have not started are cancelled and the parents on those routes are told.', training: 'Staff come in, learners stay home. Bus trips that have not started are cancelled.',
                half_day: 'Learners go home early. The afternoon bus trip gets an early-dismissal note.', extra_day: 'Makes a weekend or break day a school day, so attendance and trips work on it.' };
            function sync() {
                var t = type.value;
                document.querySelectorAll('[data-hide]').forEach(function (el) { el.style.display = el.dataset.hide.split(' ').indexOf(t) >= 0 ? 'none' : ''; });
                document.querySelectorAll('[data-show]').forEach(function (el) { el.style.display = el.dataset.show === t ? '' : 'none'; });
                box.style.display = (aud && aud.value === 'class' && ['holiday', 'closure', 'training', 'half_day', 'extra_day'].indexOf(t) < 0) ? '' : 'none';
                hint.textContent = hints[t] || '';
            }
            type.addEventListener('change', sync); aud.addEventListener('change', sync); sync();
        })();
    </script>
</x-app-layout>
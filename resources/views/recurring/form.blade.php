@php
    $kind = old('kind', $template->kind);
    $freq = old('frequency', $template->frequency);
@endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">

        <div class="sm-header">
            <div><h1 class="sm-title">{{ $editing ? 'Edit ' . $template->name : 'New Recurring Item' }}</h1><p class="sm-subtitle">Set it up once. An item to confirm appears each time it falls due.</p></div>
            <a href="{{ route('recurring.templates') }}" class="sm-btn sm-btn-outline">Back</a>
        </div>

        @include('fees._alerts')

        @if (! $editing && $presets)
            <div class="sm-note" style="margin: 0 0 22px;">Start from an example:
                @foreach (['rent' => 'Rent', 'electricity' => 'Electricity', 'water' => 'Water', 'internet' => 'Internet', 'hall' => 'Hall hire'] as $k => $l)<a href="{{ route('recurring.create', ['preset' => $k]) }}" style="color: var(--sm-primary); font-weight: 600; margin-right: 10px;">{{ $l }}</a>@endforeach</div>
        @endif

        <form method="POST" action="{{ $editing ? route('recurring.update', $template) : route('recurring.store') }}">
            @csrf @if ($editing) @method('PUT') @endif

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>1. What Is It</h2></div></div>
                <div class="sm-panel-body">
                    <div class="sm-seg" style="margin-bottom: 14px;">
                        <label><input type="radio" name="kind" value="expense" @checked($kind === 'expense')><span>A bill we pay</span></label>
                        <label><input type="radio" name="kind" value="income" @checked($kind === 'income')><span>Income we receive</span></label>
                    </div>
                    <div class="sm-form-grid">
                        <div class="sm-field sm-field-half"><label class="sm-label">Name <span>*</span></label><input type="text" name="name" required maxlength="150" value="{{ old('name', $template->name) }}" placeholder="e.g. Electricity bill" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        <div class="sm-field sm-field-half"><label class="sm-label">Description on each record</label><input type="text" name="description_template" maxlength="200" value="{{ old('description_template', $template->description_template) }}" placeholder="Electricity for {period}" class="sm-input"><p class="sm-hint">You can use {period}, {month}, {year} and {term}.</p></div>
                    </div>
                </div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>2. When</h2></div></div>
                <div class="sm-panel-body">
                    <div class="sm-form-grid">
                        <div class="sm-field"><label class="sm-label">Repeats <span>*</span></label>
                            <select name="frequency" id="frequency" class="sm-input">@foreach (\App\Support\Recurring::FREQUENCIES as $k => $l)<option value="{{ $k }}" @selected($freq === $k)>{{ $l }}</option>@endforeach</select></div>
                        <div class="sm-field" data-freq="weekly fortnightly"><label class="sm-label">On</label>
                            <select name="weekday" class="sm-input @error('weekday') sm-input-error @enderror"><option value="">Choose a day</option>@foreach (\App\Support\Recurring::DAYS as $i => $d)<option value="{{ $i }}" @selected((string) old('weekday', $template->weekday) === (string) $i)>{{ $d }}</option>@endforeach</select>@error('weekday') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        <div class="sm-field" data-freq="monthly bimonthly quarterly yearly"><label class="sm-label">Day of the month</label>
                            <input type="number" name="day_of_month" min="1" max="31" value="{{ old('day_of_month', $template->day_of_month) }}" class="sm-input @error('day_of_month') sm-input-error @enderror"><p class="sm-hint">31 means the last day of the month.</p>@error('day_of_month') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        <div class="sm-field" data-freq="termly"><label class="sm-label">Days after the term starts</label><input type="number" name="term_offset" min="0" max="60" value="{{ old('term_offset', $template->term_offset) }}" class="sm-input"></div>
                        <div class="sm-field"><label class="sm-label">Starts <span>*</span></label><input type="date" name="start_date" required value="{{ old('start_date', $template->start_date?->format('Y-m-d')) }}" class="sm-input @error('start_date') sm-input-error @enderror">@error('start_date') <p class="sm-error">{{ $message }}</p> @enderror<p class="sm-hint">Items start from today or this date, whichever is later.</p></div>
                        <div class="sm-field"><label class="sm-label">Ends (optional)</label><input type="date" name="end_date" value="{{ old('end_date', $template->end_date?->format('Y-m-d')) }}" class="sm-input @error('end_date') sm-input-error @enderror">@error('end_date') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        <div class="sm-field"><label class="sm-label">Remind me this many days before</label><input type="number" name="lead_days" min="0" max="30" required value="{{ old('lead_days', $template->lead_days) }}" class="sm-input"></div>
                    </div>
                    @if ($preview)<p class="sm-hint" style="margin-top: 14px;"><strong>Next dates:</strong> {{ implode(' · ', $preview) }}</p>@endif
                </div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>3. How Much</h2></div></div>
                <div class="sm-panel-body">
                    <div class="sm-seg" style="margin-bottom: 14px;">
                        <label><input type="radio" name="amount_mode" value="fixed" @checked(old('amount_mode', $template->amount_mode) === 'fixed')><span>Always the same amount</span></label>
                        <label><input type="radio" name="amount_mode" value="variable" @checked(old('amount_mode', $template->amount_mode) === 'variable')><span>Varies each time</span></label>
                    </div>
                    <div class="sm-field" style="max-width: 320px;"><label class="sm-label">Amount, or a rough estimate (KES)</label>
                        <input type="number" name="amount" min="0" step="0.01" value="{{ old('amount', $template->amount ?: '') }}" class="sm-input sm-amount-big @error('amount') sm-input-error @enderror">@error('amount') <p class="sm-error">{{ $message }}</p> @enderror
                        <p class="sm-hint">A varying bill is never confirmed until you type the real amount. After the first one, the last amount is used as the estimate.</p></div>
                </div>
            </div>

            <div class="sm-panel" data-kind="expense">
                <div class="sm-panel-head"><div><h2>4. Who Is Paid</h2></div></div>
                <div class="sm-panel-body"><div class="sm-form-grid">
                    <div class="sm-field sm-field-half"><label class="sm-label">Category <span>*</span></label>
                        <select name="expense_category_id" class="sm-input @error('expense_category_id') sm-input-error @enderror"><option value="">Choose a category</option>@foreach ($categories as $group => $items)<optgroup label="{{ $group }}">@foreach ($items as $c)<option value="{{ $c->id }}" @selected((int) old('expense_category_id', $template->expense_category_id) === $c->id)>{{ $c->name }}</option>@endforeach</optgroup>@endforeach</select>@error('expense_category_id') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field sm-field-half"><label class="sm-label">Vendor</label>
                        <select name="vendor_id" class="sm-input @error('vendor_id') sm-input-error @enderror"><option value="">Not a regular vendor</option>@foreach ($vendors as $v)<option value="{{ $v->id }}" @selected((int) old('vendor_id', $template->vendor_id) === $v->id)>{{ $v->name }}</option>@endforeach</select>@error('vendor_id') <p class="sm-error">{{ $message }}</p> @else <p class="sm-hint">The landlord or supplier. <a href="{{ route('vendors.index') }}" target="_blank" style="color: var(--sm-primary); font-weight: 600;">Add a vendor</a>.</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Or write who</label><input type="text" name="payee" maxlength="150" value="{{ old('payee', $template->payee) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Usually paid by</label><select name="default_method" class="sm-input"><option value="">No preference</option>@foreach ($methods as $k => $l)<option value="{{ $k }}" @selected(old('default_method', $template->default_method) === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Fee it relates to</label><select name="fee_item_id" class="sm-input"><option value="">None</option>@foreach ($feeItems as $fi)<option value="{{ $fi->id }}" @selected((int) old('fee_item_id', $template->fee_item_id) === $fi->id)>{{ $fi->name }}</option>@endforeach</select></div>
                </div></div>
            </div>

            <div class="sm-panel" data-kind="income">
                <div class="sm-panel-head"><div><h2>4. Who Pays</h2></div></div>
                <div class="sm-panel-body"><div class="sm-form-grid">
                    <div class="sm-field sm-field-half"><label class="sm-label">Source <span>*</span></label>
                        <select name="income_source_id" id="income_source_id" class="sm-input @error('income_source_id') sm-input-error @enderror"><option value="">Choose a source</option>@foreach ($sources as $group => $items)<optgroup label="{{ $group }}">@foreach ($items as $s)<option value="{{ $s->id }}" @selected((int) old('income_source_id', $template->income_source_id) === $s->id)>{{ $s->name }}</option>@endforeach</optgroup>@endforeach</select>@error('income_source_id') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field sm-field-half"><label class="sm-label">From</label>
                        <select name="income_payer_id" class="sm-input @error('income_payer_id') sm-input-error @enderror"><option value="">Someone not on the list</option>@foreach ($payers as $p)<option value="{{ $p->id }}" @selected((int) old('income_payer_id', $template->income_payer_id) === $p->id)>{{ $p->name }}</option>@endforeach</select>@error('income_payer_id') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Or write who</label><input type="text" name="payer_name" maxlength="150" value="{{ old('payer_name', $template->payer_name) }}" class="sm-input"></div>
                    <div class="sm-field" data-source="hire"><label class="sm-label">Facility hired</label><input type="text" name="facility" list="facilities" maxlength="100" value="{{ old('facility', $template->facility) }}" placeholder="School hall" class="sm-input @error('facility') sm-input-error @enderror"><datalist id="facilities"><option value="School hall"><option value="Playing field"><option value="Classrooms"><option value="School bus"></datalist>@error('facility') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field" data-source="hire"><label class="sm-label">Days each hire lasts</label><input type="number" name="hire_days" min="1" max="31" value="{{ old('hire_days', $template->hire_days ?: 1) }}" class="sm-input"></div>
                </div></div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>5. Connected To</h2><p>Optional. Ties each record to a grade or learning area in the reports.</p></div></div>
                <div class="sm-panel-body"><div class="sm-form-grid">
                    <div class="sm-field"><label class="sm-label">Grade</label><select name="school_class_id" class="sm-input"><option value="">Whole school</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) old('school_class_id', $template->school_class_id) === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Learning area</label><select name="subject_id" class="sm-input"><option value="">None</option>@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((int) old('subject_id', $template->subject_id) === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                    <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><textarea name="notes" rows="2" maxlength="2000" class="sm-input">{{ old('notes', $template->notes) }}</textarea></div>
                </div></div>
            </div>

            <div class="sm-panel"><div class="sm-form-footer"><a href="{{ route('recurring.templates') }}" class="sm-btn sm-btn-outline">Cancel</a><button type="submit" class="sm-btn">{{ $editing ? 'Save Changes' : 'Save Recurring Item' }}</button></div></div>
        </form>

        @if ($editing)
            <form method="POST" action="{{ route('recurring.destroy', $template) }}" onsubmit="return confirm('Delete this recurring item? Only possible if nothing has been confirmed from it.')" class="no-print">@csrf @method('DELETE')<button type="submit" class="sm-btn sm-btn-outline">Delete Recurring Item</button></form>
        @endif
    </div></div>

    <script>
        (function () {
            var kinds = @json($kinds ?? []);
            function sync() {
                var kind = (document.querySelector('input[name="kind"]:checked') || {}).value;
                document.querySelectorAll('[data-kind]').forEach(function (el) { el.style.display = el.dataset.kind === kind ? '' : 'none'; });
                var f = document.getElementById('frequency').value;
                document.querySelectorAll('[data-freq]').forEach(function (el) { el.style.display = el.dataset.freq.split(' ').indexOf(f) > -1 ? '' : 'none'; });
                var s = document.getElementById('income_source_id');
                document.querySelectorAll('[data-source]').forEach(function (el) { el.style.display = kind === 'income' && s && kinds[s.value] === el.dataset.source ? '' : 'none'; });
            }
            document.querySelectorAll('input[name="kind"]').forEach(function (r) { r.addEventListener('change', sync); });
            document.getElementById('frequency').addEventListener('change', sync);
            var s = document.getElementById('income_source_id'); if (s) s.addEventListener('change', sync);
            sync();
        })();
    </script>
</x-app-layout>
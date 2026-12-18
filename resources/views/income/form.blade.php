@php
    $date = old('income_date', $income->income_date?->format('Y-m-d') ?? today()->format('Y-m-d'));
    $inKind = (bool) old('in_kind', $income->in_kind);
    $restricted = (bool) old('restricted', $income->restricted);
    $now = old('receive_now', $receive ? '1' : '0') === '1';
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div><h1 class="sm-title">{{ $editing ? 'Edit ' . $income->number : 'Record Income' }}</h1>
                    <p class="sm-subtitle">{{ $tx ? 'Recording M-Pesa payment ' . $tx->trans_id . '. It leaves the unmatched list when you save.' : 'Money expected or received besides school fees.' }}</p></div>
                <a href="{{ $editing ? route('income.show', $income) : route('income.index') }}" class="sm-btn sm-btn-outline">Back</a>
            </div>

            @include('fees._alerts')

            <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('income.update', $income) : route('income.store') }}">
                @csrf
                @if ($editing) @method('PUT') @endif
                @if ($tx)<input type="hidden" name="mpesa_transaction_id" value="{{ $tx->id }}">@endif

                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>1. Where It Comes From</h2></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-form-grid">
                            <div class="sm-field sm-field-half">
                                <label for="income_source_id" class="sm-label">Source <span>*</span></label>
                                <select id="income_source_id" name="income_source_id" required class="sm-input @error('income_source_id') sm-input-error @enderror">
                                    <option value="">Choose a source</option>
                                    @foreach ($sources as $group => $items)
                                        <optgroup label="{{ $group }}">@foreach ($items as $s)<option value="{{ $s->id }}" @selected((int) old('income_source_id', $income->income_source_id) === $s->id)>{{ $s->name }}</option>@endforeach</optgroup>
                                    @endforeach
                                </select>
                                @error('income_source_id') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm-field sm-field-half">
                                <label for="income_payer_id" class="sm-label">From</label>
                                <select id="income_payer_id" name="income_payer_id" class="sm-input @error('income_payer_id') sm-input-error @enderror">
                                    <option value="">Someone not on the list</option>
                                    @foreach ($payers as $p)<option value="{{ $p->id }}" @selected((int) old('income_payer_id', $income->income_payer_id) === $p->id)>{{ $p->name }}</option>@endforeach
                                </select>
                                @error('income_payer_id') <p class="sm-error">{{ $message }}</p> @else <p class="sm-hint">A regular donor or client? <a href="{{ route('payers.index') }}" target="_blank" style="color: var(--sm-primary); font-weight: 600;">Add them</a> first, so you see everything from them in one place.</p> @enderror
                            </div>
                            <div class="sm-field sm-field-half"><label for="payer_name" class="sm-label">Or write who</label>
                                <input type="text" id="payer_name" name="payer_name" maxlength="150" value="{{ old('payer_name', $income->payer_name) }}" placeholder="e.g. Mr. and Mrs. Kamau" class="sm-input"></div>
                            <div class="sm-field sm-field-wide">
                                <label for="title" class="sm-label">What is it for? <span>*</span></label>
                                <input type="text" id="title" name="title" required maxlength="200" value="{{ old('title', $income->title) }}" placeholder="e.g. Hall hire for the church wedding, or Grant for the school library" class="sm-input @error('title') sm-input-error @enderror">
                                @error('title') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>2. How Much and When</h2></div></div>
                    <div class="sm-panel-body">
                        <div id="capBox" style="display: none; margin-bottom: 14px;" class="sm-hintbox is-on">
                            @if ($capitation['rate'])
                                Capitation for Term {{ $term }}: {{ number_format($capitation['learners']) }} learners at KES {{ number_format((float) $capitation['rate']->rate, 2) }} = <strong>KES {{ number_format($capitation['expected'], 2) }}</strong>.
                                <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" id="useCap" style="margin-left: 8px;">Use this amount</button>
                            @else
                                Set the capitation rate for Term {{ $term }} in the planner on the Other Income page to see the expected amount here.
                            @endif
                        </div>

                        <div class="sm-form-grid">
                            <div class="sm-field"><label for="income_date" class="sm-label">Date <span>*</span></label>
                                <input type="date" id="income_date" name="income_date" required value="{{ $date }}" class="sm-input @error('income_date') sm-input-error @enderror">
                                <p class="sm-hint">The day it was agreed, booked or received.</p>@error('income_date') <p class="sm-error">{{ $message }}</p> @enderror</div>
                            <div class="sm-field"><label for="amount" class="sm-label">Amount (KES) <span>*</span></label>
                                <input type="number" id="amount" name="amount" required min="1" step="0.01" value="{{ old('amount', $income->amount) }}" class="sm-input sm-amount-big @error('amount') sm-input-error @enderror">@error('amount') <p class="sm-error">{{ $message }}</p> @enderror</div>
                            <div class="sm-field"><label for="due_date" class="sm-label">Expected by</label>
                                <input type="date" id="due_date" name="due_date" value="{{ old('due_date', $income->due_date?->format('Y-m-d')) }}" class="sm-input @error('due_date') sm-input-error @enderror">
                                <p class="sm-hint">Shows as overdue after this date.</p>@error('due_date') <p class="sm-error">{{ $message }}</p> @enderror</div>
                            @unless ($editing)
                                <div class="sm-field sm-field-wide">
                                    <label class="sm-check"><input type="checkbox" name="in_kind" value="1" id="inKind" @checked($inKind)> This is a gift in kind (goods or services, not money). Enter its value as the amount.</label>
                                </div>
                            @endunless
                        </div>
                    </div>
                </div>

                <div class="sm-panel" data-kinds="hire" style="display: none;">
                    <div class="sm-panel-head"><div><h2>Hire Details</h2><p>The system warns if the same facility is already booked on those dates</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-form-grid">
                            <div class="sm-field sm-field-half"><label for="facility" class="sm-label">Facility hired</label>
                                <input type="text" id="facility" name="facility" list="facilities" maxlength="100" value="{{ old('facility', $income->facility) }}" placeholder="School hall" class="sm-input @error('facility') sm-input-error @enderror">
                                <datalist id="facilities"><option value="School hall"><option value="Playing field"><option value="Classrooms"><option value="School bus"><option value="Compound"></datalist>@error('facility') <p class="sm-error">{{ $message }}</p> @enderror</div>
                            <div class="sm-field"><label for="hire_from" class="sm-label">From</label><input type="date" id="hire_from" name="hire_from" value="{{ old('hire_from', $income->hire_from?->format('Y-m-d')) }}" class="sm-input"></div>
                            <div class="sm-field"><label for="hire_to" class="sm-label">To</label><input type="date" id="hire_to" name="hire_to" value="{{ old('hire_to', $income->hire_to?->format('Y-m-d')) }}" class="sm-input @error('hire_to') sm-input-error @enderror">@error('hire_to') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        </div>
                        @error('conflict')
                            <div class="sm-alert" style="margin-top: 14px;"><div>{{ $message }}<label class="sm-check" style="margin-top: 8px;"><input type="checkbox" name="confirm_conflict" value="1"> Book it anyway</label></div></div>
                        @enderror
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>3. Purpose</h2><p>Optional. Earmarking ties the money to what it must be spent on.</p></div></div>
                    <div class="sm-panel-body">
                        <label class="sm-check" style="margin-bottom: 12px;"><input type="checkbox" name="restricted" value="1" id="restricted" @checked($restricted)> Restricted: it can only be spent on a stated purpose, and spending is tracked against it</label>
                <div class="sm-field"><label class="sm-label">Campaign (optional)</label>
                    <select name="campaign_id" class="sm-input"><option value="">None</option>@foreach (\App\Models\DonorCampaign::whereIn('status', ['planned', 'active'])->orderBy('name')->get() as $c)<option value="{{ $c->id }}" @selected((int) old('campaign_id', $income->campaign_id ?? 0) === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                        <div class="sm-field" id="purposeBox" style="display: none; margin-bottom: 14px;"><label for="purpose" class="sm-label">Restricted for</label>
                            <input type="text" id="purpose" name="purpose" maxlength="255" value="{{ old('purpose', $income->purpose) }}" placeholder="e.g. Library books for Grade 4 to 6" class="sm-input @error('purpose') sm-input-error @enderror">@error('purpose') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        <div class="sm-form-grid">
                            <div class="sm-field"><label class="sm-label">Grade</label><select name="school_class_id" class="sm-input"><option value="">Whole school</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) old('school_class_id', $income->school_class_id) === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                            <div class="sm-field"><label class="sm-label">Learning area</label><select name="subject_id" class="sm-input"><option value="">None</option>@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((int) old('subject_id', $income->subject_id) === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                            <div class="sm-field"><label class="sm-label">Support group</label><select name="remedial_group_id" class="sm-input"><option value="">None</option>@foreach ($groups as $g)<option value="{{ $g->id }}" @selected((int) old('remedial_group_id', $income->remedial_group_id) === $g->id)>{{ $g->name }}</option>@endforeach</select></div>
                            <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><textarea name="notes" rows="2" maxlength="3000" class="sm-input">{{ old('notes', $income->notes) }}</textarea></div>
                        </div>
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>4. Documents</h2><p>A grant letter, agreement or hire form. Photos or PDFs.</p></div></div>
                    <div class="sm-panel-body">
                        @if ($editing && $income->files->isNotEmpty())
                            <div class="sm-photos" style="margin-bottom: 14px;">@foreach ($income->files as $f)<div style="border: 1px solid var(--sm-border); border-radius: 12px; overflow: hidden;">@if ($f->isImage())<img src="{{ route('income.file', [$f, 'thumb' => 1]) }}" alt="" style="width: 100%; aspect-ratio: 4/3; object-fit: cover; display: block;">@else<div class="sm-ev-thumb" style="aspect-ratio: 4/3;">PDF</div>@endif<label class="sm-check" style="padding: 8px 12px; font-size: 12px;"><input type="checkbox" name="remove_files[]" value="{{ $f->id }}"> Remove</label></div>@endforeach</div>
                        @endif
                        <input type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,image/*,application/pdf" class="sm-input @error('files') sm-input-error @enderror @error('files.*') sm-input-error @enderror" style="height: auto; padding: 9px 12px;">
                        @error('files') <p class="sm-error">{{ $message }}</p> @enderror @error('files.*') <p class="sm-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                @unless ($editing)
                    <div class="sm-panel" id="receiveBox">
                        <div class="sm-panel-head"><div><h2>5. Money Received</h2></div></div>
                        <div class="sm-panel-body">
                            <input type="hidden" name="receive_now" value="0">
                            <label class="sm-check" style="margin-bottom: 14px;"><input type="checkbox" name="receive_now" value="1" id="receiveNow" @checked($now)> The money has already arrived</label>
                            <div id="receiveFields" style="display: none;">
                                <div class="sm-form-grid">
                                    <div class="sm-field"><label class="sm-label">Amount received (KES)</label><input type="number" name="received_amount" min="1" step="0.01" value="{{ old('received_amount', $receive['amount'] ?? '') }}" placeholder="Leave empty for the full amount" class="sm-input @error('received_amount') sm-input-error @enderror">@error('received_amount') <p class="sm-error">{{ $message }}</p> @enderror</div>
                                    <div class="sm-field"><label class="sm-label">Received by</label><select name="method" class="sm-input @error('method') sm-input-error @enderror"><option value="">Choose</option>@foreach (\App\Support\Finance::METHODS as $k => $l)<option value="{{ $k }}" @selected(old('method', $receive['method'] ?? '') === $k)>{{ $l }}</option>@endforeach</select>@error('method') <p class="sm-error">{{ $message }}</p> @enderror</div>
                                    <div class="sm-field"><label class="sm-label">Date received</label><input type="date" name="received_on" max="{{ today()->format('Y-m-d') }}" value="{{ old('received_on', $receive['received_on'] ?? today()->format('Y-m-d')) }}" class="sm-input"></div>
                                    <div class="sm-field"><label class="sm-label">Reference</label><input type="text" name="reference" maxlength="40" value="{{ old('reference', $receive['reference'] ?? '') }}" placeholder="M-Pesa code or cheque no." class="sm-input @error('reference') sm-input-error @enderror">@error('reference') <p class="sm-error">{{ $message }}</p> @enderror</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endunless

                <div class="sm-panel"><div class="sm-form-footer">
                    <a href="{{ $editing ? route('income.show', $income) : route('income.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                    <button type="submit" class="sm-btn">{{ $editing ? 'Save Changes' : 'Save Income' }}</button>
                </div></div>
            </form>

        </div>
    </div>

    <script>
        (function () {
            var kinds = @json($kinds), expected = {{ $capitation['expected'] ?? 0 }};
            var source = document.getElementById('income_source_id');

            function kind() { return kinds[source.value] || ''; }
            function sync() {
                var k = kind();
                document.querySelectorAll('[data-kinds]').forEach(function (el) { el.style.display = el.dataset.kinds.split(' ').indexOf(k) > -1 ? '' : 'none'; });
                document.getElementById('capBox').style.display = k === 'capitation' ? '' : 'none';
            }
            source.addEventListener('change', sync); sync();

            var useCap = document.getElementById('useCap');
            if (useCap) useCap.addEventListener('click', function () { document.getElementById('amount').value = expected.toFixed(2); });

            var restricted = document.getElementById('restricted'), purpose = document.getElementById('purposeBox');
            function showPurpose() { purpose.style.display = restricted.checked ? '' : 'none'; }
            restricted.addEventListener('change', showPurpose); showPurpose();

            var inKind = document.getElementById('inKind'), box = document.getElementById('receiveBox'), now = document.getElementById('receiveNow'), fields = document.getElementById('receiveFields');
            function showReceive() {
                if (!box) return;
                box.style.display = inKind && inKind.checked ? 'none' : '';
                fields.style.display = now && now.checked ? '' : 'none';
            }
            if (inKind) inKind.addEventListener('change', showReceive); if (now) now.addEventListener('change', showReceive); showReceive();
        })();
    </script>
</x-app-layout>
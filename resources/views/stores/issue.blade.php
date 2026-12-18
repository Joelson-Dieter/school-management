<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Issue Stock or Write It Off</h1><p class="sm-subtitle">Hand supplies to a teacher or department, or record spoiled and expired stock. Meals use stock automatically, so do not record those here.</p></div></div>
        @include('stores._nav')
        @include('fees._alerts')

        <form method="POST" action="{{ route('stores.issue.store') }}">@csrf
            <div class="sm-panel"><div class="sm-panel-body">
                <div class="sm-seg" style="margin-bottom: 14px;"><label><input type="radio" name="type" value="issue" @checked(old('type', 'issue') === 'issue')><span>Issue to someone</span></label><label><input type="radio" name="type" value="wastage" @checked(old('type') === 'wastage')><span>Write off (wastage)</span></label></div>
                <div class="sm-form-grid">
                    <div class="sm-field"><label class="sm-label">Date</label><input type="date" name="moved_on" required max="{{ today()->format('Y-m-d') }}" value="{{ old('moved_on', today()->format('Y-m-d')) }}" class="sm-input"></div>
                    <div class="sm-field" id="toBox"><label class="sm-label">Given to <span>*</span></label><input type="text" name="issued_to" maxlength="120" value="{{ old('issued_to') }}" placeholder="e.g. Mr. Otieno, Grade 4" class="sm-input @error('issued_to') sm-input-error @enderror">@error('issued_to') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field" id="whyBox"><label class="sm-label">Reason <span>*</span></label><input type="text" name="reason" list="reasons" maxlength="120" value="{{ old('reason') }}" class="sm-input @error('reason') sm-input-error @enderror"><datalist id="reasons"><option value="Expired"><option value="Spoiled"><option value="Damaged"><option value="Eaten by pests"></datalist>@error('reason') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field sm-field-wide"><label class="sm-label">Note</label><input type="text" name="note" maxlength="255" value="{{ old('note') }}" class="sm-input"></div>
                </div>
            </div></div>
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Items</h2><p>Only items with stock are listed. The oldest and earliest-expiring is used first.</p></div></div><div class="sm-panel-body">@error('lines') <p class="sm-error">{{ $message }}</p> @enderror @include('stores._lines', ['items' => $items, 'mode' => 'issue'])</div>
                <div class="sm-form-footer"><button type="submit" class="sm-btn">Save</button></div></div>
        </form>
    </div></div>
    <script>
        function s() { var t = (document.querySelector('input[name="type"]:checked') || {}).value; document.getElementById('toBox').style.display = t === 'issue' ? '' : 'none'; document.getElementById('whyBox').style.display = t === 'wastage' ? '' : 'none'; }
        document.querySelectorAll('input[name="type"]').forEach(function (r) { r.addEventListener('change', s); }); s();
    </script>
</x-app-layout>
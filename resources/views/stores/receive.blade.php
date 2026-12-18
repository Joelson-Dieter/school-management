<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Receive a Delivery</h1><p class="sm-subtitle">Put new stock on the shelf, and record what it cost.</p></div><a href="{{ route('stores.receipts') }}" class="sm-btn sm-btn-outline">Deliveries</a></div>
        @include('fees._alerts')

        @if ($items->isEmpty())<div class="sm-alert"><div>There are no stock items yet. <a href="{{ route('stores.item.create') }}">Add an item</a> first.</div></div>@endif

        <form method="POST" action="{{ route('stores.receive.store') }}">
            @csrf
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>1. The Delivery</h2></div></div><div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field"><label class="sm-label">Date received <span>*</span></label><input type="date" name="received_on" required max="{{ today()->format('Y-m-d') }}" value="{{ old('received_on', today()->format('Y-m-d')) }}" class="sm-input @error('received_on') sm-input-error @enderror">@error('received_on') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">Supplier</label><select name="vendor_id" class="sm-input"><option value="">Not a regular supplier</option>@foreach ($vendors as $v)<option value="{{ $v->id }}" @selected((int) old('vendor_id') === $v->id)>{{ $v->name }}</option>@endforeach</select></div>
                <div class="sm-field"><label class="sm-label">Or who</label><input type="text" name="supplier" maxlength="150" value="{{ old('supplier') }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Delivery note or invoice no.</label><input type="text" name="reference" maxlength="60" value="{{ old('reference') }}" class="sm-input"></div>
            </div></div></div>

            <div class="sm-panel"><div class="sm-panel-head"><div><h2>2. What Arrived</h2><p>The cost each is what you paid per unit. Food that expires needs its expiry date.</p></div></div>
                <div class="sm-panel-body">@error('lines') <p class="sm-error">{{ $message }}</p> @enderror @foreach ($errors->get('lines.*') as $messages)@foreach ($messages as $m)<p class="sm-error">{{ $m }}</p>@endforeach @endforeach
                    @include('stores._lines', ['items' => $items, 'mode' => 'receive'])</div></div>

            <div class="sm-panel"><div class="sm-panel-head"><div><h2>3. The Expense</h2><p>So the cost reaches your accounts and budgets without typing it twice</p></div></div>
                <div class="sm-panel-body">
                    <div class="sm-seg" style="margin-bottom: 14px;">
                        <label><input type="radio" name="expense_mode" value="create" @checked(old('expense_mode', 'create') === 'create')><span>Create the expense</span></label>
                        <label><input type="radio" name="expense_mode" value="link" @checked(old('expense_mode') === 'link')><span>Link to an expense I recorded</span></label>
                        <label><input type="radio" name="expense_mode" value="none" @checked(old('expense_mode') === 'none')><span>No expense</span></label>
                    </div>
                    <div id="createBox" class="sm-field" style="max-width: 420px;"><label class="sm-label">Expense category</label><select name="expense_category_id" class="sm-input"><option value="">From the first item</option>@foreach ($expenseCategories as $e)<option value="{{ $e->id }}" @selected((int) old('expense_category_id') === $e->id)>{{ $e->name }}</option>@endforeach</select><p class="sm-hint">The expense is created as approved, ready to pay from Expenses. Above the approval limit it waits for the headteacher.</p></div>
                    <div id="linkBox" class="sm-field" style="max-width: 520px; display: none;"><label class="sm-label">Expense</label><select name="expense_id" class="sm-input @error('expense_id') sm-input-error @enderror"><option value="">Choose</option>@foreach ($expenses as $e)<option value="{{ $e->id }}" @selected((int) old('expense_id') === $e->id)>{{ $e->number }} · {{ $e->payeeName() }} · KES {{ number_format((float) $e->amount, 2) }} · {{ $e->expense_date->format('d M') }}</option>@endforeach</select>@error('expense_id') <p class="sm-error">{{ $message }}</p> @enderror</div>
                </div>
                <div class="sm-form-footer"><button type="submit" class="sm-btn">Receive Delivery</button></div></div>
        </form>
    </div></div>
    <script>
        (function () {
            function sync() { var m = (document.querySelector('input[name="expense_mode"]:checked') || {}).value; document.getElementById('createBox').style.display = m === 'create' ? '' : 'none'; document.getElementById('linkBox').style.display = m === 'link' ? '' : 'none'; }
            document.querySelectorAll('input[name="expense_mode"]').forEach(function (r) { r.addEventListener('change', sync); }); sync();
        })();
    </script>
</x-app-layout>
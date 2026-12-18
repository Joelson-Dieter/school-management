@php
    $date = old('expense_date', $expense->expense_date?->format('Y-m-d') ?? today()->format('Y-m-d'));
    $payNow = old('pay_now', false);
    $locked = $editing && $expense->status === 'paid';
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $editing ? 'Edit ' . $expense->number : 'New Expense' }}</h1>
                    <p class="sm-subtitle">{{ $requisition ? 'Buying what was requested in ' . $requisition->number . '.' : 'Record what was bought, who was paid, and attach the receipt.' }}</p>
                </div>
                <a href="{{ $editing ? route('expenses.show', $expense) : route('expenses.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    Back
                </a>
            </div>

            @include('fees._alerts')

            @if ($locked)
                <div class="sm-note" style="margin: 0 0 22px;">This expense is paid. You can change the description, notes, links and receipts. To change the amount, method or date, void it and record it again.</div>
            @endif

            <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('expenses.update', $expense) : route('expenses.store') }}">
                @csrf
                @if ($editing) @method('PUT') @endif
                @if ($expense->requisition_id)<input type="hidden" name="requisition_id" value="{{ $expense->requisition_id }}">@endif

                {{-- 1 --}}
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>1. What Was Bought</h2></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-form-grid">

                            <div class="sm-field">
                                <label for="expense_date" class="sm-label">Date <span>*</span></label>
                                <input type="date" id="expense_date" name="expense_date" max="{{ today()->format('Y-m-d') }}" value="{{ $date }}" @disabled($locked) class="sm-input @error('expense_date') sm-input-error @enderror">
                                @error('expense_date') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm-field sm-field-half">
                                <label for="expense_category_id" class="sm-label">Category <span>*</span></label>
                                <select id="expense_category_id" name="expense_category_id" required class="sm-input @error('expense_category_id') sm-input-error @enderror">
                                    <option value="">Choose a category</option>
                                    @foreach ($categories as $group => $items)
                                        <optgroup label="{{ $group }}">
                                            @foreach ($items as $c)<option value="{{ $c->id }}" @selected((int) old('expense_category_id', $expense->expense_category_id) === $c->id)>{{ $c->name }}</option>@endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                @error('expense_category_id') <p class="sm-error">{{ $message }}</p> @enderror
                                <div id="budgetHint" class="sm-hintbox"></div>
                            </div>

                            <div class="sm-field sm-field-half">
                                <label for="vendor_id" class="sm-label">Vendor</label>
                                <select id="vendor_id" name="vendor_id" class="sm-input @error('vendor_id') sm-input-error @enderror">
                                    <option value="">Not a regular vendor</option>
                                    @foreach ($vendors as $v)<option value="{{ $v->id }}" @selected((int) old('vendor_id', $expense->vendor_id) === $v->id)>{{ $v->name }}</option>@endforeach
                                </select>
                                @error('vendor_id') <p class="sm-error">{{ $message }}</p> @else <p class="sm-hint">New supplier? <a href="{{ route('vendors.index') }}" target="_blank" style="color: var(--sm-primary); font-weight: 600;">Add a vendor</a> first.</p> @enderror
                            </div>

                            <div class="sm-field">
                                <label for="payee" class="sm-label">Or who was paid</label>
                                <input type="text" id="payee" name="payee" maxlength="150" value="{{ old('payee', $expense->payee) }}" placeholder="e.g. Mr. Otieno, plumber" class="sm-input">
                            </div>

                            <div class="sm-field sm-field-wide">
                                <label for="description" class="sm-label">Description <span>*</span></label>
                                <input type="text" id="description" name="description" required maxlength="255" value="{{ old('description', $expense->description) }}" placeholder="e.g. Chalk and markers for Term 3" class="sm-input @error('description') sm-input-error @enderror">
                                @error('description') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2 --}}
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>2. How Much</h2><p>List the items, or just enter one amount</p></div></div>
                    <div class="sm-panel-body">
                        @unless ($locked)
                            @error('items') <p class="sm-error" style="margin-bottom: 8px;">{{ $message }}</p> @enderror
                            @include('finance._lines', ['rows' => $rows])
                        @endunless

                        <div class="sm-field" style="max-width: 320px; margin-top: 18px;">
                            <label for="amount" class="sm-label">Total amount (KES) <span>*</span></label>
                            <input type="number" id="amount" name="amount" min="1" step="0.01" value="{{ old('amount', $expense->amount) }}" @disabled($locked) class="sm-input sm-amount-big @error('amount') sm-input-error @enderror">
                            @error('amount') <p class="sm-error">{{ $message }}</p> @enderror
                            <div id="approvalHint" class="sm-hintbox is-warn"></div>
                        </div>
                        @error('duplicate')
                            <div class="sm-alert" style="margin-top: 14px;">
                                <div>{{ $message }}
                                    <label class="sm-check" style="margin-top: 8px;"><input type="checkbox" name="confirm_duplicate" value="1"> Record it anyway</label>
                                </div>
                            </div>
                        @enderror
                    </div>
                </div>

                {{-- 3 --}}
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>3. Receipt</h2><p>A photo or PDF. Photos are resized and lose their location data.</p></div></div>
                    <div class="sm-panel-body">
                        @if ($editing && $expense->files->isNotEmpty())
                            <div class="sm-photos" style="margin-bottom: 16px;">
                                @foreach ($expense->files as $f)
                                    <div style="border: 1px solid var(--sm-border); border-radius: 12px; overflow: hidden;">
                                        @if ($f->isImage())<img src="{{ route('expenses.file', [$f, 'thumb' => 1]) }}" alt="" style="width: 100%; aspect-ratio: 4/3; object-fit: cover; display: block;">@else<div class="sm-ev-thumb" style="aspect-ratio: 4/3;">PDF</div>@endif
                                        <label class="sm-check" style="padding: 8px 12px; font-size: 12px;"><input type="checkbox" name="remove_files[]" value="{{ $f->id }}"> Remove</label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <input type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,image/*,application/pdf" class="sm-input @error('files') sm-input-error @enderror @error('files.*') sm-input-error @enderror" style="height: auto; padding: 9px 12px;">
                        @error('files') <p class="sm-error">{{ $message }}</p> @enderror
                        @error('files.*') <p class="sm-error">{{ $message }}</p> @enderror
                        <p class="sm-hint">Up to {{ $maxFiles }} files of {{ config('finance.max_file_mb') }} MB each.</p>
                    </div>
                </div>

                {{-- 4 --}}
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>4. What It Is For</h2><p>Optional. This is what ties spending to classes, learning areas and fees in the reports.</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-form-grid">
                            <div class="sm-field"><label for="school_class_id" class="sm-label">Grade</label>
                                <select id="school_class_id" name="school_class_id" class="sm-input"><option value="">Whole school</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) old('school_class_id', $expense->school_class_id) === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                            <div class="sm-field"><label for="subject_id" class="sm-label">Learning area</label>
                                <select id="subject_id" name="subject_id" class="sm-input"><option value="">None</option>@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((int) old('subject_id', $expense->subject_id) === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                            <div class="sm-field"><label for="fee_item_id" class="sm-label">Fee it relates to</label>
                                <select id="fee_item_id" name="fee_item_id" class="sm-input"><option value="">None</option>@foreach ($feeItems as $fi)<option value="{{ $fi->id }}" @selected((int) old('fee_item_id', $expense->fee_item_id) === $fi->id)>{{ $fi->name }}</option>@endforeach</select></div>
                            <div class="sm-field"><label for="teacher_id" class="sm-label">Staff member (reimbursement or advance)</label>
                                <select id="teacher_id" name="teacher_id" class="sm-input"><option value="">None</option>@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected((int) old('teacher_id', $expense->teacher_id) === $t->id)>{{ $t->user?->name }}</option>@endforeach</select></div>
                            <div class="sm-field"><label for="remedial_group_id" class="sm-label">Support group</label>
                                <select id="remedial_group_id" name="remedial_group_id" class="sm-input"><option value="">None</option>@foreach ($groups as $g)<option value="{{ $g->id }}" @selected((int) old('remedial_group_id', $expense->remedial_group_id) === $g->id)>{{ $g->name }}</option>@endforeach</select></div>
                            <div class="sm-field sm-field-wide"><label for="income_id" class="sm-label">Paid from a restricted fund</label>
                                <select id="income_id" name="income_id" class="sm-input @error('income_id') sm-input-error @enderror"><option value="">Not from a restricted fund</option>@foreach ($funds as $fund)<option value="{{ $fund['id'] }}" @selected((int) old('income_id', $expense->income_id) === $fund['id'])>{{ $fund['label'] }}: KES {{ number_format($fund['balance']) }} left</option>@endforeach</select>
                                @error('income_id') <p class="sm-error">{{ $message }}</p> @else <p class="sm-hint">For grants and donations given for a stated purpose. You cannot spend more than the fund holds.</p> @enderror</div>
                            <div class="sm-field sm-field-wide"><label for="notes" class="sm-label">Notes</label>
                                <textarea id="notes" name="notes" rows="2" maxlength="3000" class="sm-input">{{ old('notes', $expense->notes) }}</textarea></div>
                        </div>
                        @if ($expense->lesson_plan_id)<input type="hidden" name="lesson_plan_id" value="{{ $expense->lesson_plan_id }}">@endif
                    </div>
                </div>

                {{-- 5 --}}
                @unless ($editing)
                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>5. Payment</h2></div></div>
                        <div class="sm-panel-body">
                            <div class="sm-seg" style="margin-bottom: 14px;">
                                <label><input type="radio" name="pay_now" value="1" @checked($payNow)><span>Already paid</span></label>
                                <label><input type="radio" name="pay_now" value="0" @checked(! $payNow)><span>To be paid later</span></label>
                            </div>
                            @error('pay_now') <p class="sm-error">{{ $message }}</p> @enderror

                            <div id="paidBox" style="display: none;">
                                <div class="sm-form-grid">
                                    <div class="sm-field"><label for="method" class="sm-label">Paid by</label>
                                        <select id="method" name="method" class="sm-input @error('method') sm-input-error @enderror"><option value="">Choose</option>@foreach (\App\Support\Finance::METHODS as $k => $l)<option value="{{ $k }}" @selected(old('method') === $k)>{{ $l }}</option>@endforeach</select>
                                        @error('method') <p class="sm-error">{{ $message }}</p> @enderror</div>
                                    <div class="sm-field"><label for="paid_on" class="sm-label">Date paid</label>
                                        <input type="date" id="paid_on" name="paid_on" max="{{ today()->format('Y-m-d') }}" value="{{ old('paid_on', today()->format('Y-m-d')) }}" class="sm-input"></div>
                                    <div class="sm-field"><label for="reference" class="sm-label">Reference</label>
                                        <input type="text" id="reference" name="reference" maxlength="40" value="{{ old('reference') }}" placeholder="M-Pesa code or cheque no." class="sm-input @error('reference') sm-input-error @enderror">
                                        @error('reference') <p class="sm-error">{{ $message }}</p> @enderror</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endunless

                <div class="sm-panel">
                    <div class="sm-form-footer">
                        <a href="{{ $editing ? route('expenses.show', $expense) : route('expenses.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                        <button type="submit" class="sm-btn">{{ $editing ? 'Save Changes' : 'Save Expense' }}</button>
                    </div>
                </div>
            </form>

        </div>
    </div>

    <script>
        (function () {
            var budgets = @json($budgets), year = {{ $budgetYear }}, threshold = {{ $threshold }};
            var leader = {{ auth()->user()->hasAnyRole(['admin', 'headteacher']) ? 'true' : 'false' }};
            var cat = document.getElementById('expense_category_id'), date = document.getElementById('expense_date'), amount = document.getElementById('amount');
            var hint = document.getElementById('budgetHint'), approval = document.getElementById('approvalHint');

            function term(d) { var m = new Date(d).getMonth() + 1; return m <= 4 ? 1 : (m <= 8 ? 2 : 3); }
            function money(n) { return Math.round(n).toLocaleString('en-KE'); }

            function budgetHint() {
                hint.className = 'sm-hintbox'; hint.textContent = '';
                if (!cat.value || !date.value || new Date(date.value).getFullYear() !== year) return;
                var row = (budgets[cat.value] || {})[term(date.value)] || {}, b = row.budget || 0, u = row.used || 0, a = parseFloat(amount.value) || 0;
                if (b <= 0) { hint.textContent = 'No Term ' + term(date.value) + ' budget is set for this category.'; hint.className = 'sm-hintbox is-on'; return; }
                var after = Math.round((u + a) / b * 100);
                hint.textContent = 'Term ' + term(date.value) + ' budget: KES ' + money(u) + ' of ' + money(b) + ' used' + (a > 0 ? ', ' + after + '% after this expense.' : ' (' + Math.round(u / b * 100) + '%).');
                hint.className = 'sm-hintbox is-on' + (after >= 100 ? ' is-warn' : '');
            }

            function approvalHint() {
                var a = parseFloat(amount.value) || 0;
                approval.className = 'sm-hintbox is-warn';
                if (!leader && a > threshold) { approval.textContent = 'Above KES ' + money(threshold) + ': this needs the headteacher\'s approval before it can be paid.'; approval.className += ' is-on'; }
                else { approval.textContent = ''; }
            }

            document.addEventListener('lines:total', function (e) {
                if (!amount) return;
                if (e.detail.count > 0) { amount.value = e.detail.total.toFixed(2); amount.readOnly = true; } else { amount.readOnly = false; }
                budgetHint(); approvalHint();
            });
            [cat, date, amount].forEach(function (el) { if (el) el.addEventListener('input', function () { budgetHint(); approvalHint(); }); });
            budgetHint(); approvalHint();

            var paid = document.getElementById('paidBox');
            if (paid) {
                function toggle() { var on = document.querySelector('input[name="pay_now"]:checked'); paid.style.display = on && on.value === '1' ? '' : 'none'; }
                document.querySelectorAll('input[name="pay_now"]').forEach(function (r) { r.addEventListener('change', toggle); }); toggle();
            }
        })();
    </script>
</x-app-layout>
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">

        <div class="sm-header">
            <div><h1 class="sm-title">{{ $editing ? 'Edit ' . $employee->name : 'Add Employee' }}</h1><p class="sm-subtitle">Salary, statutory numbers, recurring allowances and tax details.</p></div>
            <a href="{{ $editing ? route('employees.show', $employee) : route('employees.index') }}" class="sm-btn sm-btn-outline">Back</a>
        </div>

        @include('fees._alerts')

        <form method="POST" action="{{ $editing ? route('employees.update', $employee) : route('employees.store') }}">
            @csrf @if ($editing) @method('PUT') @endif

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>1. Who</h2><p>ID numbers, the KRA PIN, NSSF and SHA numbers and bank account are stored encrypted</p></div></div>
                <div class="sm-panel-body"><div class="sm-form-grid">
                    <div class="sm-field sm-field-half"><label class="sm-label">Full name <span>*</span></label><input type="text" name="name" required maxlength="150" value="{{ old('name', $employee->name) }}" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Staff number</label><input type="text" name="staff_no" maxlength="30" value="{{ old('staff_no', $employee->staff_no) }}" class="sm-input @error('staff_no') sm-input-error @enderror">@error('staff_no') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">National ID</label><input type="text" name="national_id" maxlength="20" value="{{ old('national_id', $employee->national_id) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">KRA PIN</label><input type="text" name="kra_pin" maxlength="11" value="{{ old('kra_pin', $employee->kra_pin) }}" placeholder="A123456789B" class="sm-input @error('kra_pin') sm-input-error @enderror">@error('kra_pin') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">NSSF number</label><input type="text" name="nssf_no" maxlength="30" value="{{ old('nssf_no', $employee->nssf_no) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">SHA (SHIF) number</label><input type="text" name="sha_no" maxlength="30" value="{{ old('sha_no', $employee->sha_no) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Email</label><input type="email" name="email" maxlength="150" value="{{ old('email', $employee->email) }}" class="sm-input @error('email') sm-input-error @enderror">@error('email') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Phone</label><input type="text" name="phone" maxlength="30" value="{{ old('phone', $employee->phone) }}" class="sm-input"></div>
                </div></div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>2. The Job</h2></div></div>
                <div class="sm-panel-body"><div class="sm-form-grid">
                    <div class="sm-field"><label class="sm-label">Job title</label><input type="text" name="job_title" maxlength="100" value="{{ old('job_title', $employee->job_title) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Department</label><input type="text" name="department" maxlength="100" value="{{ old('department', $employee->department) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Employment</label><select name="employment_type" class="sm-input">@foreach (['permanent' => 'Permanent', 'contract' => 'Contract', 'part_time' => 'Part time'] as $k => $l)<option value="{{ $k }}" @selected(old('employment_type', $employee->employment_type) === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Start date</label><input type="date" name="start_date" value="{{ old('start_date', $employee->start_date?->format('Y-m-d')) }}" class="sm-input"><p class="sm-hint">Pay is pro-rated by days in the first month.</p></div>
                    <div class="sm-field"><label class="sm-label">Last day (if leaving)</label><input type="date" name="end_date" value="{{ old('end_date', $employee->end_date?->format('Y-m-d')) }}" class="sm-input @error('end_date') sm-input-error @enderror">@error('end_date') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Linked teacher record</label><select name="teacher_id" class="sm-input"><option value="">None</option>@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected((int) old('teacher_id', $employee->teacher_id) === $t->id)>{{ $t->user?->name }}</option>@endforeach</select></div>
                    <div class="sm-field sm-field-half"><label class="sm-label">Login (so they can see their own payslips)</label><select name="user_id" class="sm-input @error('user_id') sm-input-error @enderror"><option value="">No login</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected((int) old('user_id', $employee->user_id) === $u->id)>{{ $u->name }} ({{ $u->email }})</option>@endforeach</select>@error('user_id') <p class="sm-error">{{ $message }}</p> @enderror</div>
                </div></div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>3. Pay</h2></div></div>
                <div class="sm-panel-body"><div class="sm-form-grid">
                    <div class="sm-field"><label class="sm-label">Basic salary a month (KES) <span>*</span></label><input type="number" name="basic_salary" required min="0" step="0.01" value="{{ old('basic_salary', $employee->basic_salary) }}" class="sm-input sm-amount-big @error('basic_salary') sm-input-error @enderror">@error('basic_salary') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Paid by</label><select name="pay_method" class="sm-input">@foreach ($methods as $k => $l)<option value="{{ $k }}" @selected(old('pay_method', $employee->pay_method) === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Bank</label><input type="text" name="bank_name" maxlength="80" value="{{ old('bank_name', $employee->bank_name) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Account number</label><input type="text" name="bank_account" maxlength="40" value="{{ old('bank_account', $employee->bank_account) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">M-Pesa phone</label><input type="text" name="mpesa_phone" maxlength="30" value="{{ old('mpesa_phone', $employee->mpesa_phone) }}" class="sm-input"></div>
                </div></div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>4. Recurring Allowances and Deductions</h2><p>Added to every payslip. Allowances are pro-rated for part months. Leave the amount empty to not apply an item.</p></div></div>
                <div class="sm-panel-body">
                    @foreach ($items as $item)
                        <div style="display: grid; grid-template-columns: 1fr 180px; gap: 12px; align-items: center; margin-bottom: 8px;">
                            <div><strong>{{ $item->name }}</strong> <span class="sm-badge {{ $item->type === 'earning' ? 'sm-badge-graduated' : 'sm-badge-transferred' }}">{{ $item->type === 'earning' ? ($item->taxable ? 'Taxable allowance' : 'Reimbursement, not taxed') : 'Deduction' . ($item->remit_to ? ' to ' . $item->remit_to : '') }}</span></div>
                            <input type="number" name="items[{{ $item->id }}]" min="0" step="0.01" value="{{ old('items.' . $item->id, $applied[$item->id] ?? '') }}" placeholder="KES a month" class="sm-input">
                        </div>
                    @endforeach
                    <p class="sm-hint">Add or rename items under Payroll, Pay Items.</p>
                </div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>5. Tax Details</h2><p>Only fill these in when the employee has declared them. Limits come from the statutory rates.</p></div></div>
                <div class="sm-panel-body"><div class="sm-form-grid">
                    <div class="sm-field"><label class="sm-label">Pension contribution a month (KES)</label><input type="number" name="pension" min="0" step="0.01" value="{{ old('pension', $employee->pension ?: '') }}" class="sm-input"><p class="sm-hint">Deducted from pay, and reduces taxable pay up to the limit.</p></div>
                    <div class="sm-field"><label class="sm-label">Insurance premium paid a month (KES)</label><input type="number" name="insurance_premium" min="0" step="0.01" value="{{ old('insurance_premium', $employee->insurance_premium ?: '') }}" class="sm-input"><p class="sm-hint">For insurance relief: 15% of the premium, up to the cap.</p></div>
                    <div class="sm-field"><label class="sm-label">Mortgage interest a month (KES)</label><input type="number" name="mortgage_interest" min="0" step="0.01" value="{{ old('mortgage_interest', $employee->mortgage_interest ?: '') }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Post-retirement medical fund a month (KES)</label><input type="number" name="prmf" min="0" step="0.01" value="{{ old('prmf', $employee->prmf ?: '') }}" class="sm-input"></div>
                    <div class="sm-field sm-field-wide"><label class="sm-check"><input type="checkbox" name="disability_exempt" value="1" @checked(old('disability_exempt', $employee->disability_exempt))> Registered person with a disability (a part of pay is exempt from tax). Keep the certificate on file.</label></div>
                    <div class="sm-field sm-field-wide"><label class="sm-label">Notes</label><textarea name="notes" rows="2" maxlength="2000" class="sm-input">{{ old('notes', $employee->notes) }}</textarea></div>
                </div></div>
            </div>

            <div class="sm-panel"><div class="sm-form-footer"><a href="{{ $editing ? route('employees.show', $employee) : route('employees.index') }}" class="sm-btn sm-btn-outline">Cancel</a><button type="submit" class="sm-btn">{{ $editing ? 'Save Changes' : 'Add Employee' }}</button></div></div>
        </form>
    </div></div>
</x-app-layout>
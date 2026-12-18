<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Pay Items</h1><p class="sm-subtitle">Allowances and deductions you can attach to an employee. A taxable earning counts towards gross pay. A reimbursement does not.</p></div></div>

        @include('payroll._nav')
        @include('fees._alerts')

        <form method="POST" action="{{ route('payroll.items.store') }}" class="sm-panel">
            @csrf
            <div class="sm-panel-head"><div><h2>Add a Pay Item</h2></div></div>
            <div class="sm-panel-body"><div class="sm-form-grid">
                <div class="sm-field sm-field-half"><label class="sm-label">Name</label><input type="text" name="name" required maxlength="100" value="{{ old('name') }}" class="sm-input @error('name') sm-input-error @enderror">@error('name') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field"><label class="sm-label">Type</label><select name="type" class="sm-input"><option value="earning">Earning</option><option value="deduction">Deduction</option></select></div>
                <div class="sm-field"><label class="sm-label">Remit to (deductions only)</label><input type="text" name="remit_to" maxlength="100" placeholder="e.g. Staff Sacco" class="sm-input"></div>
                <div class="sm-field sm-field-wide"><label class="sm-check"><input type="checkbox" name="taxable" value="1" checked> Taxable (earnings only). Untick for an expense reimbursement.</label></div>
            </div></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Add Item</button></div>
        </form>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 700px;"><tbody>
            @foreach ($items as $i)
                <tr style="{{ $i->active ? '' : 'opacity: .55;' }}">
                    <td><details><summary class="sm-name" style="cursor: pointer; list-style: none;">{{ $i->name }} <span class="sm-badge {{ $i->type === 'earning' ? 'sm-badge-graduated' : 'sm-badge-transferred' }}">{{ $i->type === 'earning' ? ($i->taxable ? 'Taxable earning' : 'Reimbursement') : 'Deduction' . ($i->remit_to ? ' to ' . $i->remit_to : '') }}</span></summary>
                        <form method="POST" action="{{ route('payroll.items.update', $i) }}" style="margin-top: 10px; display: grid; grid-template-columns: 2fr 1fr 1.4fr auto auto; gap: 8px; align-items: center;">
                            @csrf @method('PUT')
                            <input type="text" name="name" value="{{ $i->name }}" required maxlength="100" class="sm-input">
                            <select name="type" class="sm-input"><option value="earning" @selected($i->type === 'earning')>Earning</option><option value="deduction" @selected($i->type === 'deduction')>Deduction</option></select>
                            <input type="text" name="remit_to" value="{{ $i->remit_to }}" maxlength="100" placeholder="Remit to" class="sm-input">
                            <label class="sm-check"><input type="checkbox" name="taxable" value="1" @checked($i->taxable)> Taxable</label>
                            <button type="submit" class="sm-btn sm-btn-sm">Save</button>
                        </form></details></td>
                    <td style="width: 150px;">{{ $i->links_count }} {{ $i->links_count === 1 ? 'employee' : 'employees' }}</td>
                    <td style="width: 110px;"><form method="POST" action="{{ route('payroll.items.toggle', $i) }}">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">{{ $i->active ? 'Switch Off' : 'Switch On' }}</button></form></td>
                </tr>
            @endforeach
        </tbody></table></div></div>
    </div></div>
</x-app-layout>
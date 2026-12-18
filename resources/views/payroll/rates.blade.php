@php $p = $current?->params; $pc = fn ($v) => rtrim(rtrim(number_format((float) $v * 100, 4, '.', ''), '0'), '.'); @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Statutory Rates</h1><p class="sm-subtitle">PAYE, NSSF, SHIF, Housing Levy and NITA. Each set applies from its start date. Payroll months before the first set cannot be run.</p></div></div>

        @include('payroll._nav')
        @include('fees._alerts')

        <div class="sm-alert"><div><strong>Statutory rates change.</strong> Before the first payroll of each year, and after every Finance Act or NSSF change, confirm these figures against the KRA, NSSF and SHA websites, then run <code>php artisan payroll:selftest --rates=YYYY-MM</code>. NSSF limits normally change each February.</div></div>

        @if ($current)
            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>In Force Now: {{ $current->name }}</h2><p>From {{ $current->effective_from->format('d M Y') }}. {{ $current->source_note }}</p></div></div>
                <div class="sm-panel-body"><div class="sm-steps-2" style="gap: 24px;">
                    <div>
                        <p class="sm-detail-label">PAYE bands (monthly)</p>
                        @php $from = 0; @endphp
                        @foreach ($p['paye']['bands'] as [$width, $rate])
                            <div class="sm-kv"><span>{{ $width === null ? 'Above ' . number_format($from) : number_format($from + 1) . ' to ' . number_format($from + $width) }}</span><span>{{ $pc($rate) }}%</span></div>
                            @php $from += (float) $width; @endphp
                        @endforeach
                        <div class="sm-kv"><span>Personal relief a month</span><span>{{ number_format($p['paye']['personal_relief']) }}</span></div>
                        <div class="sm-kv"><span>Insurance relief</span><span>{{ $pc($p['paye']['insurance_rate']) }}% up to {{ number_format($p['paye']['insurance_cap']) }}</span></div>
                    </div>
                    <div>
                        <div class="sm-kv"><span>NSSF (employee and employer each)</span><span>{{ $pc($p['nssf']['rate']) }}% of pay between 0 and {{ number_format($p['nssf']['uel']) }}</span></div>
                        <div class="sm-kv"><span>NSSF Tier I limit (lower earnings limit)</span><span>{{ number_format($p['nssf']['lel']) }}</span></div>
                        <div class="sm-kv"><span>SHIF</span><span>{{ $pc($p['shif']['rate']) }}% of gross, minimum {{ number_format($p['shif']['minimum']) }}</span></div>
                        <div class="sm-kv"><span>Housing Levy</span><span>{{ $pc($p['ahl']['employee_rate']) }}% employee, {{ $pc($p['ahl']['employer_rate']) }}% employer</span></div>
                        <div class="sm-kv"><span>NITA levy</span><span>KES {{ number_format($p['nita']['amount']) }} per employee a month</span></div>
                        <div class="sm-kv"><span>Pension (with NSSF) deduction limit</span><span>{{ number_format($p['allowances']['retirement_cap']) }} or {{ $pc($p['allowances']['retirement_pct']) }}% of pay</span></div>
                        <div class="sm-kv"><span>Mortgage interest / medical fund limits</span><span>{{ number_format($p['allowances']['mortgage_cap']) }} / {{ number_format($p['allowances']['prmf_cap']) }}</span></div>
                        <div class="sm-kv"><span>Disability exemption</span><span>{{ number_format($p['allowances']['disability_exempt']) }} a month</span></div>
                        <div class="sm-kv"><span>Due day of the next month</span><span>PAYE {{ $p['due_days']['paye'] }}, NSSF {{ $p['due_days']['nssf'] }}, SHIF {{ $p['due_days']['shif'] }}, levy {{ $p['due_days']['ahl'] }}, NITA {{ $p['due_days']['nita'] }}</span></div>
                    </div>
                </div></div>
            </div>
        @endif

        @if ($isAdmin && $current)
            <details class="sm-panel" {{ $errors->any() ? 'open' : '' }}>
                <summary class="sm-panel-summary">Add a new set of rates</summary>
                <form method="POST" action="{{ route('payroll.rates.store') }}" class="sm-inline-form" style="border-bottom: none;">
                    @csrf
                    <div class="sm-grid-2">
                        <div class="sm-field"><label class="sm-label">Name</label><input type="text" name="name" required maxlength="150" value="{{ old('name', 'Kenya statutory rates from ' . now()->format('M Y')) }}" class="sm-input"></div>
                        <div class="sm-field"><label class="sm-label">Applies from (first day of a month)</label><input type="date" name="effective_from" required value="{{ old('effective_from') }}" class="sm-input @error('effective_from') sm-input-error @enderror">@error('effective_from') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        <div class="sm-field sm-field-full"><label class="sm-label">Where these figures come from</label><input type="text" name="source_note" maxlength="300" value="{{ old('source_note') }}" placeholder="e.g. Finance Act 2027, NSSF circular of January 2027" class="sm-input"></div>
                    </div>
                    @error('bands') <p class="sm-error">{{ $message }}</p> @enderror
                    <p class="sm-detail-label" style="margin: 16px 0 6px;">PAYE bands: the width of each band in shillings a month, and its rate in %. The last band has no width.</p>
                    @foreach ($p['paye']['bands'] as $i => [$width, $rate])
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 6px;">
                            <input type="number" name="bands[{{ $i }}][width]" step="0.01" min="1" value="{{ old("bands.$i.width", $width) }}" placeholder="{{ $i === 4 ? 'No width' : 'Width' }}" class="sm-input">
                            <input type="number" name="bands[{{ $i }}][rate]" step="0.0001" min="0" max="100" required value="{{ old("bands.$i.rate", $pc($rate)) }}" class="sm-input" title="Rate %">
                        </div>
                    @endforeach
                    <div class="sm-grid-2" style="margin-top: 14px;">
                        @foreach ([
                            ['personal_relief', 'Personal relief a month', $p['paye']['personal_relief']], ['insurance_rate', 'Insurance relief rate %', $pc($p['paye']['insurance_rate'])],
                            ['insurance_cap', 'Insurance relief cap a month', $p['paye']['insurance_cap']], ['nssf_rate', 'NSSF rate %', $pc($p['nssf']['rate'])],
                            ['nssf_lel', 'NSSF lower earnings limit (Tier I)', $p['nssf']['lel']], ['nssf_uel', 'NSSF upper earnings limit', $p['nssf']['uel']],
                            ['shif_rate', 'SHIF rate %', $pc($p['shif']['rate'])], ['shif_min', 'SHIF minimum', $p['shif']['minimum']],
                            ['ahl_employee', 'Housing Levy, employee %', $pc($p['ahl']['employee_rate'])], ['ahl_employer', 'Housing Levy, employer %', $pc($p['ahl']['employer_rate'])],
                            ['nita', 'NITA levy a month', $p['nita']['amount']], ['retirement_cap', 'Pension deduction cap a month', $p['allowances']['retirement_cap']],
                            ['retirement_pct', 'Pension deduction cap, % of pay', $pc($p['allowances']['retirement_pct'])], ['mortgage_cap', 'Mortgage interest cap a month', $p['allowances']['mortgage_cap']],
                            ['prmf_cap', 'Medical fund cap a month', $p['allowances']['prmf_cap']], ['disability_exempt', 'Disability exemption a month', $p['allowances']['disability_exempt']],
                        ] as [$name, $label, $value])
                            <div class="sm-field"><label class="sm-label">{{ $label }}</label><input type="number" name="{{ $name }}" step="0.0001" min="0" required value="{{ old($name, $value) }}" class="sm-input @error($name) sm-input-error @enderror">@error($name) <p class="sm-error">{{ $message }}</p> @enderror</div>
                        @endforeach
                    </div>
                    <p class="sm-detail-label" style="margin: 16px 0 6px;">Day of the next month each is due (1 to 28)</p>
                    <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px;">
                        @foreach (['paye' => 'PAYE', 'nssf' => 'NSSF', 'shif' => 'SHIF', 'ahl' => 'Housing Levy', 'nita' => 'NITA'] as $k => $l)<div class="sm-field"><label class="sm-label">{{ $l }}</label><input type="number" name="due[{{ $k }}]" min="1" max="28" required value="{{ old("due.$k", $p['due_days'][$k]) }}" class="sm-input"></div>@endforeach
                    </div>
                    <div class="sm-inline-actions"><button type="submit" class="sm-btn">Save New Rates</button></div>
                </form>
            </details>
        @endif

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>History</h2></div></div><div class="sm-panel-body">
            @foreach ($sets as $s)<div class="sm-kv"><span>{{ $s->name }}<br><small>{{ $s->source_note }}</small></span><span>from {{ $s->effective_from->format('d M Y') }}</span></div>@endforeach
        </div></div>
    </div></div>
</x-app-layout>
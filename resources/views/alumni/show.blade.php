@php use App\Support\Money; @endphp
<x-app-layout>
    @php
        [$statusLabel, $statusBadge] = \App\Support\Alumni::STATUSES[$student->status];
        $lastClass = trim(($student->section?->schoolClass?->name ?? '') . ' ' . ($student->section?->name ?? ''));
        $sourceNote = match ($left['source']) {
            'recorded'  => 'Recorded',
            'promotion' => 'From the year-end promotion',
            default     => 'Estimated from the last change to this learner. Record the real date below.',
        };
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">{{ $student->full_name }}</h1>
                    <p class="sm-subtitle">
                        <span class="sm-badge {{ $statusBadge }}">{{ $statusLabel }}</span>
                        &nbsp;{{ $student->admission_no }} &middot; last class {{ $lastClass ?: 'unknown' }}
                    </p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('alumni.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                        All Alumni
                    </a>
                    @if ($canFees)
                        <a href="{{ route('fees.statement', $student) }}" class="sm-btn sm-btn-outline">Fee Statement</a>
                        @if ($fees['balance'] > 0)<a href="{{ route('payments.create', ['student_id' => $student->id]) }}" class="sm-btn">Record Payment</a>@endif
                    @endif
                    @if ($isAdmin)<a href="{{ route('students.edit', $student) }}" class="sm-btn sm-btn-outline">Edit Learner</a>@endif
                    <button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print Record</button>
                </div>
            </div>

            <div class="sm-doc-head" style="display: none;">
                <div><h2>{{ config('app.name') }}</h2><p>Leaving record</p></div>
            </div>

            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Final Balance (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($fees['balance'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Credit Held (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($fees['credit'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Left</p>
                    <p class="sm-stat-value">{{ $left['year'] ?: '-' }}</p>
                </div></div>
                @if ($academic)
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Terms With Results</p>
                        <p class="sm-stat-value">{{ $history->count() }}</p>
                    </div></div>
                @else
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Open Invoices</p>
                        <p class="sm-stat-value">{{ $fees['owing']->count() }}</p>
                    </div></div>
                @endif
            </div>

            <div class="sm-steps-2" style="margin-bottom: 24px;">

                {{-- Leaving details --}}
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Leaving Details</h2><p>{{ $sourceNote }}</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-kv"><span>Status</span><span>{{ $statusLabel }}</span></div>
                        <div class="sm-kv"><span>Date left</span><span>{{ $left['date']?->format('d M Y') ?? ($left['year'] ? 'During ' . $left['year'] : '-') }}</span></div>
                        <div class="sm-kv"><span>Last class</span><span>{{ $lastClass ?: '-' }}</span></div>
                        <div class="sm-kv"><span>Admission no</span><span>{{ $student->admission_no }}</span></div>
                        <div class="sm-kv"><span>Date of birth</span><span>{{ $student->date_of_birth?->format('d M Y') }}</span></div>
                        @if ($exit?->destination)<div class="sm-kv"><span>Went to</span><span>{{ $exit->destination }}</span></div>@endif
                        @if ($exit?->reason)<div class="sm-kv"><span>Reason</span><span>{{ $exit->reason }}</span></div>@endif
                        @if ($exit?->notes)<div class="sm-note" style="margin-top: 12px;">{{ $exit->notes }}</div>@endif
                        @if ($exit?->recorder)<p class="sm-hint" style="margin: 10px 0 0;">Recorded by {{ $exit->recorder->name }}, {{ $exit->updated_at->format('d M Y') }}.</p>@endif

                        @if ($canEdit)
                            <details class="no-print" style="margin-top: 16px;" {{ $errors->any() ? 'open' : '' }}>
                                <summary class="sm-panel-summary" style="padding: 0; background: none; color: var(--sm-primary);">{{ $exit ? 'Edit leaving details' : 'Record leaving details' }}</summary>
                                <form method="POST" action="{{ route('alumni.exit', $student) }}" style="margin-top: 14px;">
                                    @csrf @method('PUT')
                                    <div class="sm-field" style="margin-bottom: 12px;">
                                        <label for="left_on" class="sm-label">Date left</label>
                                        <input type="date" id="left_on" name="left_on" max="{{ today()->format('Y-m-d') }}" value="{{ old('left_on', $exit?->left_on?->format('Y-m-d')) }}" class="sm-input @error('left_on') sm-input-error @enderror">
                                        @error('left_on') <p class="sm-error">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="sm-field" style="margin-bottom: 12px;">
                                        <label for="destination" class="sm-label">Went to (school)</label>
                                        <input type="text" id="destination" name="destination" maxlength="150" value="{{ old('destination', $exit?->destination) }}" placeholder="e.g. Moi Girls High School" class="sm-input">
                                    </div>
                                    <div class="sm-field" style="margin-bottom: 12px;">
                                        <label for="reason" class="sm-label">Reason</label>
                                        <input type="text" id="reason" name="reason" maxlength="200" value="{{ old('reason', $exit?->reason) }}" placeholder="e.g. Family relocated" class="sm-input">
                                    </div>
                                    <div class="sm-field" style="margin-bottom: 14px;">
                                        <label for="notes" class="sm-label">Notes</label>
                                        <textarea id="notes" name="notes" rows="3" maxlength="2000" class="sm-input">{{ old('notes', $exit?->notes) }}</textarea>
                                    </div>
                                    <button type="submit" class="sm-btn">Save Details</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>

                {{-- Contacts --}}
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Guardian and Contacts</h2><p>Who to contact about the account</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-kv"><span>Guardian</span><span>{{ $student->guardian_name ?: '-' }}</span></div>
                        <div class="sm-kv"><span>Phone</span><span>{{ $student->guardian_phone ?: '-' }}</span></div>
                        @if ($student->address)<div class="sm-kv"><span>Address</span><span>{{ $student->address }}</span></div>@endif

                        @if ($student->guardians->isNotEmpty())
                            <p class="sm-detail-label" style="margin: 16px 0 4px;">Parent accounts</p>
                            @foreach ($student->guardians as $g)
                                <div class="sm-kv">
                                    <span>{{ $g->name }}<br><small>{{ ucfirst($g->pivot->relationship ?? 'guardian') }}</small></span>
                                    <span>{{ $g->email }}{{ $g->phone ? ' · ' . $g->phone : '' }}</span>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>

            </div>

            {{-- Fee position --}}
            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div class="sm-panel-head-row">
                        <div>
                            <h2>Final Fee Position</h2>
                            <p>
                                Billed KES {{ Money::format($fees['billed'], false) }} &middot; paid KES {{ Money::format($fees['paid'], false) }}
                                @if ($fees['last_payment']) &middot; last payment {{ $fees['last_payment']->paid_on->format('d M Y') }} @endif
                            </p>
                        </div>
                        @if ($canFees)<a href="{{ route('fees.statement', $student) }}" class="sm-btn sm-btn-sm sm-btn-light no-print">Fee Statement</a>@endif
                    </div>
                </div>

                @if ($fees['owing']->isEmpty())
                    <div class="sm-panel-body">
                        <p class="sm-meta" style="margin: 0;">
                            No unpaid invoices.
                            @if ($fees['credit'] > 0) KES {{ Money::format($fees['credit'], false) }} is held as credit and may need to be refunded. @endif
                        </p>
                    </div>
                @else
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 640px;">
                            <thead><tr><th>Invoice</th><th>Term</th><th>Due</th><th class="sm-num">Billed</th><th class="sm-num">Paid</th><th class="sm-num">Balance</th></tr></thead>
                            <tbody>
                                @foreach ($fees['owing'] as $row)
                                    @php $i = $row['invoice']; @endphp
                                    <tr>
                                        <td><strong>{{ $i->number }}</strong></td>
                                        <td>Term {{ $i->term }}, {{ $i->year }}</td>
                                        <td>{{ $i->due_date?->format('d M Y') ?? '-' }}</td>
                                        <td class="sm-num">{{ Money::format($i->total, false) }}</td>
                                        <td class="sm-num">{{ Money::format($i->paid, false) }}</td>
                                        <td class="sm-num sm-total">{{ Money::format($row['balance'], false) }}</td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td colspan="5" style="text-align: right;"><strong>Total owed</strong></td>
                                    <td class="sm-num sm-total"><strong>{{ Money::format($fees['balance']) }}</strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    @if ($left['balance_then'] !== null && round((float) $left['balance_then'], 2) !== $fees['balance'])
                        <div class="sm-footer"><p>Owed when the learner left: KES {{ Money::format($left['balance_then'], false) }}.</p></div>
                    @endif
                @endif
            </div>

            {{-- Report card history --}}
            @if ($academic)
                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>Report Card History</h2><p>Every term with results on record, newest first</p></div></div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 760px;">
                            <thead>
                                <tr>
                                    <th>Term</th><th>Class</th><th>Learning areas</th><th>Results</th><th style="min-width: 170px;">At expectations or better</th><th class="no-print"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($history as $h)
                                    <tr>
                                        <td><strong>Term {{ $h['term'] }}, {{ $h['year'] }}</strong></td>
                                        <td>{{ $h['class'] }}</td>
                                        <td>{{ $h['areas'] }}</td>
                                        <td>{{ $h['results'] }}</td>
                                        <td>
                                            <div class="sm-progress-label"><span>{{ $h['meeting'] }}%</span></div>
                                            <div class="sm-cover"><span style="width: {{ $h['meeting'] }}%"></span></div>
                                        </td>
                                        <td class="no-print">
                                            <a href="{{ route('reports.student', [$student, 'term' => $h['term'], 'year' => $h['year']]) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open Report Card</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6"><div class="sm-empty" style="padding: 28px;"><p>No assessment results are on record for this learner.</p></div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Learning history --}}
                @if ($timeline->isNotEmpty())
                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>Learning History</h2><p>Moves between classes recorded by year-end promotion</p></div></div>
                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 560px;">
                                <thead><tr><th>Year</th><th>From</th><th>Result</th></tr></thead>
                                <tbody>
                                    @foreach ($timeline as $t)
                                        <tr><td><strong>{{ $t['year'] }}</strong></td><td>{{ $t['from'] }}</td><td>{{ $t['to'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            @endif

        </div>
    </div>
</x-app-layout>
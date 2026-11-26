@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">New Invoice</h1>
                    <p class="sm-subtitle">For a learner who joined late or missed bulk generation. The invoice is built from their grade's fee structure.</p>
                </div>
                <a href="{{ route('invoices.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Invoices
                </a>
            </div>

            @include('fees._alerts')

            @if (! $student)

                @include('fees._picker', [
                    'action'   => route('invoices.create'),
                    'keep'     => [],
                    'search'   => $search,
                    'students' => $students,
                    'balances' => $balances,
                ])

            @else

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>{{ $student->full_name }}</h2>
                            <p>
                                {{ $student->admission_no }} &middot;
                                {{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}
                            </p>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('invoices.create') }}" class="sm-panel-body" style="padding-bottom: 8px;">
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <div class="sm-filters" style="grid-template-columns: 1fr 1fr auto; padding: 0;">
                            <select name="term" class="sm-input">
                                @foreach ([1, 2, 3] as $t)
                                    <option value="{{ $t }}" @selected($term === $t)>Term {{ $t }}</option>
                                @endforeach
                            </select>
                            <input type="number" name="year" value="{{ $year }}" min="2020" max="2100" class="sm-input">
                            <button type="submit" class="sm-btn sm-btn-outline">Check</button>
                        </div>
                    </form>

                    <div class="sm-panel-body">
                        @if (! $structure)
                            <div class="sm-note">
                                There is no fee structure for {{ $student->section?->schoolClass?->name }}
                                in Term {{ $term }}, {{ $year }}.
                                <a href="{{ route('fee-structures.create') }}" style="color: var(--sm-primary); font-weight: 700;">Create one</a> first.
                            </div>
                        @elseif ($existing)
                            <div class="sm-note">
                                This learner already has invoice <strong>{{ $existing->number }}</strong> for this term.
                                <a href="{{ route('invoices.show', $existing) }}" style="color: var(--sm-primary); font-weight: 700;">Open it</a>.
                            </div>
                        @else
                            <table class="sm-doc-table">
                                <thead>
                                    <tr>
                                        <th>Fee item</th>
                                        <th class="sm-num">Amount (KES)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($structure->items->where('is_optional', false) as $line)
                                        <tr>
                                            <td>{{ $line->feeItem?->name }}</td>
                                            <td class="sm-num">{{ Money::format($line->amount, false) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            <div class="sm-totals">
                                <div class="sm-grand">
                                    <span>Total</span>
                                    <span>{{ Money::format($structure->compulsory_total) }}</span>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('invoices.store') }}" style="margin-top: 20px; text-align: right;">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $student->id }}">
                                <input type="hidden" name="term" value="{{ $term }}">
                                <input type="hidden" name="year" value="{{ $year }}">
                                <a href="{{ route('invoices.create') }}" class="sm-btn sm-btn-outline">Choose another learner</a>
                                <button type="submit" class="sm-btn">Create Invoice</button>
                            </form>
                        @endif
                    </div>
                </div>

            @endif

        </div>
    </div>
</x-app-layout>
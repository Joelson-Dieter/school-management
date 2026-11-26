@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Fee Statement</h1>
                    <p class="sm-subtitle">{{ $student->full_name }} &middot; {{ $student->admission_no }}</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ url()->previous() }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </a>
                    @if ($balance > 0)
                        <a href="{{ route('payments.create', ['student_id' => $student->id]) }}" class="sm-btn">Record Payment</a>
                    @endif
                    <button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print</button>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-doc">
                <div class="sm-doc-head">
                    <div>
                        <h2>{{ config('app.name', 'School Management') }}</h2>
                        <p>Fee Statement</p>
                    </div>
                    <div class="sm-doc-title">
                        <h2 style="font-size: 16px;">As at {{ now()->format('d M Y') }}</h2>
                    </div>
                </div>

                <div class="sm-doc-body">
                    <div class="sm-doc-meta">
                        <div>
                            <p class="sm-detail-label">Learner</p>
                            <p class="sm-detail-value">{{ $student->full_name }}</p>
                            <p class="sm-meta">{{ $student->admission_no }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Grade</p>
                            <p class="sm-detail-value">{{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Guardian</p>
                            <p class="sm-detail-value">{{ $student->guardian_name }}</p>
                            <p class="sm-meta">{{ $student->guardian_phone }}</p>
                        </div>
                    </div>

                    <table class="sm-doc-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Reference</th>
                                <th>Description</th>
                                <th class="sm-num">Charges</th>
                                <th class="sm-num">Payments</th>
                                <th class="sm-num">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <td>{{ $row['date']->format('d M Y') }}</td>
                                    <td>
                                        <a href="{{ $row['url'] }}" class="no-print-link" style="color: var(--sm-primary); font-weight: 600;">{{ $row['reference'] }}</a>
                                    </td>
                                    <td>{{ $row['description'] }}</td>
                                    <td class="sm-num">{{ $row['debit'] > 0 ? Money::format($row['debit'], false) : '' }}</td>
                                    <td class="sm-num">{{ $row['credit'] > 0 ? Money::format($row['credit'], false) : '' }}</td>
                                    <td class="sm-num">{{ Money::format($row['balance'], false) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="sm-meta">No invoices or payments yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="sm-totals">
                        <div><span>Total charges</span><span>{{ Money::format($billed) }}</span></div>
                        <div><span>Total payments</span><span>{{ Money::format($paid) }}</span></div>
                        <div class="sm-grand">
                            <span>{{ $balance > 0 ? 'Balance due' : 'Balance' }}</span>
                            <span>{{ Money::format($balance) }}</span>
                        </div>
                    </div>

                    @if ($voided > 0)
                        <p class="sm-meta no-print" style="margin-top: 16px;">
                            {{ $voided }} voided {{ $voided === 1 ? 'payment is' : 'payments are' }} not counted above.
                        </p>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
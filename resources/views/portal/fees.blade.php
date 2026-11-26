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
                    <a href="{{ route('dashboard') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Dashboard
                    </a>
                    <button type="button" class="sm-btn" onclick="window.print()">Print</button>
                </div>
            </div>

            @include('portal._switcher', ['routeName' => 'portal.fees'])

            <div class="sm-stats no-print" style="grid-template-columns: repeat(3, 1fr);">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Total Charges (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($billed, false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Total Paid (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($paid, false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Balance (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format(max(0, $balance), false) }}</p>
                </div></div>
            </div>
            @if ($balance > 0)
                @include('fees._mpesa_how', ['student' => $student])
            @endif
            @if ($outstanding->isNotEmpty())
                <div class="sm-panel no-print">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Outstanding Invoices</h2>
                            <p>To pay, please contact the school bursar. Payments appear here once they are recorded.</p>
                        </div>
                    </div>
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 640px;">
                            <thead>
                                <tr>
                                    <th>Invoice</th>
                                    <th>Period</th>
                                    <th>Due</th>
                                    <th class="sm-num">Total</th>
                                    <th class="sm-num">Paid</th>
                                    <th class="sm-num">Balance</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($outstanding as $invoice)
                                    @php [$label, $badge] = $invoice->statusMeta(); @endphp
                                    <tr>
                                        <td><strong>{{ $invoice->number }}</strong></td>
                                        <td>Term {{ $invoice->term }}, {{ $invoice->year }}</td>
                                        <td>{{ $invoice->due_date?->format('d M Y') ?? '-' }}</td>
                                        <td class="sm-num">{{ Money::format($invoice->total, false) }}</td>
                                        <td class="sm-num">{{ Money::format($invoice->paid, false) }}</td>
                                        <td class="sm-num sm-total">{{ Money::format($invoice->balance, false) }}</td>
                                        <td><span class="sm-badge {{ $badge }}">{{ $label }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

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
                            <p class="sm-detail-label">Balance due</p>
                            <p class="sm-detail-value">{{ Money::format(max(0, $balance)) }}</p>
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
                                    <td>{{ $row['reference'] }}</td>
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
                        <div class="sm-grand"><span>Balance</span><span>{{ Money::format($balance) }}</span></div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
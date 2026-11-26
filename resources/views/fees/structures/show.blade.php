@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $structure->schoolClass?->name }} Fees</h1>
                    <p class="sm-subtitle">
                        {{ $structure->label }}
                        @if ($structure->due_date)
                            &middot; Due {{ $structure->due_date->format('d M Y') }}
                        @endif
                    </p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('fee-structures.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </a>
                    <a href="{{ route('fee-structures.create', ['copy' => $structure->id]) }}" class="sm-btn sm-btn-outline">Copy</a>
                    <a href="{{ route('fee-structures.edit', $structure) }}" class="sm-btn">Edit</a>
                    <form method="POST" action="{{ route('fee-structures.destroy', $structure) }}"
                          onsubmit="return confirm('Delete this fee structure? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sm-btn sm-btn-outline">Delete</button>
                    </form>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Per Learner (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($structure->compulsory_total, false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Invoices Issued</p>
                    <p class="sm-stat-value">{{ (int) $totals->invoices }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Billed (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($totals->billed, false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Collected (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($totals->collected, false) }}</p>
                </div></div>
            </div>

            <div class="sm-grid-split">

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Fee Items</h2>
                            <p>What each learner in {{ $structure->schoolClass?->name }} is charged</p>
                        </div>
                    </div>
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 420px;">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Type</th>
                                    <th class="sm-num">Amount (KES)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($structure->items as $line)
                                    <tr>
                                        <td><strong>{{ $line->feeItem?->name }}</strong></td>
                                        <td>
                                            <span class="sm-badge {{ $line->is_optional ? 'sm-badge-transferred' : 'sm-badge-active' }}">
                                                {{ $line->is_optional ? 'Optional' : 'Compulsory' }}
                                            </span>
                                        </td>
                                        <td class="sm-num">{{ Money::format($line->amount, false) }}</td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td colspan="2" class="sm-total">Total compulsory</td>
                                    <td class="sm-num sm-total">{{ Money::format($structure->compulsory_total, false) }}</td>
                                </tr>
                                @if ($structure->optional_total > 0)
                                    <tr>
                                        <td colspan="2" class="sm-meta">Optional items, if all taken</td>
                                        <td class="sm-num sm-meta">{{ Money::format($structure->optional_total, false) }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    @if ($structure->notes)
                        <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);">
                            <p class="sm-detail-label">Notes</p>
                            <p class="sm-detail-value">{{ $structure->notes }}</p>
                        </div>
                    @endif
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Generate Invoices</h2>
                            <p>Creates an invoice for each learner who has none yet</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-dist" style="margin-bottom: 18px;">
                            <div class="sm-dist-item">
                                <strong>{{ $students->count() }}</strong>
                                <span>Active learners</span>
                            </div>
                            <div class="sm-dist-item">
                                <strong>{{ $pending->count() }}</strong>
                                <span>Without an invoice</span>
                            </div>
                        </div>

                        @if ($pending->isEmpty())
                            <p class="sm-meta" style="margin: 0;">
                                @if ($students->isEmpty())
                                    There are no active learners in this grade yet.
                                @else
                                    Every active learner already has an invoice for this term.
                                @endif
                            </p>
                        @else
                            <form method="POST" action="{{ route('fee-structures.generate', $structure) }}"
                                  onsubmit="return confirm('Generate invoices for the selected learners?')">
                                @csrf

                                <div class="sm-field" style="margin-bottom: 16px;">
                                    <label for="section_id" class="sm-label">Section</label>
                                    <select id="section_id" name="section_id" class="sm-input">
                                        <option value="">Whole grade ({{ $pending->count() }} learners)</option>
                                        @foreach ($structure->schoolClass->sections as $section)
                                            <option value="{{ $section->id }}">
                                                {{ $section->name }} only ({{ $pending->where('section_id', $section->id)->count() }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <button type="submit" class="sm-btn" style="width: 100%;">Generate Invoices</button>
                            </form>

                            <p class="sm-hint" style="margin-top: 12px;">
                                Optional items are not included. Add them to an individual invoice afterwards.
                            </p>
                        @endif

                        @if ((int) $totals->invoices > 0)
                            <a href="{{ route('invoices.index', ['school_class_id' => $structure->school_class_id, 'term' => $structure->term, 'year' => $structure->year]) }}"
                               class="sm-btn sm-btn-outline" style="width: 100%; margin-top: 14px;">View Invoices</a>
                        @endif
                    </div>
                </div>

            </div>

        </div>
    </div>
</x-app-layout>
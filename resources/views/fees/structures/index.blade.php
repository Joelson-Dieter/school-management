@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Fee Structures</h1>
                    <p class="sm-subtitle">What each grade pays every term. Create a structure, then generate invoices from it.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('fee-items.index') }}" class="sm-btn sm-btn-outline">Fee Items</a>
                    <a href="{{ route('fee-structures.create') }}" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        New Fee Structure
                    </a>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Structures</p>
                    <p class="sm-stat-value">{{ number_format($stats['structures']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Invoices Issued</p>
                    <p class="sm-stat-value">{{ number_format($stats['invoices']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Billed (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['billed'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Collected (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['collected'], false) }}</p>
                </div></div>
            </div>

            <form method="GET" action="{{ route('fee-structures.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1fr 1fr auto;">
                    <select name="year" class="sm-input">
                        <option value="">All years</option>
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected((int) request('year') === (int) $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                    <select name="term" class="sm-input">
                        <option value="">All terms</option>
                        @foreach ([1, 2, 3] as $t)
                            <option value="{{ $t }}" @selected((int) request('term') === $t)>Term {{ $t }}</option>
                        @endforeach
                    </select>
                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['year', 'term']))
                            <a href="{{ route('fee-structures.index') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 980px;">
                        <thead>
                            <tr>
                                <th>Grade</th>
                                <th>Period</th>
                                <th class="sm-num">Compulsory (KES)</th>
                                <th>Optional</th>
                                <th>Invoices</th>
                                <th>Collected</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($structures as $s)
                                @php
                                    $billed = (float) $s->billed;
                                    $rate = $billed > 0 ? (int) round(((float) $s->collected) / $billed * 100) : 0;
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('fee-structures.show', $s) }}" class="sm-name" style="text-decoration: none;">
                                            {{ $s->schoolClass?->name }}
                                        </a>
                                    </td>
                                    <td>{{ $s->label }}
                                        @if ($s->due_date)
                                            <div class="sm-meta">Due {{ $s->due_date->format('d M Y') }}</div>
                                        @endif
                                    </td>
                                    <td class="sm-num sm-total">{{ Money::format($s->compulsory_total, false) }}</td>
                                    <td>
                                        @php $optionalCount = $s->items->where('is_optional', true)->count(); @endphp
                                        {{ $optionalCount ? $optionalCount . ' ' . ($optionalCount === 1 ? 'item' : 'items') : '-' }}
                                    </td>
                                    <td>{{ $s->invoices_count }}</td>
                                    <td style="min-width: 150px;">
                                        @if ($s->invoices_count)
                                            <div class="sm-progress-label"><span>{{ $rate }}%</span><span>{{ Money::format($s->collected, false) }}</span></div>
                                            <div class="sm-progress"><span style="width: {{ $rate }}%"></span></div>
                                        @else
                                            <span class="sm-meta">No invoices yet</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="sm-actions">
                                            <a href="{{ route('fee-structures.show', $s) }}" class="sm-btn sm-btn-sm">Open</a>
                                            <a href="{{ route('fee-structures.create', ['copy' => $s->id]) }}"
                                               class="sm-btn sm-btn-sm sm-btn-outline">Copy</a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <div class="sm-empty">
                                            <h3>No fee structures yet</h3>
                                            <p>Create one for a grade and term, then generate invoices for its learners.</p>
                                            <a href="{{ route('fee-structures.create') }}" class="sm-btn">New Fee Structure</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
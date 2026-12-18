@php
    use App\Support\Money;

    $categories = $categories ?? collect();
    $locations = $locations ?? collect();

    $conditions = config('assets.conditions', []);
    $statuses = config('assets.statuses', []);

    $conditions = is_array($conditions) ? $conditions : [];
    $statuses = is_array($statuses) ? $statuses : [];

    $sum = $sum ?? [];
    $sum['count'] = $sum['count'] ?? 0;
    $sum['cost'] = $sum['cost'] ?? 0;
    $sum['nbv'] = $sum['nbv'] ?? 0;

    $s = $s ?? [];
    $s['poor'] = $s['poor'] ?? 0;
    $s['disposals'] = $s['disposals'] ?? 0;

    $values = $values ?? [];
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Asset Register</h1>
                    <p class="sm-subtitle">
                        Furniture, computers and equipment, where they are, and what condition they are in.
                    </p>
                </div>

                <div class="sm-header-actions no-print">
                    <a href="{{ route('assets.export') }}" class="sm-btn sm-btn-outline">Export CSV</a>

                    <a href="{{ route('assets.labels', request()->only(['location', 'category'])) }}"
                       target="_blank" class="sm-btn sm-btn-outline">
                        Print Labels
                    </a>

                    <button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">
                        Print
                    </button>

                    @if ($canManage)
                        <a href="{{ route('assets.create') }}" class="sm-btn">Add an Asset</a>
                    @endif
                </div>
            </div>

            @include('assets._nav')
            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Items</p>
                        <p class="sm-stat-value">{{ number_format($sum['count']) }}</p>
                    </div>
                </div>

                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Cost (KES)</p>
                        <p class="sm-stat-value" style="font-size: 22px;">
                            {{ Money::format($sum['cost'], false) }}
                        </p>
                    </div>
                </div>

                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Net Book Value (KES)</p>
                        <p class="sm-stat-value" style="font-size: 22px;">
                            {{ Money::format($sum['nbv'], false) }}
                        </p>
                    </div>
                </div>

                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Poor or Broken</p>
                        <p class="sm-stat-value">{{ $s['poor'] }}</p>
                    </div>
                </div>
            </div>

            @if ($s['disposals'] > 0)
                <div class="sm-alert">
                    <div>
                        {{ $s['disposals'] }}
                        {{ $s['disposals'] === 1 ? 'disposal is' : 'disposals are' }}
                        waiting for approval.

                        <a href="{{ route('assets.index', ['status' => 'disposal_requested']) }}">
                            See them
                        </a>.
                    </div>
                </div>
            @endif

            <form method="GET" action="{{ route('assets.index') }}" class="sm-panel no-print">

                <div class="sm-filters" style="grid-template-columns: 1.6fr 1.2fr 1.2fr 1fr 1fr auto;">

                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="Tag, name, serial, make..."
                           class="sm-input">

                    <select name="category" class="sm-input">
                        <option value="">All categories</option>

                        @foreach (($categories ?? []) as $c)
                            <option value="{{ $c->id }}"
                                @selected((int) request('category') === (int) $c->id)>
                                {{ $c->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="location" class="sm-input">
                        <option value="">All locations</option>

                        @foreach (($locations ?? []) as $l)
                            <option value="{{ $l->id }}"
                                @selected((int) request('location') === (int) $l->id)>
                                {{ $l->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="rating" class="sm-input">
                        <option value="">Any condition</option>

                        @foreach ($conditions as $k => $condition)
                            <option value="{{ $k }}"
                                @selected(request('rating') === $k)>
                                {{ $condition[0] ?? $k }}
                            </option>
                        @endforeach
                    </select>

                    <select name="status" class="sm-input">
                        <option value="">Current</option>

                        @foreach ($statuses as $k => $label)
                            <option value="{{ $k }}"
                                @selected(request('status') === $k)>
                                {{ $label }}
                            </option>
                        @endforeach

                        <option value="all" @selected(request('status') === 'all')>
                            Everything
                        </option>
                    </select>

                    <button type="submit" class="sm-btn">Filter</button>
                </div>

                <div style="padding: 0 24px 14px; display: flex; gap: 18px;">
                    <label class="sm-check">
                        <input type="checkbox"
                               name="warranty"
                               value="1"
                               @checked(request()->boolean('warranty'))>
                        Warranty ending soon
                    </label>

                    <label class="sm-check">
                        <input type="checkbox"
                               name="nolocation"
                               value="1"
                               @checked(request()->boolean('nolocation'))>
                        No location
                    </label>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">

                    <table class="sm-table" style="min-width: 960px;">

                        <thead>
                            <tr>
                                <th>Tag</th>
                                <th>Asset</th>
                                <th>Location</th>
                                <th class="sm-num">Qty</th>
                                <th>Condition</th>
                                <th class="sm-num">Cost (KES)</th>
                                <th class="sm-num">Net value (KES)</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse ($assets as $a)

                                @php
                                    [$cl, $cb] = $a->conditionMeta();

                                    $v = $values[$a->id] ?? [
                                        'cost' => 0,
                                        'nbv' => 0,
                                    ];
                                @endphp

                                <tr style="{{ $a->status === 'disposed' ? 'opacity: .5;' : '' }}">

                                    <td>
                                        <a href="{{ route('assets.show', $a) }}"
                                           class="sm-name"
                                           style="text-decoration: none;">
                                            {{ $a->tag }}
                                        </a>
                                    </td>

                                    <td>
                                        <strong>{{ $a->name }}</strong>

                                        <div class="sm-meta">
                                            {{ $a->category?->name }}
                                            {{ $a->serial ? ' · ' . $a->serial : '' }}
                                        </div>
                                    </td>

                                    <td>
                                        {{ $a->location?->name ?? '-' }}

                                        <div class="sm-meta">
                                            {{ $a->custodian?->name ?? $a->custodian_note }}
                                        </div>
                                    </td>

                                    <td class="sm-num">{{ $a->quantity }}</td>

                                    <td>
                                        <span class="sm-badge {{ $cb }}">
                                            {{ $cl }}
                                        </span>

                                        @if ($a->status !== 'in_use')
                                            <div class="sm-meta">
                                                {{ $a->statusLabel() }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="sm-num">
                                        {{ Money::format($v['cost'] ?? 0, false) }}
                                    </td>

                                    <td class="sm-num">
                                        {{ Money::format($v['nbv'] ?? 0, false) }}
                                    </td>

                                    <td class="no-print">
                                        <a href="{{ route('assets.show', $a) }}"
                                           class="sm-btn sm-btn-sm sm-btn-outline">
                                            Open
                                        </a>
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="8">
                                        <div class="sm-empty">
                                            <h3>No assets</h3>

                                            <p>
                                                Register furniture, computers and equipment
                                                so you know what the school owns and where it is.
                                            </p>

                                            @if ($canManage)
                                                <a href="{{ route('assets.create') }}" class="sm-btn">
                                                    Add an Asset
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>
                    </table>

                </div>

                @if ($assets->hasPages())

                    <div class="sm-footer">
                        <p></p>

                        <div class="sm-pager">

                            <a href="{{ $assets->previousPageUrl() }}"
                               class="sm-btn sm-btn-sm sm-btn-outline {{ $assets->onFirstPage() ? 'sm-btn-disabled' : '' }}">
                                Previous
                            </a>

                            <span>
                                Page {{ $assets->currentPage() }}
                                of {{ $assets->lastPage() }}
                            </span>

                            <a href="{{ $assets->nextPageUrl() }}"
                               class="sm-btn sm-btn-sm sm-btn-outline {{ $assets->hasMorePages() ? '' : 'sm-btn-disabled' }}">
                                Next
                            </a>

                        </div>
                    </div>

                @endif

            </div>

        </div>
    </div>
</x-app-layout>

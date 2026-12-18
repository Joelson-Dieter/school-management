@php
    use App\Support\Money;

    [$sl, $sb] = $job->statusMeta();

    $priorities = config('assets.priorities', []);

    if (!is_array($priorities) || empty($priorities)) {
        $priorities = [
            'low' => 'Low',
            'normal' => 'Normal',
            'high' => 'High',
            'urgent' => 'Urgent',
        ];
    }

    $conditions = config('assets.conditions', []);

    if (!is_array($conditions)) {
        $conditions = [];
    }

    $priorityLabel = $priorities[$job->priority] ?? ucfirst(str_replace('_', ' ', $job->priority));
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">
                        {{ $job->number }}: {{ $job->title }}
                    </h1>

                    <p class="sm-subtitle">
                        <span class="sm-badge {{ $sb }}">{{ $sl }}</span>
                        &nbsp;{{ $priorityLabel }} priority
                        · reported {{ $job->reported_on->format('d M Y') }}
                        {{ $job->reporter ? ' by ' . $job->reporter->name : ' from a service plan' }}
                    </p>
                </div>

                <a href="{{ route('maintenance.index') }}" class="sm-btn sm-btn-outline">
                    Back
                </a>
            </div>

            @include('fees._alerts')

            <div class="sm-steps-2" style="margin-bottom: 24px;">

                <div>
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>The Problem</h2>
                            </div>
                        </div>

                        <div class="sm-panel-body">

                            @if ($job->description)
                                <p style="white-space: pre-line; margin: 0 0 12px;">
                                    {{ $job->description }}
                                </p>
                            @endif

                            <div class="sm-kv">
                                <span>Asset</span>
                                <span>
                                    @if ($job->asset)
                                        <a href="{{ route('assets.show', $job->asset) }}"
                                           style="color: var(--sm-primary); font-weight: 600;">
                                            {{ $job->asset->tag }}
                                        </a>
                                        {{ $job->asset->name }}
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>

                            <div class="sm-kv">
                                <span>Where</span>
                                <span>{{ $job->location?->name ?? '-' }}</span>
                            </div>

                            <div class="sm-kv">
                                <span>Assigned to</span>
                                <span>
                                    {{ $job->assignee?->name ?? $job->vendor?->name ?? 'Nobody yet' }}
                                </span>
                            </div>

                            <div class="sm-kv">
                                <span>Due</span>
                                <span class="{{ $job->isOverdue() ? 'sm-over' : '' }}">
                                    {{ $job->due_on?->format('d M Y') ?? '-' }}
                                </span>
                            </div>

                            @if ($job->files->isNotEmpty())
                                <div style="margin-top: 10px; display: flex; gap: 8px; flex-wrap: wrap;">
                                    @foreach ($job->files as $f)
                                        <a href="{{ route('assets.file', $f) }}"
                                           target="_blank"
                                           class="sm-btn sm-btn-sm sm-btn-outline">
                                            Photo
                                        </a>
                                    @endforeach
                                </div>
                            @endif

                        </div>
                    </div>

                    @if ($job->status === 'done' || $job->status === 'cancelled')
                        <div class="sm-note" style="margin: 0 0 22px;">
                            <strong>
                                {{ $job->status === 'done' ? 'Completed ' . $job->completed_on?->format('d M Y') : 'Cancelled' }}.
                            </strong>

                            {{ $job->resolution }}

                            @if ($job->actual_cost)
                                Cost KES {{ number_format($job->actual_cost, 2) }}.
                            @endif

                            @if ($job->expense)
                                <a href="{{ route('expenses.show', $job->expense) }}"
                                   style="color: var(--sm-primary); font-weight: 600;">
                                    {{ $job->expense->number }}
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                @if ($manager && $job->isOpen())
                    <div class="no-print">

                        {{-- Assign and Track --}}
                        <form method="POST"
                              action="{{ route('maintenance.update', $job) }}"
                              class="sm-panel">

                            @csrf
                            @method('PUT')

                            <div class="sm-panel-head">
                                <div>
                                    <h2>Assign and Track</h2>
                                </div>
                            </div>

                            <div class="sm-panel-body" style="display: grid; gap: 8px;">

                                <select name="status" class="sm-input">
                                    @foreach ([
                                        'reported' => 'Reported',
                                        'assigned' => 'Assigned',
                                        'in_progress' => 'In progress',
                                        'waiting' => 'Waiting for parts',
                                    ] as $k => $l)
                                        <option value="{{ $k }}" @selected($job->status === $k)>
                                            {{ $l }}
                                        </option>
                                    @endforeach
                                </select>

                                <select name="priority" class="sm-input">
                                    @foreach ($priorities as $k => $l)
                                        <option value="{{ $k }}" @selected($job->priority === $k)>
                                            {{ $l }}
                                        </option>
                                    @endforeach
                                </select>

                                <select name="assigned_to" class="sm-input">
                                    <option value="">Nobody</option>

                                    @foreach ($users as $u)
                                        <option value="{{ $u->id }}"
                                            @selected($job->assigned_to === $u->id)>
                                            {{ $u->name }}
                                        </option>
                                    @endforeach
                                </select>

                                <select name="vendor_id" class="sm-input">
                                    <option value="">No contractor</option>

                                    @foreach ($vendors as $v)
                                        <option value="{{ $v->id }}"
                                            @selected($job->vendor_id === $v->id)>
                                            {{ $v->name }}
                                        </option>
                                    @endforeach
                                </select>

                                <input type="date"
                                       name="due_on"
                                       value="{{ $job->due_on?->format('Y-m-d') }}"
                                       class="sm-input">

                                <input type="number"
                                       name="est_cost"
                                       min="0"
                                       step="0.01"
                                       value="{{ $job->est_cost }}"
                                       placeholder="Estimated cost (KES)"
                                       class="sm-input">

                                <button type="submit" class="sm-btn">
                                    Save
                                </button>

                            </div>
                        </form>

                        {{-- Complete the Job --}}
                        <form method="POST"
                              action="{{ route('maintenance.complete', $job) }}"
                              class="sm-panel">

                            @csrf

                            <div class="sm-panel-head">
                                <div>
                                    <h2>Complete the Job</h2>
                                </div>
                            </div>

                            <div class="sm-panel-body" style="display: grid; gap: 8px;">

                                <textarea name="resolution"
                                          rows="3"
                                          required
                                          maxlength="2000"
                                          placeholder="What was done?"
                                          class="sm-input"></textarea>

                                <input type="date"
                                       name="completed_on"
                                       required
                                       max="{{ today()->format('Y-m-d') }}"
                                       value="{{ today()->format('Y-m-d') }}"
                                       class="sm-input">

                                <input type="number"
                                       name="actual_cost"
                                       min="0"
                                       step="0.01"
                                       placeholder="Cost (KES)"
                                       class="sm-input">

                                @if ($job->asset)
                                    <select name="condition_after" class="sm-input">
                                        <option value="">Condition unchanged</option>

                                        @foreach ($conditions as $k => $condition)
                                            @php
                                                $conditionLabel = is_array($condition)
                                                    ? ($condition[0] ?? $k)
                                                    : $condition;
                                            @endphp

                                            <option value="{{ $k }}">
                                                {{ $conditionLabel }} afterwards
                                            </option>
                                        @endforeach
                                    </select>
                                @endif

                                <label class="sm-check">
                                    <input type="checkbox" name="create_expense" value="1">
                                    Create an expense for the cost (Repairs and maintenance)
                                </label>

                                <button type="submit" class="sm-btn">
                                    Mark as Done
                                </button>

                            </div>
                        </form>

                        {{-- Cancel the Job --}}
                        <form method="POST"
                              action="{{ route('maintenance.cancel', $job) }}"
                              class="sm-panel"
                              onsubmit="return confirm('Cancel this job?')">

                            @csrf

                            <div class="sm-panel-body" style="display: grid; gap: 8px;">

                                <input type="text"
                                       name="reason"
                                       required
                                       maxlength="300"
                                       placeholder="Why is it cancelled?"
                                       class="sm-input">

                                <button type="submit" class="sm-btn sm-btn-outline">
                                    Cancel the Job
                                </button>

                            </div>
                        </form>

                    </div>
                @endif

            </div>
        </div>
    </div>
</x-app-layout>

@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Fee Reminders</h1>
                    <p class="sm-subtitle">Parents of learners with an overdue or soon-due balance. Check the list, then send.</p>
                </div>
                <a href="{{ route('fees.defaulters') }}" class="sm-btn sm-btn-outline">Defaulters Report</a>
            </div>

            @include('notifications._nav')
            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Learners to Remind</p>
                    <p class="sm-stat-value">{{ $stats['learners'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Total Owed (KES)</p>
                    <p class="sm-stat-value" style="font-size: 26px;">{{ Money::format($stats['owed'], false) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Overdue</p>
                    <p class="sm-stat-value">{{ $stats['overdue'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Cannot Be Reached</p>
                    <p class="sm-stat-value">{{ $stats['no_reach'] }}</p>
                </div></div>
            </div>

            <form method="GET" action="{{ route('notify.reminders') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.4fr 1fr auto auto auto;">
                    <select name="school_class_id" class="sm-input">
                        <option value="">All grades</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}" @selected((int) ($filters['school_class_id'] ?? 0) === $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>

                    <input type="number" min="0" step="100" name="min_balance" value="{{ $filters['min_balance'] ?? '' }}"
                           placeholder="Min balance (default {{ number_format($settings['reminder_min_balance']) }})" class="sm-input">

                    <label class="sm-check">
                        <input type="checkbox" name="overdue" value="1" @checked(! empty($filters['overdue']))>
                        Overdue only
                    </label>

                    <label class="sm-check" title="Include learners reminded recently">
                        <input type="checkbox" name="force" value="1" @checked(! empty($filters['force']))>
                        Include recently reminded
                    </label>

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (! empty($filters))
                            <a href="{{ route('notify.reminders') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-note" style="margin: 0 0 24px;">
                Rules: invoices due within <strong>{{ $settings['reminder_days_before'] }}</strong> days or overdue, balance of at least KES
                <strong>{{ number_format($filters['min_balance'] ?? $settings['reminder_min_balance']) }}</strong>,
                not reminded in the last <strong>{{ $settings['reminder_every_days'] }}</strong> days, at most
                <strong>{{ $settings['reminder_max'] }}</strong> reminders in 60 days.
                Automatic daily reminders are <strong>{{ $settings['auto_reminders'] ? 'ON' : 'OFF' }}</strong>.
            </div>

            <form method="POST" action="{{ route('notify.reminders.send') }}" class="sm-panel">
                @csrf
                @foreach ($filters as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach

                <div class="sm-panel-head">
                    <div class="sm-panel-head-row">
                        <div>
                            <h2>Who Will Be Reminded</h2>
                            <p>Untick anyone you want to leave out</p>
                        </div>
                        <label class="sm-check" style="color: #fff;">
                            <input type="checkbox" id="pickAll" checked> Select all
                        </label>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 960px;">
                        <thead>
                            <tr>
                                <th style="width: 44px;"></th>
                                <th>Learner</th>
                                <th>Grade</th>
                                <th class="sm-num">Balance (KES)</th>
                                <th>Due</th>
                                <th>Last reminded</th>
                                <th>Will be sent to</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($candidates as $c)
                                @php $s = $c['student']; $reach = $c['sms'] + $c['email']; @endphp
                                <tr>
                                    <td>
                                        <input type="checkbox" name="students[]" value="{{ $s->id }}" class="pick"
                                               style="width: 17px; height: 17px; accent-color: var(--sm-primary);"
                                               @checked($reach > 0) @disabled($reach === 0)>
                                    </td>
                                    <td>
                                        <div class="sm-name">{{ $s->full_name }}</div>
                                        <div class="sm-meta">{{ $s->admission_no }}</div>
                                    </td>
                                    <td>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}</td>
                                    <td class="sm-num sm-total">{{ Money::format($c['balance'], false) }}</td>
                                    <td>
                                        <span class="sm-badge {{ $c['overdue'] ? 'sm-badge-active' : 'sm-badge-transferred' }}">
                                            {{ $c['overdue'] ? 'Overdue' : 'Due soon' }}
                                        </span>
                                        <div class="sm-meta">{{ $c['due']->format('d M Y') }}</div>
                                    </td>
                                    <td>
                                        @if ($c['last'])
                                            {{ $c['last']->format('d M') }}
                                            <div class="sm-meta">{{ $c['times'] }} {{ $c['times'] === 1 ? 'time' : 'times' }} in 60 days</div>
                                        @else
                                            <span class="sm-meta">Never</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($reach === 0)
                                            <span class="sm-badge sm-badge-suspended">No contact</span>
                                        @else
                                            {{ $c['sms'] ? $c['sms'] . ' SMS' : '' }}{{ $c['sms'] && $c['email'] ? ' + ' : '' }}{{ $c['email'] ? $c['email'] . ' email' : '' }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <div class="sm-empty">
                                            <h3>Nobody needs a reminder</h3>
                                            <p>No learner matches the rules above. Invoices need a due date to be reminded.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($candidates->isNotEmpty())
                    <div class="sm-form-footer">
                        <button type="submit" class="sm-btn"
                                onclick="return confirm('Send reminders to the ticked learners\' parents?')">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            Send Reminders
                        </button>
                    </div>
                @endif
            </form>

        </div>
    </div>

    <script>
        var all = document.getElementById('pickAll');
        if (all) {
            all.addEventListener('change', function () {
                document.querySelectorAll('.pick:not(:disabled)').forEach(function (box) { box.checked = all.checked; });
            });
        }
    </script>
</x-app-layout>
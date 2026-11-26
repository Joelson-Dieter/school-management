<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Notifications</h1>
                    <p class="sm-subtitle">Every SMS and email sent to parents, and what happened to it.</p>
                </div>
                <div class="sm-header-actions">
                    <form method="POST" action="{{ route('notify.flush') }}">
                        @csrf
                        <button type="submit" class="sm-btn sm-btn-outline">Send Queued Now</button>
                    </form>
                    <a href="{{ route('notify.reminders') }}" class="sm-btn">Fee Reminders</a>
                </div>
            </div>

            @include('notifications._nav')
            @include('fees._alerts')

            @if ($driver === 'log')
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        SMS is in <strong>test mode</strong> (log driver): messages are recorded here but <strong>no real SMS is sent</strong>.
                        @role('admin') <a href="{{ route('notify.settings') }}">Open settings</a>. @endrole
                    </div>
                </div>
            @endif

            @if (in_array($mailer, ['log', 'array'], true))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>Email is in <strong>test mode</strong> (<code>MAIL_MAILER={{ $mailer }}</code>): emails are written to the log file, not delivered.</div>
                </div>
            @endif

            @if (! $alive && $stats['queued'] > 0)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        {{ $stats['queued'] }} {{ $stats['queued'] === 1 ? 'message is' : 'messages are' }} waiting, but the scheduler has not run recently, so held and retried messages will not go out by themselves.
                        Use <strong>Send Queued Now</strong>, and see the setup notes under Settings.
                    </div>
                </div>
            @endif

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Sent Today</p>
                    <p class="sm-stat-value">{{ $stats['sent_today'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Queued</p>
                    <p class="sm-stat-value">{{ $stats['queued'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Waiting Over 10 Min</p>
                    <p class="sm-stat-value">{{ $stats['overdue'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Failed (7 days)</p>
                    <p class="sm-stat-value">{{ $stats['failed'] }}</p>
                </div></div>
            </div>

            <form method="GET" action="{{ route('notify.messages') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.6fr 1fr .8fr 1fr 1fr 1fr auto;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Learner, recipient or text..." class="sm-input">

                    <select name="type" class="sm-input">
                        <option value="">All types</option>
                        @foreach (\App\Models\NotificationMessage::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="channel" class="sm-input">
                        <option value="">SMS + email</option>
                        <option value="sms" @selected(request('channel') === 'sms')>SMS</option>
                        <option value="email" @selected(request('channel') === 'email')>Email</option>
                    </select>

                    <select name="status" class="sm-input">
                        <option value="">All statuses</option>
                        @foreach (\App\Models\NotificationMessage::STATUSES as $value => [$label])
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <input type="date" name="from" value="{{ request('from') }}" class="sm-input" title="From">
                    <input type="date" name="to" value="{{ request('to') }}" class="sm-input" title="To">

                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['search', 'type', 'channel', 'status', 'from', 'to']))
                            <a href="{{ route('notify.messages') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 1060px;">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Type</th>
                                <th>To</th>
                                <th>Learner</th>
                                <th style="min-width: 280px;">Message</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($messages as $m)
                                @php [$label, $badge] = $m->statusMeta(); @endphp
                                <tr>
                                    <td>
                                        {{ $m->created_at->format('d M Y') }}
                                        <div class="sm-meta">{{ $m->created_at->format('H:i') }}</div>
                                    </td>
                                    <td>
                                        {{ $m->typeLabel() }}
                                        <div class="sm-meta">{{ strtoupper($m->channel) }}</div>
                                    </td>
                                    <td>
                                        <div class="sm-name">{{ $m->recipient_name ?: '-' }}</div>
                                        <div class="sm-meta">{{ $m->recipient }}</div>
                                    </td>
                                    <td>
                                        @if ($m->student)
                                            {{ $m->student->full_name }}
                                            <div class="sm-meta">{{ $m->student->section?->schoolClass?->name }} {{ $m->student->section?->name }}</div>
                                        @else
                                            <span class="sm-meta">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <details class="sm-msg">
                                            <summary>
                                                {{ \Illuminate\Support\Str::limit($m->subject ?: $m->body, 70) }}
                                                <small>
                                                    @if ($m->status === 'queued' && $m->send_after && $m->send_after->isFuture())
                                                        Held until {{ $m->send_after->format('d M, H:i') }}
                                                    @elseif ($m->error)
                                                        {{ $m->error }}
                                                    @elseif ($m->cost)
                                                        Cost {{ $m->cost }}
                                                    @endif
                                                </small>
                                            </summary>
                                            <div class="sm-bubble">@if ($m->subject)<strong>{{ $m->subject }}</strong>{{ "\n\n" }}@endif{{ $m->body }}</div>
                                        </details>
                                    </td>
                                    <td><span class="sm-badge {{ $badge }}">{{ $label }}</span></td>
                                    <td>
                                        <div class="sm-actions">
                                            @if ($m->status === 'failed')
                                                <form method="POST" action="{{ route('notify.retry', $m) }}">
                                                    @csrf
                                                    <button type="submit" class="sm-btn sm-btn-sm">Retry</button>
                                                </form>
                                            @elseif ($m->status === 'queued')
                                                <form method="POST" action="{{ route('notify.cancel', $m) }}"
                                                      onsubmit="return confirm('Cancel this message?')">
                                                    @csrf
                                                    <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Cancel</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <div class="sm-empty">
                                            <h3>No messages yet</h3>
                                            <p>Messages appear here when a payment is recorded, a learner is marked absent, or a reminder is sent.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($messages->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $messages->firstItem() }}</strong> to
                            <strong>{{ $messages->lastItem() }}</strong> of
                            <strong>{{ $messages->total() }}</strong> messages
                        </p>
                        @if ($messages->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $messages->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $messages->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $messages->currentPage() }} of {{ $messages->lastPage() }}</span>
                                <a href="{{ $messages->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $messages->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
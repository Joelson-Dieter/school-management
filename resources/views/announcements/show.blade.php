@php
    use App\Support\Notify\Announcer;
    use App\Support\Money;

    $a = $announcement;
    $queuedForDisplay = ! $draft ? ($progress['queued'] ?? 0) : 0;
    [$label, $badge] = $a->displayStatus($queuedForDisplay);
    $channelNames = collect($a->channels)->map(fn ($c) => Announcer::CHANNELS[$c][0] ?? $c)->implode(', ');
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $a->title }}</h1>
                    <p class="sm-subtitle">
                        <span class="sm-badge {{ $badge }}">{{ $label }}</span>
                        &nbsp;To {{ $a->audience_label ?: 'Whole school' }} &middot; {{ $channelNames }} &middot; {{ $a->sender_label }}
                    </p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('announce.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        All Announcements
                    </a>
                    <a href="{{ route('announce.create', ['from' => $a->id]) }}" class="sm-btn sm-btn-outline">Use as Template</a>
                    @if ($draft)
                        <a href="{{ route('announce.edit', $a) }}" class="sm-btn sm-btn-outline">Edit</a>
                    @endif
                </div>
            </div>

            @include('fees._alerts')

            @if ($draft)

                {{-- ================= PREVIEW ================= --}}
                @php
                    $hasSms   = $a->usesChannel('sms');
                    $hasEmail = $a->usesChannel('email');
                    $needsContact = $hasSms || $hasEmail;
                    $nobody   = $needsContact && $plan['sms']->isEmpty() && $plan['email']->isEmpty() && ! $a->usesChannel('portal');
                @endphp

                <div class="sm-stats">
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Learners in Audience</p>
                        <p class="sm-stat-value">{{ $plan['students']->count() }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Parents by SMS</p>
                        <p class="sm-stat-value">{{ $hasSms ? $plan['sms']->count() : '-' }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Parents by Email</p>
                        <p class="sm-stat-value">{{ $hasEmail ? $plan['email']->count() : '-' }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Learners Unreachable</p>
                        <p class="sm-stat-value">{{ $needsContact ? $plan['no_contact']->count() : '-' }}</p>
                    </div></div>
                </div>

                @if ($driver === 'log' && $hasSms)
                    <div class="sm-alert">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                        <div>SMS is in test mode, so no real text messages will be sent. The messages are recorded in the Notifications log.</div>
                    </div>
                @endif

                @if ($held)
                    <div class="sm-alert">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                        <div>It is currently quiet hours, so SMS will be held until the morning ({{ \App\Support\Notify\Notifier::quietEnd($a->send_at ?? now())->format('H:i') }}).
                            @if ($ctx['full']) Edit the draft and tick <strong>Urgent</strong> to send at once. @endif</div>
                    </div>
                @endif

                @if ($limit !== null && $limit >= Announcer::TEACHER_DAILY_LIMIT)
                    <div class="sm-alert">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                        <div>You have used all {{ Announcer::TEACHER_DAILY_LIMIT }} of today's announcements. You can send this one tomorrow.</div>
                    </div>
                @endif

                <div class="sm-steps-2" style="margin-bottom: 24px;">

                    <div class="sm-panel" style="margin-bottom: 0;">
                        <div class="sm-panel-head">
                            <div>
                                <h2>What Parents Will See</h2>
                                <p>A real example, using the first parent in the list</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            @if ($sampleSms)
                                <p class="sm-detail-label">SMS</p>
                                <div class="sm-bubble">{{ $sampleSms[1] }}</div>
                                <p class="sm-hint" style="margin-top: 6px;">{{ \App\Support\Notify\SmsGateway::segments($sampleSms[1]) }} SMS {{ \App\Support\Notify\SmsGateway::segments($sampleSms[1]) === 1 ? 'part' : 'parts' }} for this example.</p>
                            @endif

                            @if ($sampleEmail)
                                <p class="sm-detail-label" style="margin-top: 18px;">Email &middot; subject: {{ $sampleEmail[0] }}</p>
                                <div class="sm-bubble">{{ $sampleEmail[1] }}</div>
                            @endif

                            @if ($a->usesChannel('portal'))
                                <p class="sm-detail-label" style="margin-top: 18px;">Notice board</p>
                                <div class="sm-bubble"><strong>{{ $a->title }}</strong>{{ "\n\n" }}{{ \App\Support\Notify\Notifier::render($a->body, ['school' => config('notify.school_name'), 'parent' => 'Mrs. Wanjiku', 'learners' => 'Amina']) }}</div>
                            @endif
                        </div>
                    </div>

                    <div>
                        <div class="sm-panel">
                            <div class="sm-panel-head">
                                <div>
                                    <h2>Ready to Send?</h2>
                                    <p>Nothing has been sent yet</p>
                                </div>
                            </div>
                            <div class="sm-panel-body">
                                @if ($hasSms)
                                    <div class="sm-kv"><span>Estimated SMS parts</span><span>{{ $plan['parts'] }}</span></div>
                                    @if ($cost !== null)
                                        <div class="sm-kv"><span>Estimated SMS cost</span><span>{{ Money::format($cost) }}</span></div>
                                    @endif
                                @endif
                                <div class="sm-kv"><span>Timing</span><span>{{ $a->send_at && $a->send_at->isFuture() ? $a->send_at->format('d M Y, H:i') : 'As soon as you confirm' }}</span></div>
                                <div class="sm-kv"><span>Urgent</span><span>{{ $a->urgent ? 'Yes, ignores quiet hours' : 'No' }}</span></div>

                                @if ($nobody)
                                    <div class="sm-note">Nobody can be reached with these settings. Add the notice board, or add phone numbers and emails for the parents.</div>
                                @endif

                                <form method="POST" action="{{ route('announce.send', $a) }}" style="margin-top: 18px;"
                                      onsubmit="return confirm('Send this announcement now? It cannot be recalled once messages go out.')">
                                    @csrf
                                    <button type="submit" class="sm-btn" style="width: 100%;" @disabled($nobody || ($limit !== null && $limit >= Announcer::TEACHER_DAILY_LIMIT))>
                                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                        </svg>
                                        {{ $a->send_at && $a->send_at->isFuture() ? 'Schedule Announcement' : 'Send Announcement' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('announce.destroy', $a) }}" style="margin-top: 10px;"
                                      onsubmit="return confirm('Delete this draft?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Discard Draft</button>
                                </form>
                            </div>
                        </div>

                        @if ($needsContact && $plan['no_contact']->isNotEmpty())
                            <div class="sm-panel">
                                <div class="sm-panel-head">
                                    <div>
                                        <h2>Cannot Be Reached</h2>
                                        <p>{{ $plan['no_contact']->count() }} {{ $plan['no_contact']->count() === 1 ? 'learner has' : 'learners have' }} no usable phone or email</p>
                                    </div>
                                </div>
                                <div class="sm-panel-body" style="max-height: 280px; overflow-y: auto;">
                                    @foreach ($plan['no_contact']->take(40) as $s)
                                        <div class="sm-kv">
                                            <span>{{ $s->full_name }}</span>
                                            <span>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}</span>
                                        </div>
                                    @endforeach
                                    @if ($plan['no_contact']->count() > 40)
                                        <p class="sm-hint" style="margin: 10px 0 0;">and {{ $plan['no_contact']->count() - 40 }} more.</p>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

            @else

                {{-- ================= PROGRESS ================= --}}
                @php $sendable = $a->sms_count + $a->email_count; @endphp

                <div class="sm-stats">
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Delivered / Sent</p>
                        <p class="sm-stat-value">{{ $progress['delivered'] + $progress['sent'] }} / {{ $progress['total'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Waiting</p>
                        <p class="sm-stat-value">{{ $progress['queued'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Failed</p>
                        <p class="sm-stat-value">{{ $progress['failed'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Unreachable Learners</p>
                        <p class="sm-stat-value">{{ $a->no_contact_count }}</p>
                    </div></div>
                </div>

                @if ($progress['queued'] > 0 && ! $alive)
                    <div class="sm-alert">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                        <div>The scheduler is not running, so waiting messages will not go out by themselves. Use <strong>Send Remaining Now</strong>.</div>
                    </div>
                @endif

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div class="sm-panel-head-row">
                            <div>
                                <h2>Delivery</h2>
                                <p>
                                    {{ $a->published_at?->format('d M Y, H:i') }}
                                    @if ($a->send_at && $a->send_at->isFuture()) &middot; scheduled for {{ $a->send_at->format('d M, H:i') }} @endif
                                    &middot; {{ $a->sms_count }} SMS, {{ $a->email_count }} email
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        @php $max = max(1, $progress['total']); @endphp
                        <div class="sm-dbar is-large">
                            <span class="b-ee" style="width: {{ round($progress['delivered'] / $max * 100, 1) }}%"></span>
                            <span class="b-me" style="width: {{ round($progress['sent'] / $max * 100, 1) }}%"></span>
                            <span class="b-ae" style="width: {{ round($progress['queued'] / $max * 100, 1) }}%"></span>
                            <span class="b-be" style="width: {{ round($progress['failed'] / $max * 100, 1) }}%"></span>
                        </div>
                        <div class="sm-legend" style="margin-top: 10px;">
                            <span><i class="b-ee"></i>Delivered ({{ $progress['delivered'] }})</span>
                            <span><i class="b-me"></i>Sent ({{ $progress['sent'] }})</span>
                            <span><i class="b-ae"></i>Waiting ({{ $progress['queued'] }})</span>
                            <span><i class="b-be"></i>Failed ({{ $progress['failed'] }})</span>
                        </div>

                        <div class="sm-actions" style="justify-content: flex-start; margin-top: 18px; flex-wrap: wrap;">
                            @if ($progress['queued'] > 0)
                                <form method="POST" action="{{ route('announce.deliver', $a) }}">
                                    @csrf
                                    <button type="submit" class="sm-btn sm-btn-sm">Send Remaining Now</button>
                                </form>
                            @endif
                            @if ($progress['failed'] > 0)
                                <form method="POST" action="{{ route('announce.retry', $a) }}">
                                    @csrf
                                    <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Retry Failed</button>
                                </form>
                            @endif
                            @if ($a->status === 'published')
                                <form method="POST" action="{{ route('announce.cancel', $a) }}"
                                      onsubmit="return confirm('Cancel this announcement? Messages not yet sent are stopped and it leaves the notice board. Messages already sent cannot be recalled.')">
                                    @csrf
                                    <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Cancel Announcement</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>The Message</h2>
                            <p>As written</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-bubble"><strong>{{ $a->title }}</strong>{{ "\n\n" }}{{ $a->body }}</div>
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Recipients</h2>
                            <p>Every SMS and email, with what happened to it</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 820px;">
                            <thead>
                                <tr>
                                    <th>Parent</th>
                                    <th>Sent to</th>
                                    <th>Channel</th>
                                    <th>Status</th>
                                    <th>Detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($messages as $m)
                                    @php [$statusLabel, $statusBadge] = $m->statusMeta(); @endphp
                                    <tr>
                                        <td>
                                            <div class="sm-name">{{ $m->recipient_name ?: '-' }}</div>
                                            <div class="sm-meta">{{ $m->student?->full_name }}</div>
                                        </td>
                                        <td>{{ $m->recipient }}</td>
                                        <td>{{ strtoupper($m->channel) }}</td>
                                        <td><span class="sm-badge {{ $statusBadge }}">{{ $statusLabel }}</span></td>
                                        <td class="sm-meta">
                                            @if ($m->status === 'queued' && $m->send_after && $m->send_after->isFuture())
                                                Held until {{ $m->send_after->format('d M, H:i') }}
                                            @else
                                                {{ $m->error ?: ($m->sent_at ? 'Sent ' . $m->sent_at->format('H:i') : '') }}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5">
                                            <div class="sm-empty" style="padding: 32px 20px;">
                                                <p>No SMS or emails were queued. This announcement is on the notice board only.</p>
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

            @endif

        </div>
    </div>
</x-app-layout>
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
                    @if ($owner || ($ctx['full'] && $a->status !== 'draft'))
                        <a href="{{ route('announce.create', ['from' => $a->id]) }}" class="sm-btn sm-btn-outline">Use as Template</a>
                    @endif
                    @if ($canEdit)
                        <a href="{{ route('announce.edit', $a) }}" class="sm-btn sm-btn-outline">Edit</a>
                    @endif
                </div>
            </div>

            @include('fees._alerts')

            {{-- ===== Approval state ===== --}}
            @if ($a->status === 'returned' && $a->review_comment)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div>
                        <strong>Returned by {{ $a->reviewer?->name ?? 'the reviewer' }}{{ $a->reviewed_at ? ' on ' . $a->reviewed_at->format('d M, H:i') : '' }}:</strong>
                        {{ $a->review_comment }}
                        @if ($canEdit) Edit it, then submit it again. Nothing was sent to parents. @endif
                    </div>
                </div>
            @endif

            @if ($a->status === 'pending' && $canWithdraw)
                <div class="sm-note" style="margin: 0 0 24px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap;">
                        <div>
                            <strong>Waiting for the headteacher's approval.</strong>
                            Submitted {{ $a->submitted_at?->diffForHumans() }}. Parents see nothing until it is approved, and you will be told when it is decided.
                        </div>
                        <form method="POST" action="{{ route('announce.withdraw', $a) }}" onsubmit="return confirm('Withdraw this announcement? It goes back to a draft.')">
                            @csrf
                            <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Withdraw</button>
                        </form>
                    </div>
                </div>
            @endif

            @if (! $draft && $a->reviewed_by)
                <div class="sm-note" style="margin: 0 0 24px;">
                    Approved by <strong>{{ $a->reviewer?->name }}</strong>{{ $a->reviewed_at ? ' on ' . $a->reviewed_at->format('d M Y, H:i') : '' }}.
                    @if ($a->reviewer_edited) The wording was edited before it was sent. @endif
                    @if ($a->review_comment) Comment: {{ $a->review_comment }} @endif
                </div>
            @endif

            {{-- ===== Review panel for the headteacher ===== --}}
            @if ($canReview)
                <form method="POST" action="{{ route('announce.approve', $a) }}" class="sm-panel">
                    @csrf

                    <div class="sm-panel-head">
                        <div>
                            <h2>Review This Announcement</h2>
                            <p>From {{ $a->sender_label }}, submitted {{ $a->submitted_at?->diffForHumans() }}. Check the preview below, then approve it or send it back.</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <details style="margin-bottom: 16px;">
                            <summary class="sm-panel-summary" style="padding: 0; background: none; color: var(--sm-primary);">Fix the wording before approving (optional)</summary>
                            <div style="margin-top: 14px;">
                                <div class="sm-field" style="margin-bottom: 12px;">
                                    <label for="title" class="sm-label">Title</label>
                                    <input type="text" id="title" name="title" maxlength="150" value="{{ old('title', $a->title) }}" class="sm-input @error('title') sm-input-error @enderror">
                                    @error('title') <p class="sm-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm-field">
                                    <label for="body" class="sm-label">Message</label>
                                    <textarea id="body" name="body" rows="5" maxlength="1000" class="sm-input @error('body') sm-input-error @enderror">{{ old('body', $a->body) }}</textarea>
                                    @error('body') <p class="sm-error">{{ $message }}</p> @enderror
                                    <p class="sm-hint">If you change anything, the announcement records that it was edited before approval. The preview below shows the teacher's original wording.</p>
                                </div>
                            </div>
                        </details>

                        <div class="sm-field">
                            <label for="comment" class="sm-label">Comment to the teacher (required if you return it)</label>
                            <textarea id="comment" name="comment" rows="2" maxlength="500" class="sm-input @error('comment') sm-input-error @enderror"
                                      placeholder="e.g. Please give the exact time, and say where learners will be collected from.">{{ old('comment') }}</textarea>
                            @error('comment') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="sm-form-footer">
                        <button type="submit" formaction="{{ route('announce.return', $a) }}" class="sm-btn sm-btn-outline">Return to Teacher</button>
                        <button type="submit" class="sm-btn"
                                onclick="return confirm('Approve and send this announcement now? It cannot be recalled once messages go out.')">
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            Approve and Send
                        </button>
                    </div>
                </form>
            @endif

            @if ($draft)

                {{-- ================= PREVIEW ================= --}}
                @php
                    $hasSms   = $a->usesChannel('sms');
                    $hasEmail = $a->usesChannel('email');
                    $needsContact = $hasSms || $hasEmail;
                    $nobody   = $needsContact && $plan['sms']->isEmpty() && $plan['email']->isEmpty() && ! $a->usesChannel('portal');
                    $submitting = $canEdit && $needsApproval;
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
                        <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                        <div>SMS is in test mode, so no real text messages will be sent. The messages are recorded in the Notifications log.</div>
                    </div>
                @endif

                @if ($held)
                    <div class="sm-alert">
                        <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                        <div>It is currently quiet hours, so SMS will be held until the morning ({{ \App\Support\Notify\Notifier::quietEnd($a->send_at ?? now())->format('H:i') }}).
                            @if ($ctx['full'] && $owner) Edit the draft and tick <strong>Urgent</strong> to send at once. @endif</div>
                    </div>
                @endif

                @if ($limitReached)
                    <div class="sm-alert">
                        <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                        <div>You have used all {{ Announcer::TEACHER_DAILY_LIMIT }} of today's announcements. You can {{ $submitting ? 'submit' : 'send' }} this one tomorrow.</div>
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
                                    <h2>{{ $canReview ? 'If You Approve' : ($submitting ? 'Ready to Submit?' : ($canEdit ? 'Ready to Send?' : 'Summary')) }}</h2>
                                    <p>Nothing has been sent to parents yet</p>
                                </div>
                            </div>
                            <div class="sm-panel-body">
                                @if ($hasSms)
                                    <div class="sm-kv"><span>Estimated SMS parts</span><span>{{ $plan['parts'] }}</span></div>
                                    @if ($cost !== null)
                                        <div class="sm-kv"><span>Estimated SMS cost</span><span>{{ Money::format($cost) }}</span></div>
                                    @endif
                                @endif
                                <div class="sm-kv">
                                    <span>Timing</span>
                                    <span>
                                        @if ($a->send_at && $a->send_at->isFuture())
                                            {{ $a->send_at->format('d M Y, H:i') }}
                                        @elseif ($canReview || $submitting)
                                            As soon as it is approved
                                        @else
                                            As soon as you confirm
                                        @endif
                                    </span>
                                </div>
                                <div class="sm-kv"><span>Urgent</span><span>{{ $a->urgent ? 'Yes, ignores quiet hours' : 'No' }}</span></div>

                                @if ($nobody)
                                    <div class="sm-note">Nobody can be reached with these settings. Add the notice board, or add phone numbers and emails for the parents.</div>
                                @endif

                                @if ($canReview && $a->send_at && $a->send_at->isPast())
                                    <div class="sm-note">The time the teacher chose has already passed, so it is sent as soon as you approve it.</div>
                                @endif

                                @if ($canEdit)
                                    @if ($submitting)
                                        <div class="sm-note" style="margin-top: 14px;">The headteacher checks every announcement from a class teacher before parents see it. You will be told whether it is approved or returned.</div>

                                        <form method="POST" action="{{ route('announce.submit', $a) }}" style="margin-top: 14px;"
                                              onsubmit="return confirm('Submit this announcement to the headteacher for approval?')">
                                            @csrf
                                            <button type="submit" class="sm-btn" style="width: 100%;" @disabled($nobody || $limitReached)>
                                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                                                Submit for Approval
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('announce.send', $a) }}" style="margin-top: 18px;"
                                              onsubmit="return confirm('Send this announcement now? It cannot be recalled once messages go out.')">
                                            @csrf
                                            <button type="submit" class="sm-btn" style="width: 100%;" @disabled($nobody || $limitReached)>
                                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                                                {{ $a->send_at && $a->send_at->isFuture() ? 'Schedule Announcement' : 'Send Announcement' }}
                                            </button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('announce.destroy', $a) }}" style="margin-top: 10px;"
                                          onsubmit="return confirm('Delete this draft?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Discard Draft</button>
                                    </form>
                                @elseif ($canReview)
                                    <p class="sm-hint" style="margin-top: 14px;">Use the review panel at the top of the page to approve it or send it back.</p>
                                @endif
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
                        <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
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
                        @if (auth()->user()->hasAnyRole(['admin', 'headteacher', 'bursar']))
                            @php $smsCost = \App\Support\Finance::smsCostFor($a->id); @endphp
                            @if ($smsCost > 0)<p class="sm-hint" style="margin-top: 12px;">SMS cost so far (reported by the gateway): <strong>KES {{ number_format($smsCost, 2) }}</strong></p>@endif
                        @endif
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
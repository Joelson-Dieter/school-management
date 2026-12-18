<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Announcements</h1>
                    <p class="sm-subtitle">
                        @if ($ctx['full'])
                            Messages to parents of the whole school, a grade or a section.
                        @else
                            Messages to the parents of your class.
                        @endif
                    </p>
                </div>
                <a href="{{ route('announce.create') }}" class="sm-btn">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                    </svg>
                    New Announcement
                </a>
            </div>

            @include('fees._alerts')

            @if ($ctx['full'] && ($counts['pending'] ?? 0) > 0 && request('status') !== 'pending')
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div>{{ $counts['pending'] }} {{ $counts['pending'] === 1 ? 'announcement is' : 'announcements are' }} waiting for your approval.
                        <a href="{{ route('announce.index', ['status' => 'pending']) }}">Review {{ $counts['pending'] === 1 ? 'it' : 'them' }}</a>.</div>
                </div>
            @endif

            @if (! $ctx['full'] && ($counts['returned'] ?? 0) > 0 && request('status') !== 'returned')
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div>{{ $counts['returned'] }} of your announcements {{ $counts['returned'] === 1 ? 'was' : 'were' }} returned with a comment.
                        <a href="{{ route('announce.index', ['status' => 'returned']) }}">See {{ $counts['returned'] === 1 ? 'it' : 'them' }}</a>.</div>
                </div>
            @endif

            <div class="sm-tabs">
                <a href="{{ route('announce.index') }}" class="sm-tab {{ request('status') ? '' : 'is-active' }}">All</a>
                @foreach (['pending' => 'Awaiting approval', 'returned' => 'Returned', 'draft' => 'Drafts', 'published' => 'Sent', 'cancelled' => 'Cancelled'] as $value => $label)
                    @if (($counts[$value] ?? 0) > 0 || request('status') === $value || in_array($value, ['draft', 'published'], true))
                        <a href="{{ route('announce.index', ['status' => $value]) }}"
                           class="sm-tab {{ request('status') === $value ? 'is-active' : '' }}">{{ $label }} <small>{{ $counts[$value] ?? 0 }}</small></a>
                    @endif
                @endforeach
            </div>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 1000px;">
                        <thead>
                            <tr>
                                <th>Announcement</th>
                                <th>To</th>
                                <th>Channels</th>
                                <th>When</th>
                                <th>Reach</th>
                                <th style="min-width: 150px;">Delivery</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($announcements as $a)
                                @php
                                    [$label, $badge] = $a->displayStatus((int) $a->queued_count);
                                    $total = max(1, $a->sms_count + $a->email_count);
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('announce.show', $a) }}" class="sm-name" style="text-decoration: none;">{{ $a->title }}</a>
                                        <div class="sm-meta">{{ $a->sender_label }}</div>
                                    </td>
                                    <td>{{ $a->audience_label ?: 'Whole school' }}</td>
                                    <td>{{ collect($a->channels)->map(fn ($c) => \App\Support\Notify\Announcer::CHANNELS[$c][0] ?? $c)->implode(', ') }}</td>
                                    <td>
                                        @if ($a->published_at)
                                            {{ $a->published_at->format('d M Y') }}
                                            <div class="sm-meta">{{ $a->send_at && $a->send_at->isFuture() ? 'Scheduled ' . $a->send_at->format('d M, H:i') : $a->published_at->format('H:i') }}</div>
                                        @else
                                            <span class="sm-meta">{{ $a->status === 'pending' && $a->submitted_at ? 'Submitted ' . $a->submitted_at->format('d M, H:i') : 'Not sent' }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($a->status === 'draft')
                                            <span class="sm-meta">-</span>
                                        @else
                                            {{ $a->sms_count }} SMS &middot; {{ $a->email_count }} email
                                            @if ($a->no_contact_count)
                                                <div class="sm-meta">{{ $a->no_contact_count }} unreachable</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        @if ($a->status === 'published' && ($a->sms_count + $a->email_count) > 0)
                                            <div class="sm-dbar" title="{{ $a->sent_count }} sent, {{ $a->queued_count }} waiting, {{ $a->failed_count }} failed">
                                                <span class="b-ee" style="width: {{ round($a->sent_count / $total * 100) }}%"></span>
                                                <span class="b-ae" style="width: {{ round($a->queued_count / $total * 100) }}%"></span>
                                                <span class="b-be" style="width: {{ round($a->failed_count / $total * 100) }}%"></span>
                                            </div>
                                            <div class="sm-meta">{{ $a->sent_count }} / {{ $a->sms_count + $a->email_count }} sent{{ $a->failed_count ? ', ' . $a->failed_count . ' failed' : '' }}</div>
                                        @else
                                            <span class="sm-meta">-</span>
                                        @endif
                                    </td>
                                    <td><span class="sm-badge {{ $badge }}">{{ $label }}</span></td>
                                    <td>
                                        <div class="sm-actions">
                                            @php
                                                $reviewing = $ctx['full'] && $a->status === 'pending' && (int) $a->created_by !== (int) auth()->id();
                                                $continuing = (int) $a->created_by === (int) auth()->id() && in_array($a->status, ['draft', 'returned'], true);
                                            @endphp
                                            <a href="{{ route('announce.show', $a) }}" class="sm-btn sm-btn-sm {{ $reviewing || $continuing ? '' : 'sm-btn-outline' }}">
                                                {{ $reviewing ? 'Review' : ($continuing ? 'Continue' : 'Open') }}
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="sm-empty">
                                            <h3>No announcements yet</h3>
                                            <p>Tell parents about early closing, meetings and trips, with a preview before anything is sent.</p>
                                            <a href="{{ route('announce.create') }}" class="sm-btn">New Announcement</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($announcements->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $announcements->firstItem() }}</strong> to
                            <strong>{{ $announcements->lastItem() }}</strong> of
                            <strong>{{ $announcements->total() }}</strong> announcements
                        </p>
                        @if ($announcements->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $announcements->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $announcements->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $announcements->currentPage() }} of {{ $announcements->lastPage() }}</span>
                                <a href="{{ $announcements->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $announcements->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
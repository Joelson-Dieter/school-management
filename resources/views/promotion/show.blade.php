@php use App\Support\Promoter; @endphp
<x-app-layout>
    @php
        $applied = $batch->status === 'applied';
        $labels  = ['promote' => 'Moved up', 'repeat' => 'Repeats class', 'graduate' => 'Graduated', 'leave' => 'Left school'];
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Promotion {{ $batch->year }} to {{ $batch->year + 1 }}</h1>
                    <p class="sm-subtitle">
                        <span class="sm-badge {{ $applied ? 'sm-badge-graduated' : 'sm-badge-suspended' }}">{{ $applied ? 'Applied' : 'Undone' }}</span>
                        &nbsp;{{ $batch->created_at->format('d M Y, H:i') }} by {{ $batch->author?->name ?? 'unknown' }}
                    </p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('promotion.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        All Promotions
                    </a>
                    @if ($recorded > 0)
                        <a href="{{ route('promotion.export', $batch) }}" class="sm-btn sm-btn-outline">Export CSV</a>
                    @endif
                    <a href="{{ route('students.index') }}" class="sm-btn">View Students</a>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Moved Up</p>
                    <p class="sm-stat-value">{{ $batch->promoted }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Graduated</p>
                    <p class="sm-stat-value">{{ $batch->graduated }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Repeat / Left / Held</p>
                    <p class="sm-stat-value">{{ $batch->repeated }} / {{ $batch->leavers }} / {{ $batch->held }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">New Invoices</p>
                    <p class="sm-stat-value">{{ $batch->invoices }}</p>
                </div></div>
            </div>

            <div class="sm-steps-2" style="margin-bottom: 24px;">

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Fee Balances</h2>
                            <p>As they were when learners were moved</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-kv"><span>Carried into {{ $batch->year + 1 }} by learners who continue</span><span>KES {{ number_format((float) $batch->carried, 2) }}</span></div>
                        <div class="sm-kv"><span>Still owed by learners who graduated or left</span><span>KES {{ number_format((float) $batch->left_owing, 2) }}</span></div>

                        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 16px;">
                            <a href="{{ route('fees.defaulters') }}" class="sm-btn sm-btn-sm sm-btn-outline">Defaulters Report</a>
                            <a href="{{ route('fee-structures.index', ['year' => $batch->year + 1, 'term' => 1]) }}" class="sm-btn sm-btn-sm sm-btn-outline">Term 1 Fee Structures</a>
                        </div>
                    </div>
                </div>

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>{{ $applied ? 'Made a Mistake?' : 'Undone' }}</h2>
                            <p>{{ $applied ? 'Put everyone back where they were' : $batch->undone_at?->format('d M Y, H:i') . ' by ' . ($batch->author?->name ? 'an administrator' : '') }}</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        @if ($applied)
                            <p class="sm-hint" style="margin: 0 0 14px;">
                                Learners who have not been moved again since are restored to their class and status.
                                Anyone changed since is left alone, and you are told how many.
                                Invoices created by the promotion are not removed: void them under Fees if needed.
                            </p>
                            <form method="POST" action="{{ route('promotion.undo', $batch) }}"
                                  onsubmit="return confirm('Undo this whole promotion? Learners go back to their old class.')">
                                @csrf
                                <button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Undo This Promotion</button>
                            </form>
                        @else
                            <div class="sm-note" style="margin: 0;">{{ $batch->undo_note }}</div>
                        @endif
                    </div>
                </div>

            </div>

            <div class="sm-tabs">
                <a href="{{ route('promotion.show', $batch) }}" class="sm-tab {{ request('action') ? '' : 'is-active' }}">All</a>
                @foreach ($labels as $key => $label)
                    <a href="{{ route('promotion.show', ['batch' => $batch->id, 'action' => $key]) }}"
                       class="sm-tab {{ request('action') === $key ? 'is-active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 860px;">
                        <thead>
                            <tr>
                                <th>Learner</th>
                                <th>Result</th>
                                <th>From</th>
                                <th>To</th>
                                <th class="sm-num">Owed then (KES)</th>
                                <th>Status now</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $p)
                                @php
                                    $s = $p->student;
                                    $from = trim(($classes[$p->from_class_id] ?? '') . ' ' . ($sections[$p->from_section_id] ?? ''));
                                    $to = $p->to_class_id ? trim(($classes[$p->to_class_id] ?? '') . ' ' . ($sections[$p->to_section_id] ?? '')) : '';
                                @endphp
                                <tr>
                                    <td>
                                        <div class="sm-name">{{ $s?->full_name ?? 'Deleted learner' }}</div>
                                        <div class="sm-meta">{{ $s?->admission_no }}</div>
                                    </td>
                                    <td><span class="sm-badge {{ Promoter::ACTIONS[$p->action][1] ?? 'sm-badge-suspended' }}">{{ $labels[$p->action] ?? $p->action }}</span></td>
                                    <td>{{ $from }}</td>
                                    <td>{{ $to ?: ($p->action === 'repeat' ? 'Same class' : '-') }}</td>
                                    <td class="sm-num {{ (float) $p->balance > 0 ? 'sm-total' : '' }}">{{ number_format((float) $p->balance, 2) }}</td>
                                    <td>{{ ucfirst($s?->status ?? '-') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="sm-empty">
                                            <h3>{{ $applied ? 'No learners match' : 'Nothing to show' }}</h3>
                                            <p>{{ $applied ? 'Try another filter.' : 'The records were removed when the promotion was undone.' }}</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($rows->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $rows->firstItem() }}</strong> to <strong>{{ $rows->lastItem() }}</strong>
                            of <strong>{{ $rows->total() }}</strong> learners
                        </p>
                        @if ($rows->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $rows->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $rows->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>
                                <a href="{{ $rows->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $rows->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
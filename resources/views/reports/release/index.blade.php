<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Publish Report Cards</h1>
                    <p class="sm-subtitle">Term {{ $term }}, {{ $year }}: check each grade, then publish so parents can open the report cards.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('reports.comments') }}" class="sm-btn sm-btn-outline">Write Comments</a>
                    <a href="{{ route('reports.index') }}" class="sm-btn sm-btn-outline">Report Cards</a>
                </div>
            </div>

            @include('fees._alerts')

            @unless ($enabled)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div>Publishing is switched off (<code>REPORT_PUBLISHING=false</code>), so parents can already open every report card. Publishing still sends the "ready" message.</div>
                </div>
            @endunless

            <div class="sm-header-actions" style="margin-bottom: 18px;">
                <a href="{{ route('reports.release', ['term' => $prev[0], 'year' => $prev[1]]) }}" class="sm-btn sm-btn-outline">&larr; Term {{ $prev[0] }}, {{ $prev[1] }}</a>
                <a href="{{ route('reports.release') }}" class="sm-btn sm-btn-outline">Current term</a>
                <a href="{{ route('reports.release', ['term' => $next[0], 'year' => $next[1]]) }}" class="sm-btn sm-btn-outline">Term {{ $next[0] }}, {{ $next[1] }} &rarr;</a>
            </div>

            <div class="sm-stats">
                <div class="sm-stat"><div><p class="sm-stat-label">Grades With Learners</p><p class="sm-stat-value">{{ $stats['grades'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Published</p><p class="sm-stat-value">{{ $stats['published'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Ready to Publish</p><p class="sm-stat-value">{{ $stats['ready'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">No Results Yet</p><p class="sm-stat-value">{{ $stats['blocked'] }}</p></div></div>
            </div>

            <form method="GET" action="{{ route('reports.release.preview') }}" class="sm-panel">
                <input type="hidden" name="term" value="{{ $term }}">
                <input type="hidden" name="year" value="{{ $year }}">

                <div class="sm-panel-head">
                    <div class="sm-panel-head-row">
                        <div>
                            <h2>Grades</h2>
                            <p>Tick the grades to publish, then review what will happen</p>
                        </div>
                        <label class="sm-check" style="color: #fff;"><input type="checkbox" id="pickReady"> Tick all ready</label>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 1060px;">
                        <thead>
                            <tr>
                                <th style="width: 44px;"></th>
                                <th>Grade</th>
                                <th>Learners</th>
                                <th>With results</th>
                                <th>Class teacher comments</th>
                                <th>Head teacher comments</th>
                                <th>Status</th>
                                <th style="min-width: 260px;">What needs attention</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $r)
                                @php
                                    $c = $r['class']; $pub = $r['publication'];
                                    $selectable = ! $r['published'] && in_array($r['state'], ['ready', 'warn'], true);
                                @endphp
                                <tr>
                                    <td>
                                        <input type="checkbox" name="classes[]" value="{{ $c->id }}" class="pick" data-ready="{{ $r['state'] === 'ready' ? 1 : 0 }}"
                                               style="width: 17px; height: 17px; accent-color: var(--sm-primary);" @disabled(! $selectable)>
                                    </td>
                                    <td><strong>{{ $c->name }}</strong><div class="sm-meta">{{ $c->sections->sortBy('name', SORT_NATURAL)->pluck('name')->implode(', ') }}</div></td>
                                    <td>{{ $r['learners'] }}</td>
                                    <td>{{ $r['learners'] ? $r['with_results'] . ' / ' . $r['learners'] : '-' }}</td>
                                    <td>{{ $r['learners'] ? $r['class_teacher'] . ' / ' . $r['learners'] : '-' }}</td>
                                    <td>{{ $r['learners'] ? $r['head_teacher'] . ' / ' . $r['learners'] : '-' }}</td>
                                    <td>
                                        @if ($r['published'])
                                            <span class="sm-badge sm-badge-graduated">Published</span>
                                            <div class="sm-meta">{{ $pub->published_at?->format('d M, H:i') }}</div>
                                        @elseif ($pub && $pub->status === 'withdrawn')
                                            <span class="sm-badge sm-badge-suspended">Withdrawn</span>
                                        @else
                                            @switch($r['state'])
                                                @case('ready') <span class="sm-badge sm-badge-active">Ready</span> @break
                                                @case('warn') <span class="sm-badge sm-badge-transferred">Needs attention</span> @break
                                                @case('blocked') <span class="sm-badge sm-badge-suspended">No results yet</span> @break
                                                @default <span class="sm-meta">No learners</span>
                                            @endswitch
                                        @endif
                                    </td>
                                    <td class="sm-meta">
                                        @if ($r['block']) {{ $r['block'] }}
                                        @elseif ($r['warnings'])
                                            @foreach ($r['warnings'] as $w)<div>{{ $w }}</div>@endforeach
                                        @elseif ($r['published'])
                                            @if ($pub->notified_at) Parents told {{ $pub->notified_at->format('d M, H:i') }}: {{ $pub->notified_sms }} SMS, {{ $pub->notified_email }} email. @else Parents were not messaged. @endif
                                        @else Nothing missing. @endif
                                    </td>
                                    <td>
                                        @if ($r['published'])
                                            <div class="sm-actions">
                                                <button type="submit" form="resend-{{ $pub->id }}" class="sm-btn sm-btn-sm sm-btn-outline"
                                                        onclick="return confirm('Send the message to these parents again?')">Tell Parents Again</button>
                                                <button type="submit" form="withdraw-{{ $pub->id }}" class="sm-btn sm-btn-sm sm-btn-outline"
                                                        onclick="return confirm('Withdraw these report cards? Parents lose access until you publish again.')">Withdraw</button>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9"><div class="sm-empty"><h3>No classes yet</h3><p>Add classes and learners first.</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="sm-form-footer">
                    <button type="submit" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                        Review and Publish
                    </button>
                </div>
            </form>

            @foreach ($rows as $r)
                @if ($r['published'])
                    <form id="resend-{{ $r['publication']->id }}" method="POST" action="{{ route('reports.release.resend', $r['publication']) }}" style="display: none;">@csrf</form>
                    <form id="withdraw-{{ $r['publication']->id }}" method="POST" action="{{ route('reports.release.withdraw', $r['publication']) }}" style="display: none;">@csrf</form>
                @endif
            @endforeach

            <div class="sm-howto">
                <strong>How this works.</strong>
                Parents can open a term's report card for their child only after you publish that grade. Staff can always open report cards.
                A grade with no results cannot be published. A grade with gaps (missing comments, learners without results, learning areas not assessed) can be published once you confirm.
                Withdrawing a grade hides it from parents again at once.
            </div>

        </div>
    </div>

    <script>
        var all = document.getElementById('pickReady');
        if (all) all.addEventListener('change', function () {
            document.querySelectorAll('.pick:not(:disabled)').forEach(function (b) { if (b.dataset.ready === '1') b.checked = all.checked; });
        });
    </script>
</x-app-layout>
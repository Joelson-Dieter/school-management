<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Review Before Publishing</h1>
                    <p class="sm-subtitle">Term {{ $term }}, {{ $year }}. Nothing is published or sent until you confirm.</p>
                </div>
                <a href="{{ route('reports.release', ['term' => $term, 'year' => $year]) }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    Back
                </a>
            </div>

            @include('fees._alerts')

            @if ($skipped->isNotEmpty())
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div>Left out because they are already published or have no results: {{ $skipped->map(fn ($r) => $r['class']->name)->implode(', ') }}.</div>
                </div>
            @endif

            <div class="sm-stats">
                <div class="sm-stat"><div><p class="sm-stat-label">Grades to Publish</p><p class="sm-stat-value">{{ $rows->count() }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Learners</p><p class="sm-stat-value">{{ $learners }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Parents by SMS</p><p class="sm-stat-value">{{ $plan['sms']->count() }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Learners Unreachable</p><p class="sm-stat-value">{{ $plan['no_contact']->count() }}</p></div></div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>The Grades</h2><p>What is ready and what is missing</p></div></div>
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 760px;">
                        <thead><tr><th>Grade</th><th>Learners</th><th>With results</th><th>Comments (class / head)</th><th>Notes</th></tr></thead>
                        <tbody>
                            @foreach ($rows as $r)
                                <tr>
                                    <td><strong>{{ $r['class']->name }}</strong></td>
                                    <td>{{ $r['learners'] }}</td>
                                    <td>{{ $r['with_results'] }} / {{ $r['learners'] }}</td>
                                    <td>{{ $r['class_teacher'] }} / {{ $r['head_teacher'] }}</td>
                                    <td class="sm-meta">
                                        @forelse ($r['warnings'] as $w)<div>{{ $w }}</div>@empty <span class="sm-badge sm-badge-graduated">Nothing missing</span> @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>What Parents Will Get</h2><p>A real example, using the first parent in the list</p></div></div>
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
                        @if (! $sampleSms && ! $sampleEmail)
                            <p class="sm-meta" style="margin: 0;">Both messages are switched off under Message Wording, so parents will not be messaged.</p>
                        @endif
                        <p class="sm-hint" style="margin-top: 14px;">Wording is editable under Notifications, Message Wording. Parents already told about these grades earlier are not messaged twice.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('reports.release.publish') }}" class="sm-panel" style="margin-bottom: 0;">
                    @csrf
                    <input type="hidden" name="term" value="{{ $term }}">
                    <input type="hidden" name="year" value="{{ $year }}">
                    @foreach ($rows as $r)<input type="hidden" name="classes[]" value="{{ $r['class']->id }}">@endforeach

                    <div class="sm-panel-head"><div><h2>Confirm</h2><p>Parents can open these report cards as soon as you publish</p></div></div>
                    <div class="sm-panel-body">
                        <label class="sm-check" style="margin-bottom: 12px;">
                            <input type="checkbox" name="notify" value="1" checked>
                            Tell parents now ({{ $plan['sms']->count() }} by SMS, {{ $plan['email']->count() }} by email)
                        </label>

                        @if ($plan['no_contact']->isNotEmpty())
                            <p class="sm-hint" style="margin: 0 0 12px;">{{ $plan['no_contact']->count() }} {{ $plan['no_contact']->count() === 1 ? 'learner has' : 'learners have' }} no parent contact. Those families will not be told.</p>
                        @endif

                        @if ($hasWarnings)
                            <label class="sm-check" style="margin-top: 6px;">
                                <input type="checkbox" name="confirm" value="1">
                                I understand some grades still have gaps, and I want to publish anyway
                            </label>
                        @endif
                    </div>
                    <div class="sm-form-footer">
                        <a href="{{ route('reports.release', ['term' => $term, 'year' => $year]) }}" class="sm-btn sm-btn-outline">Cancel</a>
                        <button type="submit" class="sm-btn" onclick="return confirm(this.dataset.confirmMessage)" data-confirm-message="Publish the report cards for {{ $rows->count() }} {{ $rows->count() === 1 ? 'grade' : 'grades' }} now?">
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            Publish
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
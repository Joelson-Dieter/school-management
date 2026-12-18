<x-app-layout>
    @php
        [$label, $badge] = $plan->statusMeta();
        $cfg = config('lessons');
        $pick = fn (?array $keys, string $list) => collect($keys ?? [])->map(fn ($k) => $cfg[$list][$k] ?? $k)->implode(', ');
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">{{ $plan->title }}</h1>
                    <p class="sm-subtitle"><span class="sm-badge {{ $badge }}">{{ $label }}</span> &nbsp;{{ $plan->classLabel() }} &middot; {{ $plan->subject?->name }} &middot; {{ $plan->lesson_date->format('D, d M Y') }}</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('lessons.plans') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                        All Plans
                    </a>
                    @if ($owner)
                        <a href="{{ route('lessons.plans.edit', $plan) }}" class="sm-btn sm-btn-outline">Edit</a>
                        @if (in_array($plan->status, ['draft', 'returned'], true))
                            <form method="POST" action="{{ route('lessons.plans.submit', $plan) }}">@csrf
                                <button type="submit" class="sm-btn">{{ config('lessons.require_approval') ? 'Submit for Review' : 'Mark Ready' }}</button>
                            </form>
                        @endif
                        <a href="{{ route('lessons.records.create', ['plan' => $plan->id]) }}" class="sm-btn">Record Delivery</a>
                        <a href="{{ route('requisitions.create', ['lesson_plan' => $plan->id]) }}" class="sm-btn sm-btn-outline">Request Resources</a>
                    @endif
                    <button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print</button>
                </div>
            </div>

            @include('fees._alerts')

            @if ($plan->status === 'returned' && $plan->review_comment)
                <div class="sm-alert no-print">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div><strong>Returned by {{ $plan->reviewer?->name ?? 'the reviewer' }}:</strong> {{ $plan->review_comment }}</div>
                </div>
            @endif

            @if ($leader && $plan->status === 'submitted')
                <form method="POST" action="{{ route('lessons.plans.review', $plan) }}" class="sm-panel no-print">
                    @csrf
                    <div class="sm-panel-head"><div><h2>Review This Plan</h2><p>Submitted {{ $plan->submitted_at?->diffForHumans() }} by {{ $plan->teacher?->user?->name }}</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-field">
                            <label for="comment" class="sm-label">Comment (required if you return it)</label>
                            <textarea id="comment" name="comment" rows="2" maxlength="500" class="sm-input @error('comment') sm-input-error @enderror">{{ old('comment') }}</textarea>
                            @error('comment') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="sm-form-footer">
                        <button type="submit" name="decision" value="return" class="sm-btn sm-btn-outline">Return for Changes</button>
                        <button type="submit" name="decision" value="approve" class="sm-btn">Approve</button>
                    </div>
                </form>
            @endif

            <div class="sm-doc">
                <div class="sm-doc-head">
                    <div><h2>{{ config('app.name', 'School Management') }}</h2><p>Lesson Plan</p></div>
                    <div class="sm-doc-title"><h2 style="font-size: 16px;">{{ $plan->lesson_date->format('d M Y') }}</h2><p>Term {{ $plan->term }}, {{ $plan->year }}</p></div>
                </div>

                <div class="sm-doc-body">
                    <div class="sm-doc-meta" style="grid-template-columns: repeat(4, 1fr);">
                        <div><p class="sm-detail-label">Teacher</p><p class="sm-detail-value">{{ $plan->teacher?->user?->name }}</p></div>
                        <div><p class="sm-detail-label">Grade</p><p class="sm-detail-value">{{ $plan->classLabel() }}</p></div>
                        <div><p class="sm-detail-label">Learning area</p><p class="sm-detail-value">{{ $plan->subject?->name }}</p></div>
                        <div><p class="sm-detail-label">Time</p><p class="sm-detail-value">{{ $plan->timeSlot ? $plan->timeSlot->label : '-' }} ({{ $plan->duration }} min)</p></div>
                        <div style="grid-column: span 2;"><p class="sm-detail-label">Strand</p><p class="sm-detail-value">{{ $plan->strand ? trim(($plan->strand->number ?? '') . ' ' . $plan->strand->name) : '-' }}</p></div>
                        <div style="grid-column: span 2;"><p class="sm-detail-label">Sub-strand</p><p class="sm-detail-value">{{ $plan->subStrand ? trim(($plan->subStrand->code ?? '') . ' ' . $plan->subStrand->name) : '-' }}</p></div>
                    </div>

                    @if ($plan->learning_outcomes)<div class="sm-lp-block" style="margin-top: 0;"><h4>Specific learning outcomes</h4><p>{{ $plan->learning_outcomes }}</p></div>@endif
                    @if ($plan->key_inquiry_questions)<div class="sm-lp-block"><h4>Key inquiry questions</h4><p>{{ $plan->key_inquiry_questions }}</p></div>@endif

                    @if ($plan->competencies || $plan->learning_values || $plan->pcis)
                        <div class="sm-lp-block">
                            <h4>Competencies, values and PCIs</h4>
                            @if ($plan->competencies)<p><strong>Core competencies:</strong> {{ $pick($plan->competencies, 'competencies') }}</p>@endif
                            @if ($plan->learning_values)<p><strong>Values:</strong> {{ $pick($plan->learning_values, 'values') }}</p>@endif
                            @if ($plan->pcis)<p><strong>PCIs:</strong> {{ $pick($plan->pcis, 'pcis') }}</p>@endif
                        </div>
                    @endif

                    @if ($plan->resources)<div class="sm-lp-block"><h4>Learning resources</h4><p>{{ $plan->resources }}</p></div>@endif
                    @if ($plan->organisation)<div class="sm-lp-block"><h4>Organisation of learning</h4><p>{{ $plan->organisation }}</p></div>@endif

                    <div class="sm-lp-block">
                        <h4>Lesson steps</h4>
                        <table class="sm-lp-table">
                            <thead><tr><th style="width: 130px;">Stage</th><th>Teacher activity</th><th>Learner activity</th><th style="width: 70px;">Minutes</th></tr></thead>
                            <tbody>
                                @if ($plan->introduction)
                                    <tr><td><strong>Introduction</strong></td><td colspan="2">{{ $plan->introduction }}</td><td>{{ $plan->introduction_minutes }}</td></tr>
                                @endif
                                @foreach ($plan->development ?? [] as $i => $step)
                                    <tr><td><strong>Step {{ $i + 1 }}</strong></td><td>{{ $step['activity'] ?? '' }}</td><td>{{ $step['learners'] ?? '' }}</td><td>{{ $step['minutes'] ?? '' }}</td></tr>
                                @endforeach
                                @if ($plan->conclusion)
                                    <tr><td><strong>Conclusion</strong></td><td colspan="2">{{ $plan->conclusion }}</td><td>{{ $plan->conclusion_minutes }}</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    @if ($plan->assessment)<div class="sm-lp-block"><h4>Assessment</h4><p>{{ $plan->assessment }}</p></div>@endif
                    @if ($plan->extended_activities)<div class="sm-lp-block"><h4>Extended activities</h4><p>{{ $plan->extended_activities }}</p></div>@endif

                    <div class="sm-sign" style="grid-template-columns: repeat(2, 1fr);">
                        <div>Teacher's signature</div>
                        <div>Reviewed by: {{ $plan->status === 'approved' ? ($plan->reviewer?->name ?? 'Approved') : '' }}</div>
                    </div>
                </div>
            </div>

            {{-- Deliveries --}}
            <div class="sm-panel no-print">
                <div class="sm-panel-head"><div><h2>Delivery</h2><p>Times this plan was taught</p></div></div>
                @forelse ($records as $r)
                    @php [$rl, $rb] = $r->statusMeta(); @endphp
                    <div class="sm-kv" style="padding: 12px 24px;">
                        <span>
                            <a href="{{ $owner ? route('lessons.records.edit', $r) : '#' }}" style="color: var(--sm-primary); font-weight: 600; text-decoration: none;">{{ $r->lesson_date->format('D, d M Y') }}</a>
                            <br><small>{{ $r->covered ? \Illuminate\Support\Str::limit($r->covered, 120) : '' }}</small>
                        </span>
                        <span><span class="sm-badge {{ $rb }}">{{ $rl }}</span> {{ $r->coverage }}%</span>
                    </div>
                @empty
                    <div class="sm-panel-body"><p class="sm-meta" style="margin: 0;">Not recorded yet. After teaching, use <strong>Record Delivery</strong>.</p></div>
                @endforelse
            </div>

            @if ($owner)
                <details class="sm-panel no-print">
                    <summary class="sm-panel-summary">Copy this plan to another date or section</summary>
                    <form method="POST" action="{{ route('lessons.plans.copy', $plan) }}" class="sm-inline-form" style="border-bottom: none;">
                        @csrf
                        <div class="sm-grid-2">
                            <div class="sm-field"><label class="sm-label">New date</label><input type="date" name="date" required class="sm-input"></div>
                            <div class="sm-field">
                                <label class="sm-label">Section</label>
                                <select name="section_id" class="sm-input">
                                    <option value="">Same as this plan</option>
                                    @foreach ($sections as $s)<option value="{{ $s->id }}">{{ $plan->schoolClass?->name }} {{ $s->name }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        <div class="sm-inline-actions"><button type="submit" class="sm-btn">Copy Plan</button></div>
                    </form>
                </details>
            @endif

        </div>
    </div>
</x-app-layout>
<x-app-layout>
    @php
        $routeParams = ['subject' => $subject->id, 'token' => $token] + $ctx;
        $t           = $plan['totals'] ?? null;
        $actionable  = $t ? ($t['strands_new'] + $t['subs_new'] + $t['subs_updated'] + $t['strands_updated']) : 0;
        $labels      = ['code' => 'code', 'name' => 'name', 'suggested_lessons' => 'lessons',
                        'learning_outcomes' => 'outcomes', 'key_inquiry_questions' => 'questions',
                        'learning_experiences' => 'activities'];
        $shown       = array_slice($parsed['errors'], 0, 100);
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Check Your File</h1>
                    <p class="sm-subtitle">{{ $subject->name }} &middot; {{ $subject->level_label }}</p>
                </div>
                <a href="{{ route('curriculum.import', ['subject' => $subject->id] + $ctx) }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Upload a different file
                </a>
            </div>

            @include('fees._alerts')

            @if (! empty($parsed['ignored']))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>These columns were not recognised and were ignored: {{ implode(', ', $parsed['ignored']) }}.</div>
                </div>
            @endif

            @if (! $parsed['ok'])

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>{{ count($parsed['errors']) }} {{ count($parsed['errors']) === 1 ? 'problem' : 'problems' }} found</h2>
                            <p>Nothing was imported. Fix these in your file and upload it again.</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 560px;">
                            <thead>
                                <tr>
                                    <th style="width: 110px;">Row</th>
                                    <th>Problem</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($shown as $e)
                                    <tr>
                                        <td><strong>{{ $e['row'] ? 'Row ' . $e['row'] : 'File' }}</strong></td>
                                        <td>{{ $e['message'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="sm-footer">
                        <p>
                            @if (count($parsed['errors']) > count($shown))
                                Showing the first {{ count($shown) }} of {{ count($parsed['errors']) }} problems.
                            @else
                                Row numbers match the rows in your spreadsheet, where the headings are row 1.
                            @endif
                        </p>
                        <a href="{{ route('curriculum.import', ['subject' => $subject->id] + $ctx) }}" class="sm-btn">Upload a Corrected File</a>
                    </div>
                </div>

            @else

                <div class="sm-stats">
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">New Strands</p>
                        <p class="sm-stat-value">{{ $t['strands_new'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">New Sub-strands</p>
                        <p class="sm-stat-value">{{ $t['subs_new'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">{{ $mode === 'update' ? 'To Update' : 'Already There' }}</p>
                        <p class="sm-stat-value">{{ $mode === 'update' ? $t['subs_updated'] : $t['subs_skipped'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Rows Read</p>
                        <p class="sm-stat-value">{{ $parsed['rows'] }}</p>
                    </div></div>
                </div>

                @if ($isAdmin)
                    <div class="sm-tabs">
                        <a href="{{ route('curriculum.preview', $routeParams + ['mode' => 'skip']) }}"
                           class="sm-tab {{ $mode === 'skip' ? 'is-active' : '' }}">Keep existing sub-strands</a>
                        <a href="{{ route('curriculum.preview', $routeParams + ['mode' => 'update']) }}"
                           class="sm-tab {{ $mode === 'update' ? 'is-active' : '' }}">Update existing from the file</a>
                    </div>
                @endif

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>What Will Happen</h2>
                            <p>Review this, then confirm below. Nothing has been saved yet.</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 860px;">
                            <thead>
                                <tr>
                                    <th>Strand / sub-strand</th>
                                    <th>Lessons</th>
                                    <th>Outcomes</th>
                                    <th>Result</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($plan['items'] as $item)
                                    <tr class="sm-grp">
                                        <td colspan="3">
                                            {{ $item['number'] !== '' ? $item['number'] . ' ' : '' }}{{ $item['name'] }}
                                            <span style="font-weight: 500; opacity: .8;">
                                                &middot; {{ $item['class_name'] ?? 'All grades in this level' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="sm-badge {{ $item['is_new'] ? 'sm-badge-active' : 'sm-badge-graduated' }}">
                                                {{ $item['is_new'] ? 'New strand' : 'Already exists' }}
                                            </span>
                                        </td>
                                    </tr>

                                    @foreach ($item['subs'] as $sub)
                                        <tr>
                                            <td style="padding-left: 32px;">
                                                <strong>{{ trim(($sub['code'] !== '' ? $sub['code'] . ' ' : '') . $sub['name']) }}</strong>
                                                <div class="sm-meta">Row {{ $sub['row'] }}</div>
                                            </td>
                                            <td>{{ $sub['lessons'] ?: '-' }}</td>
                                            <td class="sm-meta">
                                                {{ $sub['outcomes'] !== '' ? \Illuminate\Support\Str::limit(str_replace("\n", ' ', $sub['outcomes']), 90) : '-' }}
                                            </td>
                                            <td>
                                                @if ($sub['action'] === 'create')
                                                    <span class="sm-badge sm-badge-active">New</span>
                                                @elseif ($sub['action'] === 'update')
                                                    <span class="sm-badge sm-badge-transferred">Will update</span>
                                                    <div class="sm-meta">{{ collect(array_keys($sub['changes']))->map(fn ($k) => $labels[$k] ?? $k)->implode(', ') }}</div>
                                                @elseif ($sub['action'] === 'same')
                                                    <span class="sm-badge sm-badge-suspended">No change</span>
                                                @else
                                                    <span class="sm-badge sm-badge-suspended">Exists, kept</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach

                                    @if (empty($item['subs']))
                                        <tr class="sm-muted-row">
                                            <td colspan="4" style="padding-left: 32px;">No sub-strands for this strand in the file.</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <form method="POST" action="{{ route('curriculum.commit', $routeParams) }}">
                        @csrf
                        <input type="hidden" name="mode" value="{{ $mode }}">

                        <div class="sm-form-footer">
                            <a href="{{ route('curriculum.import', ['subject' => $subject->id] + $ctx) }}" class="sm-btn sm-btn-outline">Cancel</a>

                            @if ($actionable > 0)
                                <button type="submit" class="sm-btn">
                                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Confirm and Import
                                </button>
                            @else
                                <span class="sm-meta" style="align-self: center;">Everything in this file already exists, so there is nothing to import.</span>
                            @endif
                        </div>
                    </form>
                </div>

            @endif

        </div>
    </div>
</x-app-layout>
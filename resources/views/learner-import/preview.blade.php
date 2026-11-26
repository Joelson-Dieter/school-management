<x-app-layout>
    @php
        $params   = ['token' => $token] + $query;
        $t        = $plan['totals'] ?? null;
        $problems = $plan ? array_values(array_filter($plan['rows'], fn ($r) => $r['errors'] || $r['warnings'])) : [];
        $shownRows = $plan ? array_slice($plan['rows'], 0, 150) : [];
        $canConfirm = $plan && $plan['blocking'] === 0 && $t['create'] > 0;
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Check Your File</h1>
                    <p class="sm-subtitle">Nothing has been saved. Review the list, fix any problems, then confirm.</p>
                </div>
                <a href="{{ route('learners.import') }}" class="sm-btn sm-btn-outline">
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

            {{-- ===== Options (change them and the preview updates) ===== --}}
            <form method="GET" action="{{ route('learners.preview', ['token' => $token]) }}" class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Import Options</h2>
                        <p>Change anything here and click Update Preview. The file is not uploaded again.</p>
                    </div>
                </div>

                <div class="sm-panel-body">
                    <div class="sm-form-grid">

                        <div class="sm-field sm-field-wide">
                            <label for="section_id" class="sm-label">Default class (for rows with no Grade or Section)</label>
                            <select id="section_id" name="section_id" class="sm-input">
                                <option value="">No default</option>
                                @foreach ($classes as $class)
                                    @if ($class->sections->isNotEmpty())
                                        <optgroup label="{{ $class->name }}">
                                            @foreach ($class->sections as $section)
                                                <option value="{{ $section->id }}" @selected(($opts['section_id'] ?? null) === $section->id)>{{ $class->name }} {{ $section->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="sm-field">
                            <label for="bad" class="sm-label">If a row has a problem</label>
                            <select id="bad" name="bad" class="sm-input">
                                <option value="error" @selected($opts['bad'] === 'error')>Stop: fix the file first</option>
                                <option value="skip" @selected($opts['bad'] === 'skip')>Import the valid rows, skip the rest</option>
                            </select>
                        </div>

                        <div class="sm-field">
                            <label for="dups" class="sm-label">Same name and birth date as an existing learner</label>
                            <select id="dups" name="dups" class="sm-input">
                                <option value="block" @selected($opts['dups'] === 'block')>Treat as a problem (recommended)</option>
                                <option value="allow" @selected($opts['dups'] === 'allow')>Allow possible duplicates</option>
                            </select>
                        </div>

                        <div class="sm-field">
                            <span class="sm-label">Also</span>
                            <input type="hidden" name="gen" value="0">
                            <label class="sm-check"><input type="checkbox" name="gen" value="1" @checked($opts['gen'])> Generate blank admission numbers</label>
                        </div>

                        <div class="sm-field">
                            <span class="sm-label">&nbsp;</span>
                            <label class="sm-check"><input type="checkbox" name="parents" value="1" @checked($opts['parents'])> Create parent logins</label>
                        </div>

                        <div class="sm-field">
                            <span class="sm-label">&nbsp;</span>
                            <label class="sm-check"><input type="checkbox" name="invoices" value="1" @checked($opts['invoices'])> Generate this term's invoices</label>
                        </div>

                    </div>
                </div>

                <div class="sm-form-footer">
                    <button type="submit" class="sm-btn sm-btn-outline">Update Preview</button>
                </div>
            </form>

            @if (! $parsed['ok'])

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>The file cannot be read</h2>
                            <p>Nothing was imported</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        @foreach ($parsed['errors'] as $message)
                            <div class="sm-issue"><span class="sm-badge sm-badge-active">Problem</span><span>{{ $message }}</span></div>
                        @endforeach
                    </div>
                    <div class="sm-form-footer">
                        <a href="{{ route('learners.import') }}" class="sm-btn">Upload a Corrected File</a>
                    </div>
                </div>

            @else

                <div class="sm-stats">
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Will Be Admitted</p>
                        <p class="sm-stat-value">{{ $t['create'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Already Admitted</p>
                        <p class="sm-stat-value">{{ $t['exists'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Rows With Problems</p>
                        <p class="sm-stat-value">{{ $t['errors'] + $t['skipped'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Warnings</p>
                        <p class="sm-stat-value">{{ $t['warnings'] }}</p>
                    </div></div>
                </div>

                {{-- ===== Problems ===== --}}
                @if ($problems)
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div class="sm-panel-head-row">
                                <div>
                                    <h2>{{ $plan['blocking'] > 0 ? 'Fix These First' : 'Problems and Warnings' }}</h2>
                                    <p>
                                        @if ($plan['blocking'] > 0)
                                            {{ $plan['blocking'] }} {{ $plan['blocking'] === 1 ? 'row has' : 'rows have' }} problems, so nothing can be imported yet.
                                        @elseif ($t['skipped'] > 0)
                                            {{ $t['skipped'] }} {{ $t['skipped'] === 1 ? 'row' : 'rows' }} with problems will be skipped. The rest will be admitted.
                                        @else
                                            Warnings do not stop the import.
                                        @endif
                                    </p>
                                </div>
                                @if ($t['errors'] + $t['skipped'] > 0)
                                    <a href="{{ route('learners.rejects', $params) }}" class="sm-btn sm-btn-sm sm-btn-light">Download rows to fix</a>
                                @endif
                            </div>
                        </div>

                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 760px;">
                                <thead>
                                    <tr>
                                        <th style="width: 90px;">Row</th>
                                        <th style="width: 220px;">Learner</th>
                                        <th>What is wrong</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (array_slice($problems, 0, 200) as $r)
                                        <tr>
                                            <td><strong>Row {{ $r['row'] }}</strong></td>
                                            <td>{{ $r['name'] ?: ($r['adm'] ?: '(no name)') }}</td>
                                            <td>
                                                @foreach ($r['errors'] as $m)
                                                    <div class="sm-issue"><span class="sm-badge sm-badge-active">Problem</span><span>{{ $m }}</span></div>
                                                @endforeach
                                                @foreach ($r['warnings'] as $m)
                                                    <div class="sm-issue"><span class="sm-badge sm-badge-transferred">Warning</span><span>{{ $m }}</span></div>
                                                @endforeach
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="sm-footer">
                            <p>
                                @if (count($problems) > 200)
                                    Showing the first 200 of {{ count($problems) }} rows. Row numbers match your spreadsheet, where the headings are row 1.
                                @else
                                    Row numbers match your spreadsheet, where the headings are row 1.
                                @endif
                            </p>
                        </div>
                    </div>
                @endif

                {{-- ===== Class capacity ===== --}}
                @if ($plan['capacity'])
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Classes After the Import</h2>
                                <p>How full each section will be</p>
                            </div>
                        </div>
                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 620px;">
                                <thead>
                                    <tr>
                                        <th>Section</th>
                                        <th>Now</th>
                                        <th>Adding</th>
                                        <th>After</th>
                                        <th>Capacity</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($plan['capacity'] as $c)
                                        <tr>
                                            <td><strong>{{ $c['class'] }} {{ $c['section']->name }}</strong></td>
                                            <td>{{ $c['current'] }}</td>
                                            <td>+{{ $c['adding'] }}</td>
                                            <td class="{{ $c['over'] ? 'sm-over' : '' }}">{{ $c['current'] + $c['adding'] }}</td>
                                            <td>{{ $c['capacity'] }}</td>
                                            <td>
                                                @if ($c['over'])
                                                    <span class="sm-badge sm-badge-active">Over capacity</span>
                                                @else
                                                    <span class="sm-badge sm-badge-graduated">OK</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- ===== Parent logins and invoices ===== --}}
                @if ($plan['parents'] || $plan['invoices'])
                    <div class="sm-steps-2" style="margin-bottom: 24px;">

                        @if ($plan['parents'])
                            @php $p = $plan['parents']; @endphp
                            <div class="sm-panel" style="margin-bottom: 0;">
                                <div class="sm-panel-head">
                                    <div>
                                        <h2>Parent Logins</h2>
                                        <p>Created when you confirm</p>
                                    </div>
                                </div>
                                <div class="sm-panel-body">
                                    <div class="sm-kv"><span>New parent accounts</span><span>{{ $p['new'] }}</span></div>
                                    <div class="sm-kv"><span>Existing parents linked to the new learners</span><span>{{ $p['link'] }}</span></div>
                                    <div class="sm-kv"><span>Learners with no guardian email (no login)</span><span>{{ $p['no_email'] }}</span></div>
                                    @if ($p['blocked'])
                                        <div class="sm-note">
                                            {{ count($p['blocked']) }} {{ count($p['blocked']) === 1 ? 'email belongs' : 'emails belong' }} to a staff or other non-parent account and will not be linked:
                                            {{ implode(', ', array_slice($p['blocked'], 0, 5)) }}.
                                        </div>
                                    @endif
                                    @if ($p['new'] > 0)
                                        <p class="sm-hint" style="margin-top: 12px;">You download the generated passwords once, after the import. Parents can change them from their profile.</p>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if ($plan['invoices'])
                            @php $inv = $plan['invoices']; @endphp
                            <div class="sm-panel" style="margin-bottom: 0;">
                                <div class="sm-panel-head">
                                    <div>
                                        <h2>Fee Invoices</h2>
                                        <p>Term {{ $inv['term'] }}, {{ $inv['year'] }}</p>
                                    </div>
                                </div>
                                <div class="sm-panel-body">
                                    @foreach ($inv['classes'] as $c)
                                        <div class="sm-kv">
                                            <span>{{ $c['name'] }} ({{ $c['learners'] }})</span>
                                            <span>
                                                @if ($c['ready'])
                                                    KES {{ number_format($c['total'], 2) }} each
                                                @else
                                                    <span class="sm-badge sm-badge-suspended">No fee structure</span>
                                                @endif
                                            </span>
                                        </div>
                                    @endforeach
                                    @if ($inv['missing'] > 0)
                                        <p class="sm-hint" style="margin-top: 12px;">
                                            {{ $inv['missing'] }} {{ $inv['missing'] === 1 ? 'learner has' : 'learners have' }} no invoice because their grade has no Term {{ $inv['term'] }} fee structure yet.
                                            Create it under Fees, then generate invoices from there.
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endif

                    </div>
                @endif

                {{-- ===== The learners ===== --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>The Learners</h2>
                            <p>{{ $t['rows'] }} {{ $t['rows'] === 1 ? 'row' : 'rows' }} read{{ $t['generated'] ? ', ' . $t['generated'] . ' admission numbers will be generated' : '' }}</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 900px;">
                            <thead>
                                <tr>
                                    <th>Row</th>
                                    <th>Admission No</th>
                                    <th>Learner</th>
                                    <th>Born</th>
                                    <th>Class</th>
                                    <th>Guardian</th>
                                    <th>Result</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($shownRows as $r)
                                    <tr>
                                        <td>{{ $r['row'] }}</td>
                                        <td>
                                            <strong>{{ $r['adm'] ?: '-' }}</strong>
                                            @if ($r['generated'] && $r['action'] === 'create')
                                                <div class="sm-meta">generated</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="sm-name">{{ $r['name'] ?: '-' }}</div>
                                            <div class="sm-meta">{{ $r['gender'] ? ucfirst($r['gender']) : '' }}</div>
                                        </td>
                                        <td>{{ $r['dob']?->format('d M Y') ?? '-' }}</td>
                                        <td>{{ $r['section'] ? trim(($r['class']?->name ?? '') . ' ' . $r['section']->name) : '-' }}</td>
                                        <td>
                                            <div>{{ $r['guardian'] ?: '-' }}</div>
                                            <div class="sm-meta">{{ $r['phone'] }}</div>
                                        </td>
                                        <td>
                                            @switch($r['action'])
                                                @case('create') <span class="sm-badge sm-badge-active">Will be admitted</span> @break
                                                @case('skip_exists') <span class="sm-badge sm-badge-graduated" title="{{ $r['note'] }}">Already admitted</span> @break
                                                @case('skip_bad') <span class="sm-badge sm-badge-suspended">Skipped</span> @break
                                                @default <span class="sm-badge sm-badge-transferred">Problem</span>
                                            @endswitch
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($t['rows'] > 150)
                        <div class="sm-footer">
                            <p>Showing the first 150 of {{ $t['rows'] }} rows. Every row is included in the import.</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('learners.commit', ['token' => $token]) }}"
                          onsubmit="return confirm('Admit {{ $t['create'] }} {{ $t['create'] === 1 ? 'learner' : 'learners' }} now?')">
                        @csrf
                        <input type="hidden" name="section_id" value="{{ $opts['section_id'] }}">
                        <input type="hidden" name="gen" value="{{ $opts['gen'] ? 1 : 0 }}">
                        <input type="hidden" name="bad" value="{{ $opts['bad'] }}">
                        <input type="hidden" name="dups" value="{{ $opts['dups'] }}">
                        <input type="hidden" name="parents" value="{{ $opts['parents'] ? 1 : 0 }}">
                        <input type="hidden" name="invoices" value="{{ $opts['invoices'] ? 1 : 0 }}">

                        <div class="sm-form-footer">
                            <a href="{{ route('learners.import') }}" class="sm-btn sm-btn-outline">Cancel</a>

                            @if ($canConfirm)
                                <button type="submit" class="sm-btn">
                                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Admit {{ $t['create'] }} {{ $t['create'] === 1 ? 'Learner' : 'Learners' }}
                                </button>
                            @elseif ($plan['blocking'] > 0)
                                <span class="sm-meta" style="align-self: center;">Fix the {{ $plan['blocking'] }} {{ $plan['blocking'] === 1 ? 'problem' : 'problems' }} above, or choose to skip problem rows.</span>
                            @else
                                <span class="sm-meta" style="align-self: center;">Everyone in this file is already admitted, so there is nothing to import.</span>
                            @endif
                        </div>
                    </form>
                </div>

            @endif

        </div>
    </div>
</x-app-layout>
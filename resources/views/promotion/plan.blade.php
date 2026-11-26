@php
    use App\Support\Promoter;

    $t       = $plan['totals'];
    $in      = $plan['input'];
    $year    = $plan['year'];
    $moving  = $t['promote'] + $t['repeat'] + $t['graduate'] + $t['leave'];
    $leaving = $t['graduate'] + $t['leave'];
    $canGo   = $plan['blocking'] === 0 && $moving > 0;
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Promote Classes: {{ $year }} to {{ $year + 1 }}</h1>
                    <p class="sm-subtitle">Set where each class goes and check every learner. Nothing is saved until you confirm at the bottom.</p>
                </div>
                <a href="{{ route('promotion.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back
                </a>
            </div>

            @include('fees._alerts')

            <form method="POST" action="{{ route('promotion.plan.save') }}">
                @csrf

                {{-- ===== Summary ===== --}}
                <div class="sm-stats">
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Will Move Up</p>
                        <p class="sm-stat-value">{{ $t['promote'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Will Graduate</p>
                        <p class="sm-stat-value">{{ $t['graduate'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Repeat / Leave / Held</p>
                        <p class="sm-stat-value">{{ $t['repeat'] }} / {{ $t['leave'] }} / {{ $t['hold'] }}</p>
                    </div></div>
                    <div class="sm-stat"><div>
                        <p class="sm-stat-label">Fees Carried Over (KES)</p>
                        <p class="sm-stat-value" style="font-size: 26px;">{{ number_format($t['carried'], 2) }}</p>
                    </div></div>
                </div>

                @if ($plan['blocking'] > 0)
                    <div class="sm-alert">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                        <div>
                            <strong>{{ $plan['blocking'] }} {{ $plan['blocking'] === 1 ? 'problem needs' : 'problems need' }} fixing before you can confirm:</strong>
                            <ul>
                                @foreach ($plan['issues'] as $classId => $list)
                                    @foreach ($list as $message)
                                        <li>{{ $plan['ladder']->firstWhere('id', $classId)?->name }}: {{ $message }}</li>
                                    @endforeach
                                @endforeach
                                @php $errored = collect($plan['entries'])->filter(fn ($e) => $e['error'])->take(8); @endphp
                                @foreach ($errored as $e)
                                    <li>{{ $e['student']->full_name }} ({{ $e['from_class']->name }} {{ $e['from_section']->name }}): {{ $e['error'] }}</li>
                                @endforeach
                                @if (collect($plan['entries'])->filter(fn ($e) => $e['error'])->count() > 8)
                                    <li>and more. Open the learner lists below.</li>
                                @endif
                            </ul>
                        </div>
                    </div>
                @endif

                @foreach ($plan['warnings'] as $warning)
                    <div class="sm-note" style="margin: 0 0 12px;">{{ $warning }}</div>
                @endforeach

                {{-- ===== 1. Where each class goes ===== --}}
                <div class="sm-panel" style="margin-top: 24px;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>1. Where Each Class Goes</h2>
                            <p>The next grade is chosen for you. The top grade graduates. Change anything that is wrong.</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 940px;">
                            <thead>
                                <tr>
                                    <th>Class</th>
                                    <th>Learners</th>
                                    <th style="min-width: 240px;">Goes to</th>
                                    <th style="min-width: 190px;">Sections</th>
                                    <th>Result</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($plan['ladder'] as $c)
                                    @php
                                        $rule   = $plan['rules'][$c->id];
                                        $group  = $plan['groups']->get($c->id, collect());
                                        $count  = $plan['counts'][$c->id] ?? 0;
                                        $by     = $group->countBy('action');
                                    @endphp
                                    <tr>
                                        <td>
                                            <strong>{{ $c->name }}</strong>
                                            <div class="sm-meta">{{ $c->sections->sortBy('name', SORT_NATURAL)->pluck('name')->implode(', ') ?: 'no sections' }}</div>
                                        </td>
                                        <td>{{ $count }}</td>
                                        <td>
                                            <select name="classes[{{ $c->id }}][dest]" class="sm-input @if (! empty($plan['issues'][$c->id])) sm-input-error @endif">
                                                <option value="" @selected($rule['dest'] === '')>Choose where they go...</option>
                                                @foreach ($plan['ladder'] as $d)
                                                    @if ($d->id !== $c->id)
                                                        <option value="{{ $d->id }}" @selected($rule['dest'] === (string) $d->id)>
                                                            {{ $d->name }}{{ $c->ordinal !== null && $d->ordinal === $c->ordinal + 1 ? ' (next grade)' : '' }}
                                                        </option>
                                                    @endif
                                                @endforeach
                                                <option value="graduate" @selected($rule['dest'] === 'graduate')>Graduate: leaves the school</option>
                                                <option value="stay" @selected($rule['dest'] === 'stay')>Stay in {{ $c->name }} (repeat)</option>
                                            </select>
                                            @foreach (($plan['issues'][$c->id] ?? []) as $message)
                                                <div class="sm-plan-err">{{ $message }}</div>
                                            @endforeach
                                        </td>
                                        <td>
                                            <select name="classes[{{ $c->id }}][sections]" class="sm-input">
                                                <option value="same" @selected($rule['sections'] === 'same')>Same section name</option>
                                                <option value="spread" @selected($rule['sections'] === 'spread')>Spread evenly</option>
                                            </select>
                                        </td>
                                        <td>
                                            @if ($count === 0)
                                                <span class="sm-meta">Empty class</span>
                                            @else
                                                @foreach (['promote', 'graduate', 'repeat', 'leave', 'hold', 'done', 'blocked'] as $a)
                                                    @if (($by[$a] ?? 0) > 0)
                                                        <span class="sm-badge {{ Promoter::ACTIONS[$a][1] }}" style="margin: 1px 2px 1px 0;">{{ $by[$a] }} {{ strtolower(Promoter::ACTIONS[$a][0]) }}</span>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ===== 2. Options ===== --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>2. Fees and Options</h2>
                            <p>Balances are never changed by promotion: unpaid invoices stay open and show as brought forward</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-form-grid">

                            <div class="sm-field">
                                <label for="year" class="sm-label">Year being closed</label>
                                <input type="number" id="year" name="year" min="2020" max="2100" value="{{ $year }}" class="sm-input">
                            </div>

                            <div class="sm-field sm-field-half">
                                <label for="hold_over" class="sm-label">Hold back learners who owe more than (KES)</label>
                                <input type="number" id="hold_over" name="hold_over" min="0" step="100" value="{{ $in['hold_over'] }}" class="sm-input">
                                <p class="sm-hint">0 means nobody is held back for fees. Held learners stay in their class unchanged, and you can promote them later by running this again. They are not held if they are graduating.</p>
                            </div>

                            <div class="sm-field sm-field-wide">
                                <label class="sm-check">
                                    <input type="checkbox" name="invoices" value="1" @checked($in['invoices'])>
                                    Also generate Term 1 {{ $year + 1 }} invoices for learners who move up or repeat (where the grade has a fee structure)
                                </label>
                            </div>

                        </div>

                        @if ($plan['invoices'])
                            @php $inv = $plan['invoices']; @endphp
                            <div class="sm-note" style="margin-top: 18px;">
                                @if (empty($inv['classes']))
                                    Nobody continues, so there are no invoices to create.
                                @else
                                    <strong>Term 1 {{ $inv['year'] }} invoices:</strong>
                                    {{ $inv['ready'] }} will be created.
                                    @if ($inv['missing'] > 0)
                                        {{ $inv['missing'] }} {{ $inv['missing'] === 1 ? 'learner has' : 'learners have' }} no invoice because their grade has no Term 1 {{ $inv['year'] }} fee structure:
                                        {{ collect($inv['classes'])->where('ready', false)->pluck('name')->implode(', ') }}. Create it under Fees, then generate invoices there.
                                    @endif
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="sm-form-footer">
                        <button type="submit" class="sm-btn sm-btn-outline">Update Preview</button>
                    </div>
                </div>

                {{-- ===== Capacity ===== --}}
                @if ($plan['capacity'])
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Classes After Promotion</h2>
                                <p>How full each new section will be</p>
                            </div>
                        </div>
                        <div class="sm-table-wrap">
                            <table class="sm-table" style="min-width: 620px;">
                                <thead>
                                    <tr><th>Section</th><th>Staying</th><th>Arriving</th><th>After</th><th>Capacity</th><th></th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($plan['capacity'] as $c)
                                        <tr>
                                            <td><strong>{{ $c['class'] }} {{ $c['section']->name }}</strong></td>
                                            <td>{{ $c['staying'] }}</td>
                                            <td>+{{ $c['arriving'] }}</td>
                                            <td class="{{ $c['over'] ? 'sm-over' : '' }}">{{ $c['after'] }}</td>
                                            <td>{{ $c['capacity'] }}</td>
                                            <td>
                                                <span class="sm-badge {{ $c['over'] ? 'sm-badge-active' : 'sm-badge-graduated' }}">{{ $c['over'] ? 'Over capacity' : 'OK' }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- ===== 3. Learners ===== --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>3. The Learners</h2>
                            <p>Open a class to check each learner or make an exception. Then click Update Preview.</p>
                        </div>
                    </div>

                    @foreach ($plan['ladder'] as $c)
                        @php
                            $group = $plan['groups']->get($c->id, collect());
                            $open  = ! empty($plan['issues'][$c->id]) || $group->contains(fn ($e) => $e['error']);
                        @endphp

                        @if ($group->isNotEmpty())
                            <details {{ $open ? 'open' : '' }} style="border-top: 1px solid var(--sm-border);">
                                <summary class="sm-panel-summary">
                                    {{ $c->name }} &middot; {{ $group->count() }} {{ $group->count() === 1 ? 'learner' : 'learners' }}
                                    @if ($group->contains(fn ($e) => $e['balance'] > 0))
                                        &middot; owing KES {{ number_format($group->sum('balance'), 2) }}
                                    @endif
                                </summary>

                                <div class="sm-table-wrap">
                                    <table class="sm-table" style="min-width: 900px;">
                                        <thead>
                                            <tr>
                                                <th>Learner</th>
                                                <th>Now</th>
                                                <th class="sm-num">Owes (KES)</th>
                                                <th>Plan</th>
                                                <th style="min-width: 190px;">Exception</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($group as $e)
                                                @php [$label, $badge] = Promoter::ACTIONS[$e['action']]; @endphp
                                                <tr>
                                                    <td>
                                                        <div class="sm-name">{{ $e['student']->full_name }}</div>
                                                        <div class="sm-meta">{{ $e['student']->admission_no }} &middot; {{ ucfirst($e['student']->gender) }}</div>
                                                    </td>
                                                    <td>{{ $e['from_class']->name }} {{ $e['from_section']->name }}</td>
                                                    <td class="sm-num {{ $e['balance'] > 0 ? 'sm-total' : '' }}">
                                                        {{ number_format($e['balance'], 2) }}
                                                        @if ($e['credit'] > 0)
                                                            <div class="sm-meta">credit {{ number_format($e['credit'], 2) }}</div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="sm-badge {{ $badge }}">{{ $label }}</span>
                                                        @if ($e['action'] === 'promote' && $e['to_section'])
                                                            <span class="sm-to">&rarr; {{ $e['to_class']->name }} {{ $e['to_section']->name }}</span>
                                                        @elseif ($e['action'] === 'promote' && $e['to_class'])
                                                            <span class="sm-to">&rarr; {{ $e['to_class']->name }}</span>
                                                        @endif
                                                        @if ($e['reason'])<div class="sm-meta">{{ $e['reason'] }}</div>@endif
                                                        @if ($e['error'])<div class="sm-plan-err">{{ $e['error'] }}</div>@endif
                                                    </td>
                                                    <td>
                                                        @if ($e['action'] === 'done')
                                                            <span class="sm-meta">Already promoted for {{ $year }}</span>
                                                        @else
                                                            <select name="overrides[{{ $e['student']->id }}]" class="sm-input">
                                                                <option value="">As planned</option>
                                                                <option value="repeat" @selected($e['override'] === 'repeat')>Repeat the class</option>
                                                                <option value="hold" @selected($e['override'] === 'hold')>Hold back (no change)</option>
                                                                <option value="leave" @selected($e['override'] === 'leave')>Leaves the school</option>
                                                                <option value="go" @selected($e['override'] === 'go')>Promote anyway</option>
                                                            </select>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        @endif
                    @endforeach

                    @if ($t['learners'] === 0)
                        <div class="sm-empty">
                            <h3>No active learners</h3>
                            <p>There is nobody to promote.</p>
                        </div>
                    @endif
                </div>

                {{-- ===== Confirm ===== --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Confirm</h2>
                            <p>
                                {{ $t['promote'] }} move up, {{ $t['repeat'] }} repeat, {{ $t['graduate'] }} graduate,
                                {{ $t['leave'] }} leave{{ $t['hold'] ? ', ' . $t['hold'] . ' held back' : '' }}
                            </p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-kv"><span>Fees carried into {{ $year + 1 }} by learners who continue</span><span>KES {{ number_format($t['carried'], 2) }}</span></div>
                        <div class="sm-kv"><span>Still owed by learners who graduate or leave</span><span>KES {{ number_format($t['left_owing'], 2) }}</span></div>
                        @if ($t['held'] > 0)
                            <div class="sm-kv"><span>Owed by learners held back</span><span>KES {{ number_format($t['held'], 2) }}</span></div>
                        @endif

                        @if ($leaving > 0 && $canGo)
                            <label class="sm-check" style="margin-top: 18px;">
                                <input type="checkbox" name="confirm_leavers" value="1">
                                I understand that {{ $leaving }} {{ $leaving === 1 ? 'learner' : 'learners' }} will be marked as graduated or leaving, and will no longer appear in class lists.
                            </label>
                        @endif
                    </div>

                    <div class="sm-form-footer">
                        <a href="{{ route('promotion.index') }}" class="sm-btn sm-btn-outline">Cancel</a>

                        @if ($canGo)
                            <button type="submit" formaction="{{ route('promotion.commit') }}" class="sm-btn"
                                    onclick="return confirm('Apply this promotion to {{ $moving }} learners now? You can undo it afterwards.')">
                                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                Promote {{ $moving }} {{ $moving === 1 ? 'Learner' : 'Learners' }}
                            </button>
                        @elseif ($plan['blocking'] > 0)
                            <span class="sm-meta" style="align-self: center;">Fix the {{ $plan['blocking'] }} {{ $plan['blocking'] === 1 ? 'problem' : 'problems' }} above first.</span>
                        @else
                            <span class="sm-meta" style="align-self: center;">Nobody would change with these settings.</span>
                        @endif
                    </div>
                </div>

            </form>

        </div>
    </div>
</x-app-layout>
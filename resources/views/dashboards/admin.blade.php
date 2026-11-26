@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            @include('dashboards._top')

            @php
                $done  = collect($checklist)->where('done', true)->count();
                $total = count($checklist);
                $pct   = $total ? (int) round($done / $total * 100) : 0;
            @endphp

            @include('dashboards._hero', [
                'subtitle' => now()->format('l, d F Y') . ' · here is how the school is doing today.',
                'chips'    => ["Term {$term}, {$year}", "Setup {$pct}% complete"],
                'action'   => ['url' => route('students.create'), 'label' => 'Admit a Learner'],
            ])

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Active Learners</p>
                    <p class="sm-stat-value">{{ number_format($learners) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Active Teachers</p>
                    <p class="sm-stat-value">{{ number_format($teachers) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Classes / Sections</p>
                    <p class="sm-stat-value">{{ $classes }} / {{ $sections }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Attendance Today</p>
                    <p class="sm-stat-value">{{ $attendance['rate'] !== null ? $attendance['rate'] . '%' : '-' }}</p>
                </div></div>
            </div>

            <div class="sm-dash-grid" style="margin-bottom: 24px;">

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div class="sm-panel-head-row">
                            <div>
                                <h2>Setup Checklist</h2>
                                <p>{{ $done }} of {{ $total }} steps complete</p>
                            </div>
                            <strong style="color: #fff; font-size: 22px;">{{ $pct }}%</strong>
                        </div>
                    </div>

                    <div style="padding: 16px 22px 6px;">
                        <div class="sm-progress"><span style="width: {{ $pct }}%"></span></div>
                    </div>

                    @foreach ($checklist as $item)
                        <div class="sm-todo {{ $item['done'] ? 'is-done' : '' }}">
                            <div class="sm-todo-icon">
                                @if ($item['done'])
                                    <svg fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                @endif
                            </div>
                            <div class="sm-todo-text">
                                <strong>{{ $item['label'] }}</strong>
                                <span>{{ $item['detail'] }}</span>
                            </div>
                            <a href="{{ $item['url'] }}" class="sm-btn sm-btn-sm {{ $item['done'] ? 'sm-btn-outline' : '' }}">
                                {{ $item['done'] ? 'Open' : 'Set up' }}
                            </a>
                        </div>
                    @endforeach
                </div>

                <div>
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Today</h2>
                                <p>Attendance and money</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            <div class="sm-kv"><span>Registers taken</span><span>{{ $attendance['marked'] }} of {{ $attendance['sections'] }} sections</span></div>
                            <div class="sm-kv"><span>Learners absent</span><span>{{ $attendance['absent'] }}</span></div>
                            <div class="sm-kv"><span>Collected this month</span><span>{{ Money::format($fees['month']) }}</span></div>
                            <div class="sm-kv"><span>Outstanding fees</span><span>{{ Money::format($fees['outstanding']) }}</span></div>

                            <div class="sm-stack" style="margin-top: 16px;">
                                <a href="{{ route('attendance.index') }}" class="sm-btn sm-btn-outline">Open Attendance</a>
                                <a href="{{ route('fees.overview') }}" class="sm-btn sm-btn-outline">Fees Overview</a>
                            </div>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Recently Admitted</h2>
                                <p>The newest learners</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            @forelse ($newest as $s)
                                <div class="sm-kv">
                                    <span>
                                        <a href="{{ route('students.show', $s) }}" style="color: var(--sm-primary); font-weight: 600; text-decoration: none;">{{ $s->full_name }}</a>
                                    </span>
                                    <span>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}</span>
                                </div>
                            @empty
                                <p class="sm-meta" style="margin: 0;">No learners yet.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>

            <div class="sm-dash-grid">

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Enrolment by Grade</h2>
                            <p>Active learners in each class</p>
                        </div>
                    </div>
                    @php $most = max(1, (int) $enrolment->max('students_count')); @endphp
                    <div style="padding: 8px 0;">
                        @forelse ($enrolment as $c)
                            <div class="sm-bar-row">
                                <div class="sm-progress-label">
                                    <strong>{{ $c->name }}</strong>
                                    <span>{{ $c->students_count }}</span>
                                </div>
                                <div class="sm-progress"><span style="width: {{ (int) round($c->students_count / $most * 100) }}%"></span></div>
                            </div>
                        @empty
                            <div class="sm-empty" style="padding: 36px 20px;">
                                <h3>No classes yet</h3>
                                <a href="{{ route('classes.create') }}" class="sm-btn">Add a Class</a>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Recent Payments</h2>
                            <p>The latest receipts</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        @forelse ($payments as $p)
                            <div class="sm-kv">
                                <span>{{ $p->student?->full_name }}<br><small>{{ $p->paid_on->format('d M') }} · {{ $p->method_label }}</small></span>
                                <span>{{ Money::format($p->amount, false) }}</span>
                            </div>
                        @empty
                            <p class="sm-meta" style="margin: 0;">No payments recorded yet.</p>
                        @endforelse
                    </div>
                </div>

            </div>

        </div>
    </div>
</x-app-layout>
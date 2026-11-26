<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Class Promotion</h1>
                    <p class="sm-subtitle">At the end of the year, move every class up, graduate the top grade and keep fee balances in view.</p>
                </div>
                <a href="{{ route('students.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Students
                </a>
            </div>

            @include('fees._alerts')

            <div class="sm-dash-grid" style="margin-bottom: 24px;">

                <form method="GET" action="{{ route('promotion.plan') }}" class="sm-panel" style="margin-bottom: 0;">
                    <input type="hidden" name="reset" value="1">

                    <div class="sm-panel-head">
                        <div>
                            <h2>Start a Promotion</h2>
                            <p>{{ number_format($active) }} active learners in {{ $classCount }} classes</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-field" style="max-width: 280px; margin-bottom: 18px;">
                            <label for="year" class="sm-label">Academic year being closed</label>
                            <input type="number" id="year" name="year" min="2020" max="2100" value="{{ $year }}" required class="sm-input">
                            <p class="sm-hint">Learners move up into {{ $year + 1 }}.</p>
                        </div>

                        <div class="sm-note" style="margin: 0;">
                            <strong>Before you start:</strong>
                            print the final report cards and record the last payments, because report cards are fixed to a learner's class at the time.
                            Make sure any new grade has its sections under Classes &amp; Sections. You will see everything before anything is saved.
                        </div>
                    </div>

                    <div class="sm-form-footer">
                        <button type="submit" class="sm-btn">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                            Plan Promotion
                        </button>
                    </div>
                </form>

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>What Happens</h2>
                            <p>In plain words</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-kv"><span>Each class</span><span>Goes to the next grade</span></div>
                        <div class="sm-kv"><span>The top grade</span><span>Graduates</span></div>
                        <div class="sm-kv"><span>Fee balances</span><span>Stay on their invoices</span></div>
                        <div class="sm-kv"><span>Admission numbers</span><span>Never change</span></div>
                        <div class="sm-kv"><span>Parent links, M-Pesa account</span><span>Carry on as before</span></div>
                        <div class="sm-kv"><span>Mistake?</span><span>Undo from the result page</span></div>
                    </div>
                </div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Past Promotions</h2>
                        <p>Every promotion is recorded and can be reviewed</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 860px;">
                        <thead>
                            <tr>
                                <th>Year</th>
                                <th>When</th>
                                <th>By</th>
                                <th>Moved up</th>
                                <th>Repeat</th>
                                <th>Graduated</th>
                                <th>Left</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($batches as $b)
                                <tr>
                                    <td><strong>{{ $b->year }}</strong></td>
                                    <td>{{ $b->created_at->format('d M Y, H:i') }}</td>
                                    <td>{{ $b->author?->name ?? '-' }}</td>
                                    <td>{{ $b->promoted }}</td>
                                    <td>{{ $b->repeated }}</td>
                                    <td>{{ $b->graduated }}</td>
                                    <td>{{ $b->leavers }}</td>
                                    <td>
                                        <span class="sm-badge {{ $b->status === 'applied' ? 'sm-badge-graduated' : 'sm-badge-suspended' }}">
                                            {{ $b->status === 'applied' ? 'Applied' : 'Undone' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="sm-actions">
                                            <a href="{{ route('promotion.show', $b) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9">
                                        <div class="sm-empty">
                                            <h3>No promotions yet</h3>
                                            <p>When you promote a year, it is listed here.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
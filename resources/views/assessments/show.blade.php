<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $assessment->title }}</h1>
                    <p class="sm-subtitle">
                        {{ $assessment->schoolClass?->name }}{{ $assessment->section ? ' ' . $assessment->section->name : '' }}
                        &middot; {{ $assessment->subject?->name }}
                        &middot; Term {{ $assessment->term }}, {{ $assessment->year }}
                    </p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('assessments.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </a>
                    <form method="POST" action="{{ route('assessments.destroy', $assessment) }}"
                          onsubmit="return confirm('Delete this assessment and all its results? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sm-btn sm-btn-outline">Delete</button>
                    </form>
                </div>
            </div>

            @if (session('success'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        Please fix the following {{ $errors->count() === 1 ? 'error' : 'errors' }}:
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            {{-- Overview --}}
            <div class="sm-panel">
                <div class="sm-panel-body">
                    <div class="sm-detail-grid">
                        <div>
                            <p class="sm-detail-label">Strand</p>
                            <p class="sm-detail-value">
                                {{ $assessment->strand ? trim(($assessment->strand->number ?? '') . ' ' . $assessment->strand->name) : 'Not specified' }}
                            </p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Sub-strand</p>
                            <p class="sm-detail-value">
                                {{ $assessment->subStrand ? trim(($assessment->subStrand->code ?? '') . ' ' . $assessment->subStrand->name) : 'Not specified' }}
                            </p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Type and method</p>
                            <p class="sm-detail-value">
                                {{ \App\Models\Assessment::TYPES[$assessment->type] ?? $assessment->type }}
                                @if ($assessment->method)
                                    &middot; {{ \App\Models\Assessment::METHODS[$assessment->method] ?? $assessment->method }}
                                @endif
                            </p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Date</p>
                            <p class="sm-detail-value">{{ $assessment->assessed_on?->format('d M Y') }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Marks out of</p>
                            <p class="sm-detail-value">{{ $assessment->max_score }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Rating scale</p>
                            <p class="sm-detail-value">{{ $assessment->scale === 8 ? 'Eight-point (EE1 to BE2)' : 'Four-level (EE, ME, AE, BE)' }}</p>
                        </div>

                        @if ($assessment->subStrand?->learning_outcomes)
                            <div class="sm-detail-wide">
                                <p class="sm-detail-label">Specific learning outcomes</p>
                                <p class="sm-detail-value sm-lines">{{ $assessment->subStrand->learning_outcomes }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Distribution --}}
            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Performance Summary</h2>
                        <p>
                            {{ $assessment->results->count() }} of {{ $students->count() }} learners recorded
                            @if ($average !== null)
                                &middot; class average {{ $average }}%
                            @endif
                        </p>
                    </div>
                </div>
                <div class="sm-panel-body">
                    <div class="sm-dist">
                        @foreach ($ratings as $code => $rating)
                            <div class="sm-dist-item" title="{{ $rating['label'] }}">
                                <strong>{{ $distribution[$code] }}</strong>
                                <span>{{ $code }}</span>
                                <small>{{ $rating['range'] }} &middot; {{ $rating['points'] }} pts</small>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Entry sheet --}}
            <form method="POST" action="{{ route('assessments.results', $assessment) }}" class="sm-panel">
                @csrf
                @method('PUT')

                <div class="sm-panel-head">
                    <div>
                        <h2>Record Results</h2>
                        <p>Pick a level directly, or enter marks and leave the level on Auto.</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table">
                        <thead>
                            <tr>
                                <th>Learner</th>
                                <th>Marks (/{{ $assessment->max_score }})</th>
                                <th>Level</th>
                                <th>Teacher's remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($students as $student)
                                @php
                                    $r = $results->get($student->id);
                                    $selectedLevel = old("results.{$student->id}.level", $r?->level);
                                @endphp
                                <tr>
                                    <td>
                                        <div class="sm-student">
                                            <div class="sm-avatar">
                                                {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="sm-name">{{ $student->full_name }}</div>
                                                <div class="sm-meta">
                                                    {{ $student->admission_no }} &middot; {{ $student->section?->name }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" max="{{ $assessment->max_score }}"
                                               name="results[{{ $student->id }}][score]" data-score
                                               value="{{ old("results.{$student->id}.score", $r?->score) }}"
                                               class="sm-input sm-score">
                                    </td>
                                    <td>
                                        <select name="results[{{ $student->id }}][level]" class="sm-input sm-level">
                                            <option value="">Auto</option>
                                            @foreach ($ratings as $code => $rating)
                                                <option value="{{ $code }}" @selected($selectedLevel === $code)>{{ $code }}</option>
                                            @endforeach
                                        </select>
                                        <span class="sm-preview" data-preview></span>
                                    </td>
                                    <td>
                                        <input type="text" name="results[{{ $student->id }}][remarks]" maxlength="500"
                                               value="{{ old("results.{$student->id}.remarks", $r?->remarks) }}"
                                               placeholder="Optional comment" class="sm-input sm-remarks">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="sm-empty">
                                            <h3>No active learners in this class</h3>
                                            <p>Add students to this grade and section first.</p>
                                            <a href="{{ route('students.create') }}" class="sm-btn">Add Student</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($students->isNotEmpty())
                    <div class="sm-form-footer">
                        <a href="{{ route('assessments.index') }}" class="sm-btn sm-btn-outline">Close</a>
                        <button type="submit" class="sm-btn">
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Save Results
                        </button>
                    </div>
                @endif
            </form>

        </div>
    </div>

    <script>
        (function () {
            var bands = @json($bands);
            var max = {{ $assessment->max_score }};

            function levelFor(pct) {
                for (var i = 0; i < bands.length; i++) {
                    if (pct >= bands[i].min) return bands[i].code;
                }
                return bands[bands.length - 1].code;
            }

            document.querySelectorAll('[data-score]').forEach(function (input) {
                var row = input.closest('tr');
                var select = row.querySelector('select');
                var preview = row.querySelector('[data-preview]');

                function update() {
                    if (input.value === '' || select.value !== '') {
                        preview.textContent = '';
                        return;
                    }
                    var pct = (parseFloat(input.value) / max) * 100;
                    preview.textContent = 'Auto: ' + levelFor(pct);
                }

                input.addEventListener('input', update);
                select.addEventListener('change', update);
                update();
            });
        })();
    </script>
</x-app-layout>
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">New Fee Structure</h1>
                    <p class="sm-subtitle">
                        @if ($copy)
                            Copied from {{ $copy->schoolClass?->name }}, {{ $copy->label }}. Adjust the term, grades and amounts.
                        @else
                            Choose the term, the grades it applies to, and the fee items with their amounts.
                        @endif
                    </p>
                </div>
                <a href="{{ route('fee-structures.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back
                </a>
            </div>

            @include('fees._alerts')

            @if ($feeItems->isEmpty())
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>Set up your fee items first</h3>
                        <p>A fee structure is made of fee items such as Tuition and Transport.</p>
                        <a href="{{ route('fee-items.index') }}" class="sm-btn">Go to Fee Items</a>
                    </div>
                </div>
            @elseif ($classes->isEmpty())
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No grades yet</h3>
                        <p>Create your classes first.</p>
                        <a href="{{ route('classes.index') }}" class="sm-btn">Classes &amp; Sections</a>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('fee-structures.store') }}">
                    @csrf

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>1. Term and Grades</h2>
                                <p>The same fees are created for every grade you tick.</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            <div class="sm-form-grid" style="margin-bottom: 20px;">
                                <div class="sm-field">
                                    <label for="term" class="sm-label">Term <span>*</span></label>
                                    <select id="term" name="term" required class="sm-input">
                                        @foreach ([1, 2, 3] as $t)
                                            <option value="{{ $t }}" @selected((int) old('term', $term) === $t)>Term {{ $t }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm-field">
                                    <label for="year" class="sm-label">Year <span>*</span></label>
                                    <input type="number" id="year" name="year" min="2020" max="2100" required
                                           value="{{ old('year', $year) }}" class="sm-input">
                                </div>
                                <div class="sm-field">
                                    <label for="due_date" class="sm-label">Payment due date</label>
                                    <input type="date" id="due_date" name="due_date" value="{{ old('due_date', $dueDate) }}" class="sm-input">
                                    <p class="sm-hint">Invoices become Overdue after this date.</p>
                                </div>
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <label class="sm-label">Grades <span>*</span></label>
                                <button type="button" id="selectAll" class="sm-btn sm-btn-sm sm-btn-outline">Select all</button>
                            </div>

                            <div class="sm-class-grid">
                                @foreach ($classes as $class)
                                    <label class="sm-class-pill" data-class="{{ $class->id }}">
                                        <input type="checkbox" name="class_ids[]" value="{{ $class->id }}"
                                               @checked(in_array($class->id, array_map('intval', (array) old('class_ids', []))))>
                                        <span>{{ $class->name }}<small data-note></small></span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>2. Fee Items</h2>
                                <p>Add the items this grade pays and the amount for each.</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            @include('fees.structures._lines')

                            <div class="sm-field" style="margin-top: 22px;">
                                <label for="notes" class="sm-label">Notes (printed on nothing, for your reference)</label>
                                <input type="text" id="notes" name="notes" maxlength="500" value="{{ old('notes', $notes) }}"
                                       placeholder="e.g. Includes the new computer lab levy" class="sm-input">
                            </div>
                        </div>

                        <div class="sm-form-footer">
                            <a href="{{ route('fee-structures.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                            <button type="submit" class="sm-btn">
                                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                Create Fee Structure
                            </button>
                        </div>
                    </div>
                </form>
            @endif

        </div>
    </div>

    <script>
        (function () {
            var taken = @json($taken);
            var term = document.getElementById('term');
            var year = document.getElementById('year');
            if (!term || !year) return;

            var pills = document.querySelectorAll('.sm-class-pill');

            function sync() {
                var key = year.value + '-' + term.value;
                var used = (taken[key] || []).map(String);

                pills.forEach(function (pill) {
                    var box = pill.querySelector('input');
                    var isTaken = used.indexOf(pill.dataset.class) !== -1;

                    pill.classList.toggle('is-taken', isTaken);
                    pill.querySelector('[data-note]').textContent = isTaken ? 'Already set up' : '';
                    box.disabled = isTaken;
                    if (isTaken) box.checked = false;
                });
            }

            term.addEventListener('change', sync);
            year.addEventListener('input', sync);
            sync();

            document.getElementById('selectAll').addEventListener('click', function () {
                pills.forEach(function (pill) {
                    var box = pill.querySelector('input');
                    if (!box.disabled) box.checked = true;
                });
            });
        })();
    </script>
</x-app-layout>
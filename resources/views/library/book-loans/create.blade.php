<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            {{-- Page heading --}}
            <div class="sm-library-heading">
                <div>
                    <h1>Issue a Book</h1>
                    <p>Register a book borrowing transaction for a student or teacher.</p>
                </div>

                <a href="{{ route('library.book-loans.index') }}" class="sm-btn sm-btn-light">
                    <span>←</span> Back to Loans
                </a>
            </div>

            {{-- Validation errors --}}
            @if($errors->any())
                <div class="sm-alert sm-alert-danger">
                    <strong>Please correct the following:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('library.book-loans.store') }}">
                @csrf

                <div class="sm-panel">

                    <div class="sm-panel-head">
                        <div>
                            <h2>Borrowing Details</h2>
                            <p>Select the exact physical book copy and its borrower.</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">

                        <div class="sm-form-grid">

                            {{-- Book copy --}}
                            <div class="sm-field sm-full">
                                <label for="book_copy_id">
                                    Available Book Copy <span class="required">*</span>
                                </label>

                                <select
                                    id="book_copy_id"
                                    name="book_copy_id"
                                    class="sm-control"
                                    required
                                >
                                    <option value="">Select a book copy</option>

                                    @foreach($bookCopies as $copy)
                                        <option
                                            value="{{ $copy->id }}"
                                            @selected(old('book_copy_id') == $copy->id)
                                        >
                                            {{ $copy->book?->title ?? 'Unknown book' }}
                                            — {{ $copy->accession_number }}
                                            @if($copy->barcode)
                                                ({{ $copy->barcode }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>

                                @if($bookCopies->isEmpty())
                                    <small class="sm-help sm-warning">
                                        There are currently no available book copies.
                                        Add copies or return borrowed books first.
                                    </small>
                                @else
                                    <small class="sm-help">
                                        Only copies currently marked as available are listed.
                                    </small>
                                @endif

                                @error('book_copy_id')
                                    <small class="sm-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Borrower type --}}
                            <div class="sm-field sm-full">
                                <label>
                                    Borrower Type <span class="required">*</span>
                                </label>

                                <div class="sm-borrower-options">

                                    <label class="sm-borrower-option">
                                        <input
                                            type="radio"
                                            name="borrower_type"
                                            value="student"
                                            @checked(old('borrower_type', 'student') === 'student')
                                        >

                                        <span>
                                            <strong>Student</strong>
                                            <small>Issue a book to a registered student</small>
                                        </span>
                                    </label>

                                    <label class="sm-borrower-option">
                                        <input
                                            type="radio"
                                            name="borrower_type"
                                            value="teacher"
                                            @checked(old('borrower_type') === 'teacher')
                                        >

                                        <span>
                                            <strong>Teacher</strong>
                                            <small>Issue a book to a registered teacher</small>
                                        </span>
                                    </label>

                                </div>

                                @error('borrower_type')
                                    <small class="sm-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Student --}}
                            <div class="sm-field sm-full" id="student-field">
                                <label for="student_id">
                                    Select Student <span class="required">*</span>
                                </label>

                                <select
                                    id="student_id"
                                    name="student_id"
                                    class="sm-control"
                                >
                                    <option value="">Select a student</option>

                                    @foreach($students as $student)
                                        <option
                                            value="{{ $student->id }}"
                                            @selected(old('student_id') == $student->id)
                                        >
                                            {{ $student->fullName }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('student_id')
                                    <small class="sm-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Teacher --}}
                            <div class="sm-field sm-full" id="teacher-field">
                                <label for="teacher_id">
                                    Select Teacher <span class="required">*</span>
                                </label>

                                <select
                                    id="teacher_id"
                                    name="teacher_id"
                                    class="sm-control"
                                >
                                    <option value="">Select a teacher</option>

                                    @foreach($teachers as $teacher)
                                        <option
                                            value="{{ $teacher->id }}"
                                            @selected(old('teacher_id') == $teacher->id)
                                        >
                                            {{ $teacher->user?->name ?? 'Teacher' }}

                                            @if($teacher->staff_no)
                                                — {{ $teacher->staff_no }}
                                            @endif
                                        </option>
                                    @endforeach
                                </select>

                                @error('teacher_id')
                                    <small class="sm-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Issue date --}}
                            <div class="sm-field">
                                <label for="issued_at">
                                    Issue Date <span class="required">*</span>
                                </label>

                                <input
                                    type="date"
                                    id="issued_at"
                                    name="issued_at"
                                    class="sm-control"
                                    value="{{ old('issued_at', today()->toDateString()) }}"
                                    required
                                >

                                @error('issued_at')
                                    <small class="sm-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Due date --}}
                            <div class="sm-field">
                                <label for="due_date">
                                    Expected Return Date <span class="required">*</span>
                                </label>

                                <input
                                    type="date"
                                    id="due_date"
                                    name="due_date"
                                    class="sm-control"
                                    value="{{ old('due_date', today()->addDays(14)->toDateString()) }}"
                                    required
                                >

                                @error('due_date')
                                    <small class="sm-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Notes --}}
                            <div class="sm-field sm-full">
                                <label for="issue_notes">Issue Notes</label>

                                <textarea
                                    id="issue_notes"
                                    name="issue_notes"
                                    class="sm-control sm-textarea"
                                    rows="3"
                                    placeholder="Optional notes about the book or borrowing transaction..."
                                >{{ old('issue_notes') }}</textarea>

                                @error('issue_notes')
                                    <small class="sm-error">{{ $message }}</small>
                                @enderror
                            </div>

                        </div>
                    </div>

                    {{-- Form footer --}}
                    <div class="sm-form-footer">
                        <a
                            href="{{ route('library.book-loans.index') }}"
                            class="sm-btn sm-btn-light"
                        >
                            Cancel
                        </a>

                        <button
                            type="submit"
                            class="sm-btn sm-btn-primary"
                            @disabled($bookCopies->isEmpty())
                        >
                            Confirm Book Issue
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>

    <style>
        .sm-page {
            padding: 20px 0;
            color: #334155;
            font-size: 13px;
        }

        .sm-wrap {
            max-width: 1050px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .sm-library-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 20px;
        }

        .sm-library-heading h1 {
            margin: 0;
            color: #18364d;
            font-size: 21px;
            font-weight: 700;
        }

        .sm-library-heading p {
            margin: 5px 0 0;
            color: #718096;
            font-size: 12px;
        }

        .sm-panel {
            overflow: hidden;
            background: #fff;
            border: 1px solid #e4eaf0;
            border-radius: 8px;
        }

        .sm-panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            border-bottom: 1px solid #edf0f4;
        }

        .sm-panel-head h2 {
            margin: 0;
            color: #243b53;
            font-size: 14px;
            font-weight: 700;
        }

        .sm-panel-head p {
            margin: 4px 0 0;
            color: #8794a3;
            font-size: 11px;
        }

        .sm-panel-body {
            padding: 20px;
        }

        .sm-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px 20px;
        }

        .sm-field {
            min-width: 0;
        }

        .sm-full {
            grid-column: 1 / -1;
        }

        .sm-field > label {
            display: block;
            margin-bottom: 6px;
            color: #405368;
            font-size: 12px;
            font-weight: 600;
        }

        .sm-field .required {
            color: #dc4444;
        }

        .sm-control {
            display: block;
            width: 100%;
            height: 38px;
            padding: 8px 10px;
            color: #334155;
            background: #fff;
            border: 1px solid #dce3ea;
            border-radius: 5px;
            outline: none;
            font-size: 12px;
        }

        .sm-control:focus {
            border-color: #043f77;
            box-shadow: 0 0 0 2px rgba(4, 63, 119, .08);
        }

        .sm-textarea {
            height: auto;
            min-height: 85px;
            resize: vertical;
        }

        .sm-help {
            display: block;
            margin-top: 5px;
            color: #8794a3;
            font-size: 11px;
        }

        .sm-warning {
            color: #b7791f;
        }

        .sm-error {
            display: block;
            margin-top: 5px;
            color: #c53030;
            font-size: 11px;
        }

        .sm-borrower-options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .sm-borrower-option {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 62px;
            padding: 11px 13px;
            margin: 0;
            cursor: pointer;
            border: 1px solid #dce3ea;
            border-radius: 6px;
        }

        .sm-borrower-option:has(input:checked) {
            background: #f4f8fc;
            border-color: #043f77;
        }

        .sm-borrower-option input {
            flex-shrink: 0;
            accent-color: #043f77;
        }

        .sm-borrower-option strong {
            display: block;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
        }

        .sm-borrower-option small {
            display: block;
            margin-top: 3px;
            color: #8794a3;
            font-size: 11px;
            font-weight: 400;
        }

        .sm-form-footer {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 9px;
            padding: 14px 20px;
            background: #fafbfd;
            border-top: 1px solid #edf0f4;
        }

        .sm-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 35px;
            padding: 8px 13px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background .15s ease;
        }

        .sm-btn-primary {
            color: #fff !important;
            background: #043f77;
            border: 1px solid #043f77;
        }

        .sm-btn-primary:hover {
            background: #032f5a;
        }

        .sm-btn-primary:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .sm-btn-light {
            color: #526477 !important;
            background: #fff;
            border: 1px solid #dce3ea;
        }

        .sm-btn-light:hover {
            background: #f7f9fb;
        }

        .sm-alert {
            padding: 11px 14px;
            margin-bottom: 15px;
            border-radius: 6px;
            font-size: 12px;
        }

        .sm-alert-danger {
            color: #a52b2b;
            background: #fff0f0;
            border: 1px solid #f2cccc;
        }

        .sm-alert ul {
            margin: 6px 0 0 18px;
            padding: 0;
        }

        @media (max-width: 650px) {
            .sm-wrap {
                padding: 0 12px;
            }

            .sm-library-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .sm-form-grid {
                grid-template-columns: 1fr;
            }

            .sm-full {
                grid-column: auto;
            }

            .sm-borrower-options {
                grid-template-columns: 1fr;
            }

            .sm-panel-body {
                padding: 15px;
            }

            .sm-form-footer {
                flex-wrap: wrap;
                padding: 12px 15px;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const radios = document.querySelectorAll('input[name="borrower_type"]');

            const studentField = document.getElementById('student-field');
            const teacherField = document.getElementById('teacher-field');

            const studentSelect = document.getElementById('student_id');
            const teacherSelect = document.getElementById('teacher_id');

            function updateBorrowerFields() {
                const selected = document.querySelector(
                    'input[name="borrower_type"]:checked'
                )?.value || 'student';

                const isStudent = selected === 'student';

                studentField.hidden = !isStudent;
                teacherField.hidden = isStudent;

                studentSelect.required = isStudent;
                teacherSelect.required = !isStudent;

                studentSelect.disabled = !isStudent;
                teacherSelect.disabled = isStudent;
            }

            radios.forEach(function (radio) {
                radio.addEventListener('change', updateBorrowerFields);
            });

            updateBorrowerFields();
        });
    </script>
</x-app-layout>

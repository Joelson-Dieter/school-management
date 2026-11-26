<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            {{-- Page heading --}}
            <div class="sm-library-heading">
                <div>
                    <h1>Return Book</h1>
                    <p>Record the return of a borrowed library book.</p>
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

            <div class="sm-panel">

                {{-- Panel heading --}}
                <div class="sm-panel-head">
                    <div>
                        <h2>Loan Information</h2>
                        <p>Confirm the book and borrower before recording the return.</p>
                    </div>
                </div>

                {{-- Loan summary --}}
                <div class="sm-summary-section">
                    <div class="sm-summary-grid">

                        <div class="sm-summary-item">
                            <span>Book Title</span>
                            <strong>
                                {{ $bookLoan->bookCopy?->book?->title ?? 'Unknown book' }}
                            </strong>
                        </div>

                        <div class="sm-summary-item">
                            <span>Accession Number</span>
                            <strong>
                                {{ $bookLoan->bookCopy?->accession_number ?? '—' }}
                            </strong>
                        </div>

                        <div class="sm-summary-item">
                            <span>Borrower</span>
                            <strong>
                                {{ $bookLoan->student?->fullName ?? $bookLoan->teacher?->user?->name ?? 'Unknown borrower' }}
                            </strong>
                        </div>

                        <div class="sm-summary-item">
                            <span>Borrower Type</span>
                            <strong>
                                {{ $bookLoan->student ? 'Student' : 'Teacher' }}
                            </strong>
                        </div>

                        <div class="sm-summary-item">
                            <span>Issue Date</span>
                            <strong>
                                {{ $bookLoan->issued_at?->format('d M Y') ?? '—' }}
                            </strong>
                        </div>

                        <div class="sm-summary-item">
                            <span>Due Date</span>
                            <strong class="{{ $bookLoan->due_date && $bookLoan->due_date->lt(today()) ? 'sm-overdue' : '' }}">
                                {{ $bookLoan->due_date?->format('d M Y') ?? '—' }}

                                @if($bookLoan->due_date && $bookLoan->due_date->lt(today()))
                                    <small class="sm-overdue-label">Overdue</small>
                                @endif
                            </strong>
                        </div>

                    </div>
                </div>

                {{-- Return form --}}
                <form
                    method="POST"
                    action="{{ route('library.book-loans.return', $bookLoan) }}"
                >
                    @csrf

                    <div class="sm-panel-body">
                        <div class="sm-form-grid">

                            {{-- Total fine --}}
                            <div class="sm-field">
                                <label for="fine_amount">
                                    Total Fine (KSh) <span class="required">*</span>
                                </label>

                                <input
                                    type="number"
                                    id="fine_amount"
                                    name="fine_amount"
                                    min="0"
                                    step="0.01"
                                    value="{{ old('fine_amount', '0.00') }}"
                                    class="sm-control"
                                    required
                                >

                                <small class="sm-help">
                                    Enter the total fine charged for this loan.
                                </small>

                                @error('fine_amount')
                                    <small class="sm-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Fine paid --}}
                            <div class="sm-field">
                                <label for="fine_paid">
                                    Fine Paid (KSh) <span class="required">*</span>
                                </label>

                                <input
                                    type="number"
                                    id="fine_paid"
                                    name="fine_paid"
                                    min="0"
                                    step="0.01"
                                    value="{{ old('fine_paid', '0.00') }}"
                                    class="sm-control"
                                    required
                                >

                                <small class="sm-help">
                                    Enter the amount paid by the borrower.
                                </small>

                                @error('fine_paid')
                                    <small class="sm-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Return notes --}}
                            <div class="sm-field sm-full">
                                <label for="return_notes">Return Notes</label>

                                <textarea
                                    id="return_notes"
                                    name="return_notes"
                                    rows="3"
                                    class="sm-control sm-textarea"
                                    placeholder="Record the condition of the book or any relevant return information..."
                                >{{ old('return_notes') }}</textarea>

                                @error('return_notes')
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
                            onclick="return confirm('Confirm that this book has been returned?');"
                        >
                            Confirm Return
                        </button>
                    </div>

                </form>
            </div>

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

        .sm-summary-section {
            padding: 18px 20px;
            background: #f8fafc;
            border-bottom: 1px solid #edf0f4;
        }

        .sm-summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px 22px;
        }

        .sm-summary-item {
            min-width: 0;
        }

        .sm-summary-item span {
            display: block;
            margin-bottom: 5px;
            color: #8794a3;
            font-size: 11px;
        }

        .sm-summary-item strong {
            display: block;
            color: #334155;
            font-size: 12px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .sm-overdue {
            color: #c24141 !important;
        }

        .sm-overdue-label {
            display: inline-block;
            margin-left: 5px;
            padding: 2px 6px;
            color: #b42318;
            background: #fee2e2;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 600;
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

        .sm-error {
            display: block;
            margin-top: 5px;
            color: #c53030;
            font-size: 11px;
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

            .sm-summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 15px;
            }

            .sm-form-grid {
                grid-template-columns: 1fr;
            }

            .sm-full {
                grid-column: auto;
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
</x-app-layout>

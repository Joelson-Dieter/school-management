<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            @php
                $loans = $loans ?? collect();

                $totalLoans = $totalLoans ?? 0;
                $borrowedLoans = $borrowedLoans ?? 0;
                $overdueLoans = $overdueLoans ?? 0;
                $returnedLoans = $returnedLoans ?? 0;
                $lostLoans = $lostLoans ?? 0;

                $search = request('search', '');
                $statusFilter = request('status', '');
                $borrowerFilter = request('borrower_type', '');

                $formatLoanDate = function ($date) {
                    return $date
                        ? \Illuminate\Support\Carbon::parse($date)->format('d M Y')
                        : '—';
                };

                $getBorrower = function ($loan) {
                    if ($loan->student) {
                        return $loan->student->full_name
                            ?? trim(
                                ($loan->student->first_name ?? '') . ' ' .
                                ($loan->student->last_name ?? '')
                            )
                            ?: 'Student';
                    }

                    if ($loan->teacher) {
                        return $loan->teacher->user?->name ?? 'Teacher';
                    }

                    return 'Unknown borrower';
                };

                $getBookTitle = function ($loan) {
                    return $loan->bookCopy?->book?->title
                        ?? 'Book information unavailable';
                };

                $getBorrowerType = function ($loan) {
                    if ($loan->student_id) {
                        return 'Student';
                    }

                    if ($loan->teacher_id) {
                        return 'Teacher';
                    }

                    return 'Unknown';
                };

                $getLoanStatus = function ($loan) {
                    if ($loan->status === 'returned') {
                        return 'Returned';
                    }

                    if ($loan->status === 'lost') {
                        return 'Lost';
                    }

                    if (
                        $loan->status === 'borrowed'
                        && $loan->due_date
                        && \Illuminate\Support\Carbon::parse($loan->due_date)->startOfDay()->lt(now()->startOfDay())
                    ) {
                        return 'Overdue';
                    }

                    return ucfirst($loan->status ?? 'Unknown');
                };

                $getStatusClass = function ($status) {
                    return match (strtolower($status)) {
                        'returned' => 'is-success',
                        'overdue', 'lost' => 'is-danger',
                        'borrowed' => 'is-primary',
                        default => 'is-neutral',
                    };
                };

                $getDaysOverdue = function ($loan) {
                    if (!$loan->due_date) {
                        return 0;
                    }

                    $dueDate = \Illuminate\Support\Carbon::parse($loan->due_date)->startOfDay();

                    return $dueDate->lt(now()->startOfDay())
                        ? (int) $dueDate->diffInDays(now()->startOfDay())
                        : 0;
                };
            @endphp

            {{-- Page heading --}}
            <div class="sm-library-heading">
                <div>
                    <h1>Book Loans</h1>
                    <p>Manage book issuing, returns, overdue loans and borrower records.</p>
                </div>

                <div class="sm-library-heading-actions">
                    <a href="{{ route('library.index') }}" class="sm-btn sm-btn-light">
                        Library Dashboard
                    </a>

                    <a href="{{ route('library.book-loans.create') }}" class="sm-btn sm-btn-primary">
                        <span>+</span>
                        Issue Book
                    </a>
                </div>
            </div>

            {{-- Flash messages --}}
            @if (session('success'))
                <div class="sm-alert sm-alert-success">
                    <span class="sm-alert-icon">✓</span>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if (session('error'))
                <div class="sm-alert sm-alert-error">
                    <span class="sm-alert-icon">!</span>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="sm-alert sm-alert-error">
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Statistics --}}
            <div class="sm-stats">
                <div class="sm-stat">
                    <div class="sm-stat-label">Total Loans</div>
                    <div class="sm-stat-value">{{ number_format($totalLoans) }}</div>
                    <div class="sm-stat-note">All loan transactions</div>
                </div>

                <div class="sm-stat">
                    <div class="sm-stat-label">Currently Borrowed</div>
                    <div class="sm-stat-value">{{ number_format($borrowedLoans) }}</div>
                    <div class="sm-stat-note">Active book loans</div>
                </div>

                <div class="sm-stat">
                    <div class="sm-stat-label">Overdue</div>
                    <div class="sm-stat-value">{{ number_format($overdueLoans) }}</div>
                    <div class="sm-stat-note">Past return date</div>
                </div>

                <div class="sm-stat">
                    <div class="sm-stat-label">Returned</div>
                    <div class="sm-stat-value">{{ number_format($returnedLoans) }}</div>
                    <div class="sm-stat-note">Completed transactions</div>
                </div>

                <div class="sm-stat">
                    <div class="sm-stat-label">Lost</div>
                    <div class="sm-stat-value">{{ number_format($lostLoans) }}</div>
                    <div class="sm-stat-note">Reported lost books</div>
                </div>
            </div>

            {{-- Loan register --}}
            <section class="sm-panel sm-library-section">

                <div class="sm-panel-head sm-loans-panel-head">
                    <div>
                        <h2>Loan Register</h2>
                        <p>Search and manage all library borrowing transactions.</p>
                    </div>

                    <div class="sm-loans-record-count">
                        {{ $loans->total() }} records
                    </div>
                </div>

                <div class="sm-panel-body">

                    {{-- Search and filters --}}
                    <form method="GET"
                          action="{{ route('library.book-loans.index') }}"
                          class="sm-loans-filters">

                        <div class="sm-loans-search">
                            <label for="loan-search">Search loans</label>
                            <input
                                type="search"
                                id="loan-search"
                                name="search"
                                value="{{ $search }}"
                                placeholder="Book title, accession number or borrower..."
                            >
                        </div>

                        <div class="sm-loans-filter">
                            <label for="loan-status">Loan status</label>
                            <select id="loan-status" name="status">
                                <option value="">All statuses</option>
                                <option value="borrowed" @selected($statusFilter === 'borrowed')>Borrowed</option>
                                <option value="overdue" @selected($statusFilter === 'overdue')>Overdue</option>
                                <option value="returned" @selected($statusFilter === 'returned')>Returned</option>
                                <option value="lost" @selected($statusFilter === 'lost')>Lost</option>
                            </select>
                        </div>

                        <div class="sm-loans-filter">
                            <label for="borrower-type">Borrower type</label>
                            <select id="borrower-type" name="borrower_type">
                                <option value="">All borrowers</option>
                                <option value="student" @selected($borrowerFilter === 'student')>Students</option>
                                <option value="teacher" @selected($borrowerFilter === 'teacher')>Teachers</option>
                            </select>
                        </div>

                        <div class="sm-loans-filter-actions">
                            <button type="submit" class="sm-btn sm-btn-primary">
                                Apply Filters
                            </button>

                            <a href="{{ route('library.book-loans.index') }}"
                               class="sm-btn sm-btn-light">
                                Reset
                            </a>
                        </div>
                    </form>

                    {{-- Table --}}
                    @if ($loans->isEmpty())
                        <div class="sm-library-empty">
                            <div class="sm-loans-empty-icon">▤</div>
                            <strong>No loan records found</strong>
                            <p>
                                @if ($search || $statusFilter || $borrowerFilter)
                                    Try changing your search or filters.
                                @else
                                    Book borrowing transactions will appear here when books are issued.
                                @endif
                            </p>

                            <a href="{{ route('library.book-loans.create') }}"
                               class="sm-btn sm-btn-primary sm-empty-action">
                                Issue First Book
                            </a>
                        </div>
                    @else
                        <div class="sm-library-table-wrap">
                            <table class="sm-library-table sm-loans-table">
                                <thead>
                                    <tr>
                                        <th>Book Details</th>
                                        <th>Borrower</th>
                                        <th>Issue Date</th>
                                        <th>Due Date</th>
                                        <th>Fine</th>
                                        <th>Status</th>
                                        <th class="sm-loans-actions-heading">Actions</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($loans as $loan)
                                        @php
                                            $status = $getLoanStatus($loan);
                                            $daysOverdue = $getDaysOverdue($loan);

                                            $fineAmount = (float) ($loan->fine_amount ?? 0);
                                            $finePaid = (float) ($loan->fine_paid ?? 0);
                                            $fineBalance = max(0, $fineAmount - $finePaid);
                                        @endphp

                                        <tr>
                                            {{-- Book --}}
                                            <td>
                                                <div class="sm-loan-book">
                                                    <div class="sm-loan-book-icon">B</div>

                                                    <div>
                                                        <strong>{{ $getBookTitle($loan) }}</strong>

                                                        <div class="sm-meta">
                                                            Accession:
                                                            {{ $loan->bookCopy?->accession_number ?? '—' }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>

                                            {{-- Borrower --}}
                                            <td>
                                                <strong class="sm-loan-borrower-name">
                                                    {{ $getBorrower($loan) }}
                                                </strong>

                                                <div class="sm-meta">
                                                    {{ $getBorrowerType($loan) }}
                                                </div>
                                            </td>

                                            {{-- Issue date --}}
                                            <td>
                                                {{ $formatLoanDate($loan->issued_at) }}
                                            </td>

                                            {{-- Due date --}}
                                            <td>
                                                <div class="{{ $status === 'Overdue' ? 'sm-loan-overdue-date' : '' }}">
                                                    {{ $formatLoanDate($loan->due_date) }}
                                                </div>

                                                @if ($status === 'Overdue')
                                                    <div class="sm-loan-overdue-note">
                                                        {{ $daysOverdue }} {{ \Illuminate\Support\Str::plural('day', $daysOverdue) }} overdue
                                                    </div>
                                                @endif
                                            </td>

                                            {{-- Fine --}}
                                            <td>
                                                @if ($fineAmount > 0)
                                                    <strong>KSh {{ number_format($fineAmount, 2) }}</strong>

                                                    @if ($fineBalance > 0)
                                                        <div class="sm-loan-fine-balance">
                                                            Balance: {{ number_format($fineBalance, 2) }}
                                                        </div>
                                                    @else
                                                        <div class="sm-meta">Fully paid</div>
                                                    @endif
                                                @else
                                                    <span class="sm-meta">—</span>
                                                @endif
                                            </td>

                                            {{-- Status --}}
                                            <td>
                                                <span class="sm-library-status {{ $getStatusClass($status) }}">
                                                    {{ $status }}
                                                </span>
                                            </td>

                                            {{-- Actions --}}
                                            <td>
                                                <div class="sm-loan-actions">

                                                    @if (in_array($loan->status, ['borrowed', 'overdue']))
                                                        <a href="{{ route('library.book-loans.return-form', $loan) }}"
                                                           class="sm-loan-action sm-action-return">
                                                            Return
                                                        </a>

                                                        <form method="POST"
                                                              action="{{ route('library.book-loans.mark-lost', $loan) }}"
                                                              onsubmit="return confirm('Are you sure you want to mark this book as lost?');">
                                                            @csrf

                                                            <button type="submit"
                                                                    class="sm-loan-action sm-action-lost">
                                                                Mark Lost
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="sm-meta">
                                                            {{ $loan->status === 'returned' ? 'Completed' : 'No actions' }}
                                                        </span>
                                                    @endif

                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Pagination --}}
                        @if ($loans->hasPages())
                            <div class="sm-loans-pagination">
                                {{ $loans->withQueryString()->links() }}
                            </div>
                        @endif
                    @endif

                </div>
            </section>

            {{-- Register information --}}
            <div class="sm-loans-footer-note">
                <span class="sm-loans-info-icon">i</span>
                <p>
                    Loan records provide the borrowing history of each physical book copy.
                    Returned and lost transactions remain in the register for accountability.
                </p>
            </div>

        </div>
    </div>

    <style>
        .sm-library-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 22px;
        }

        .sm-library-heading h1 {
            margin: 0;
            color: var(--sm-text, #0f1b2d);
            font-size: 23px;
            font-weight: 750;
        }

        .sm-library-heading p {
            margin: 5px 0 0;
            color: var(--sm-muted, #5b6b7e);
            font-size: 14px;
        }

        .sm-library-heading-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 9px;
        }

        .sm-btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 7px;
            min-height: 37px;
            padding: 8px 13px;
            border: 1px solid transparent;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background .15s ease, border-color .15s ease;
        }

        .sm-btn-primary {
            background: #043f77;
            color: #fff;
        }

        .sm-btn-primary:hover {
            background: #032f5b;
        }

        .sm-btn-light {
            background: #fff;
            color: #344256;
            border-color: #dce3eb;
        }

        .sm-btn-light:hover {
            background: #f7f9fc;
        }

        .sm-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            margin-bottom: 16px;
            border: 1px solid;
            border-radius: 8px;
            font-size: 13px;
        }

        .sm-alert-success {
            background: #effaf3;
            color: #176b3a;
            border-color: #ccebd7;
        }

        .sm-alert-error {
            background: #fff4f3;
            color: #a12b25;
            border-color: #f4d2cf;
        }

        .sm-alert-icon {
            font-weight: 800;
        }

        .sm-library-section {
            margin-top: 20px;
        }

        .sm-loans-panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
        }

        .sm-loans-record-count {
            padding: 5px 10px;
            border-radius: 20px;
            background: #f1f4f8;
            color: #536276;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .sm-loans-filters {
            display: grid;
            grid-template-columns: minmax(220px, 1.7fr) minmax(145px, .8fr) minmax(145px, .8fr) auto;
            align-items: end;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 18px;
            border-bottom: 1px solid var(--sm-border, #dde4ec);
        }

        .sm-loans-filters label {
            display: block;
            margin-bottom: 6px;
            color: #44546a;
            font-size: 12px;
            font-weight: 700;
        }

        .sm-loans-filters input,
        .sm-loans-filters select {
            width: 100%;
            height: 38px;
            padding: 7px 10px;
            border: 1px solid #d8e0e9;
            border-radius: 7px;
            outline: none;
            background: #fff;
            color: #26364a;
            font-size: 12px;
        }

        .sm-loans-filters input:focus,
        .sm-loans-filters select:focus {
            border-color: #043f77;
            box-shadow: 0 0 0 2px rgba(4, 63, 119, .08);
        }

        .sm-loans-filter-actions {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .sm-library-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .sm-library-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .sm-library-table th {
            padding: 12px 13px;
            background: #f7f9fc;
            color: #64748b;
            text-align: left;
            font-size: 10px;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: .045em;
            white-space: nowrap;
        }

        .sm-library-table td {
            padding: 13px;
            border-bottom: 1px solid var(--sm-border, #dde4ec);
            color: var(--sm-text, #0f1b2d);
            vertical-align: middle;
        }

        .sm-library-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .sm-library-table tbody tr:hover {
            background: #fafbfd;
        }

        .sm-loans-table {
            min-width: 950px;
        }

        .sm-loans-actions-heading {
            text-align: right !important;
        }

        .sm-loan-book {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 180px;
        }

        .sm-loan-book-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 38px;
            flex: 0 0 34px;
            border-radius: 5px;
            background: #eaf1f8;
            color: #043f77;
            font-size: 13px;
            font-weight: 800;
        }

        .sm-loan-book strong,
        .sm-loan-borrower-name {
            display: block;
            color: #233247;
            font-size: 12px;
            font-weight: 700;
        }

        .sm-meta {
            margin-top: 4px;
            color: #78869a;
            font-size: 11px;
        }

        .sm-library-status {
            display: inline-flex;
            align-items: center;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 750;
            white-space: nowrap;
        }

        .sm-library-status.is-success {
            background: #e8f6ee;
            color: #187344;
        }

        .sm-library-status.is-danger {
            background: #fff0f0;
            color: #b42318;
        }

        .sm-library-status.is-primary {
            background: #e8f0f8;
            color: #043f77;
        }

        .sm-library-status.is-neutral {
            background: #f0f2f5;
            color: #596579;
        }

        .sm-loan-overdue-date {
            color: #b42318;
            font-weight: 700;
        }

        .sm-loan-overdue-note {
            margin-top: 4px;
            color: #b42318;
            font-size: 10px;
            font-weight: 650;
        }

        .sm-loan-fine-balance {
            margin-top: 3px;
            color: #b42318;
            font-size: 10px;
        }

        .sm-loan-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 6px;
        }

        .sm-loan-actions form {
            margin: 0;
        }

        .sm-loan-action {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 29px;
            padding: 5px 9px;
            border: 1px solid;
            border-radius: 5px;
            font-size: 10px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
            background: #fff;
        }

        .sm-action-return {
            border-color: #cbdced;
            color: #043f77;
        }

        .sm-action-return:hover {
            background: #edf4fb;
        }

        .sm-action-lost {
            border-color: #f0d0cd;
            color: #b42318;
        }

        .sm-action-lost:hover {
            background: #fff3f2;
        }

        .sm-library-empty {
            padding: 38px 15px;
            text-align: center;
            color: #64748b;
        }

        .sm-library-empty strong {
            display: block;
            margin-bottom: 6px;
            color: #253449;
            font-size: 14px;
        }

        .sm-library-empty p {
            margin: 0;
            font-size: 12px;
        }

        .sm-loans-empty-icon {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 46px;
            height: 46px;
            margin: 0 auto 12px;
            border-radius: 12px;
            background: #edf3f9;
            color: #043f77;
            font-size: 23px;
        }

        .sm-empty-action {
            margin-top: 15px;
        }

        .sm-loans-pagination {
            padding-top: 16px;
            border-top: 1px solid var(--sm-border, #dde4ec);
        }

        .sm-loans-footer-note {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin-top: 15px;
            color: #66758a;
            font-size: 11px;
        }

        .sm-loans-footer-note p {
            margin: 1px 0 0;
        }

        .sm-loans-info-icon {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 17px;
            height: 17px;
            flex: 0 0 17px;
            border: 1px solid #aab8c8;
            border-radius: 50%;
            font-size: 10px;
            font-weight: 700;
        }

        @media (max-width: 900px) {
            .sm-loans-filters {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .sm-loans-search {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 640px) {
            .sm-library-heading {
                flex-direction: column;
            }

            .sm-library-heading h1 {
                font-size: 20px;
            }

            .sm-library-heading-actions {
                width: 100%;
            }

            .sm-library-heading-actions .sm-btn {
                flex: 1;
            }

            .sm-loans-filters {
                grid-template-columns: 1fr;
            }

            .sm-loans-search {
                grid-column: auto;
            }

            .sm-loans-filter-actions {
                width: 100%;
            }

            .sm-loans-filter-actions .sm-btn {
                flex: 1;
            }

            .sm-loans-panel-head {
                align-items: flex-start;
            }
        }
    </style>
</x-app-layout>

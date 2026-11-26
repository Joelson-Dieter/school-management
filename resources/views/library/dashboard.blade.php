<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            @php
                $totalBooks = $totalBooks ?? 0;
                $totalCopies = $totalCopies ?? 0;
                $availableCopies = $availableCopies ?? 0;
                $borrowedCopies = $borrowedCopies ?? 0;
                $overdueLoans = $overdueLoans ?? 0;
                $lostCopies = $lostCopies ?? 0;
                $damagedCopies = $damagedCopies ?? 0;
                $totalCategories = $totalCategories ?? 0;
                $studentBorrowings = $studentBorrowings ?? 0;
                $teacherBorrowings = $teacherBorrowings ?? 0;
                $totalStudents = $totalStudents ?? 0;
                $totalTeachers = $totalTeachers ?? 0;

                $recentBooks = collect($recentBooks ?? []);
                $recentLoans = collect($recentLoans ?? []);
                $overdueBooks = collect($overdueBooks ?? []);

                $formatLibraryDate = function ($date) {
                    return $date
                        ? \Illuminate\Support\Carbon::parse($date)->format('d M Y')
                        : '—';
                };

                $getBorrower = function ($loan) {
                    if ($loan->student) {
                        return $loan->student->full_name
                            ?? trim(($loan->student->first_name ?? '') . ' ' . ($loan->student->last_name ?? ''))
                            ?: 'Student';
                    }

                    if ($loan->teacher) {
                        return $loan->teacher->user?->name ?? 'Teacher';
                    }

                    return 'Unknown borrower';
                };

                $getBookTitle = function ($loan) {
                    return $loan->bookCopy?->book?->title ?? 'Book information unavailable';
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
                        && \Illuminate\Support\Carbon::parse($loan->due_date)->isPast()
                    ) {
                        return 'Overdue';
                    }

                    return ucfirst($loan->status ?? 'Unknown');
                };

                $getStatusClass = function ($status) {
                    return match (strtolower($status)) {
                        'returned', 'available' => 'is-success',
                        'overdue', 'lost', 'damaged' => 'is-danger',
                        'borrowed' => 'is-primary',
                        default => 'is-neutral',
                    };
                };

                $availabilityPercentage = $totalCopies > 0
                    ? min(100, round(($availableCopies / $totalCopies) * 100))
                    : 0;
            @endphp

            {{-- Page heading --}}
            <div class="sm-library-heading">
                <div>
                    <h1>Library Management</h1>
                    <p>Manage books, physical copies, borrowing and returns.</p>
                </div>

                <div class="sm-library-heading-meta">
                    <span>{{ now()->format('l, d F Y') }}</span>
                </div>
            </div>

            {{-- Flash messages --}}
            @if (session('success'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20" width="20" height="20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if (session('error'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20" width="20" height="20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            {{-- Main statistics --}}
            <div class="sm-stats">
                <div class="sm-stat">
                    <div class="sm-stat-label">Book Titles</div>
                    <div class="sm-stat-value">{{ number_format($totalBooks) }}</div>
                    <div class="sm-stat-note">Registered titles</div>
                </div>

                <div class="sm-stat">
                    <div class="sm-stat-label">Total Copies</div>
                    <div class="sm-stat-value">{{ number_format($totalCopies) }}</div>
                    <div class="sm-stat-note">Physical book copies</div>
                </div>

                <div class="sm-stat">
                    <div class="sm-stat-label">Available Copies</div>
                    <div class="sm-stat-value">{{ number_format($availableCopies) }}</div>
                    <div class="sm-stat-note">Ready for borrowing</div>
                </div>

                <div class="sm-stat">
                    <div class="sm-stat-label">Currently Borrowed</div>
                    <div class="sm-stat-value">{{ number_format($borrowedCopies) }}</div>
                    <div class="sm-stat-note">Active loans</div>
                </div>

                <div class="sm-stat">
                    <div class="sm-stat-label">Overdue Loans</div>
                    <div class="sm-stat-value">{{ number_format($overdueLoans) }}</div>
                    <div class="sm-stat-note">Past their due date</div>
                </div>

                <div class="sm-stat">
                    <div class="sm-stat-label">Categories</div>
                    <div class="sm-stat-value">{{ number_format($totalCategories) }}</div>
                    <div class="sm-stat-note">Book categories</div>
                </div>
            </div>

            {{-- Main dashboard grid --}}
            <div class="sm-dash-grid">

                {{-- Collection overview --}}
                <section class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Book Collection</h2>
                            <p>Overview of the physical library collection</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-library-borrowers">
                            <div class="sm-library-borrower">
                                <div class="sm-library-borrower-icon">✓</div>
                                <div>
                                    <div class="sm-library-borrower-label">Available</div>
                                    <div class="sm-library-borrower-value">
                                        {{ number_format($availableCopies) }}
                                    </div>
                                </div>
                            </div>

                            <div class="sm-library-borrower">
                                <div class="sm-library-borrower-icon">↗</div>
                                <div>
                                    <div class="sm-library-borrower-label">Borrowed</div>
                                    <div class="sm-library-borrower-value">
                                        {{ number_format($borrowedCopies) }}
                                    </div>
                                </div>
                            </div>

                            <div class="sm-library-borrower">
                                <div class="sm-library-borrower-icon">!</div>
                                <div>
                                    <div class="sm-library-borrower-label">Lost</div>
                                    <div class="sm-library-borrower-value">
                                        {{ number_format($lostCopies) }}
                                    </div>
                                </div>
                            </div>

                            <div class="sm-library-borrower">
                                <div class="sm-library-borrower-icon">◇</div>
                                <div>
                                    <div class="sm-library-borrower-label">Damaged</div>
                                    <div class="sm-library-borrower-value">
                                        {{ number_format($damagedCopies) }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="sm-library-availability">
                            <div class="sm-library-availability-head">
                                <span>Available collection</span>
                                <strong>{{ $availabilityPercentage }}%</strong>
                            </div>

                            <div class="sm-progress">
                                <div class="sm-progress-bar"
                                     style="width: {{ $availabilityPercentage }}%">
                                </div>
                            </div>

                            <div class="sm-meta">
                                {{ number_format($availableCopies) }} of
                                {{ number_format($totalCopies) }} copies are available.
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Borrower overview --}}
                <section class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Borrower Overview</h2>
                            <p>Students and teachers using the library</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-library-borrowers">

                            <div class="sm-library-borrower">
                                <div class="sm-library-borrower-icon">S</div>
                                <div>
                                    <div class="sm-library-borrower-label">Students</div>
                                    <div class="sm-library-borrower-value">
                                        {{ number_format($totalStudents) }}
                                    </div>
                                    <div class="sm-library-borrower-detail">
                                        {{ number_format($studentBorrowings) }} active borrowings
                                    </div>
                                </div>
                            </div>

                            <div class="sm-library-borrower">
                                <div class="sm-library-borrower-icon">T</div>
                                <div>
                                    <div class="sm-library-borrower-label">Teachers</div>
                                    <div class="sm-library-borrower-value">
                                        {{ number_format($totalTeachers) }}
                                    </div>
                                    <div class="sm-library-borrower-detail">
                                        {{ number_format($teacherBorrowings) }} active borrowings
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </section>

            </div>

            {{-- Recently registered books --}}
            <section class="sm-panel sm-library-section">
                <div class="sm-panel-head">
                    <div>
                        <h2>Recently Registered Books</h2>
                        <p>Latest books added to the library collection</p>
                    </div>

                    <a href="{{ route('library.books.index') }}" class="sm-library-link">
                        View all books
                        <span aria-hidden="true">→</span>
                    </a>
                </div>

                <div class="sm-panel-body">
                    @if ($recentBooks->isEmpty())
                        <div class="sm-library-empty">
                            <strong>No books registered yet</strong>
                            <p>Books you register will appear here.</p>
                        </div>
                    @else
                        <div class="sm-library-table-wrap">
                            <table class="sm-library-table">
                                <thead>
                                    <tr>
                                        <th>Book Title</th>
                                        <th>ISBN</th>
                                        <th>Category</th>
                                        <th>Author</th>
                                        <th>Total Copies</th>
                                        <th>Available</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($recentBooks as $book)
                                        @php
                                            $bookTotalCopies = (int) ($book->total_copies ?? 0);
                                            $bookAvailableCopies = (int) ($book->available_copies ?? 0);

                                            $bookStatus = $bookTotalCopies === 0
                                                ? 'No copies'
                                                : ($bookAvailableCopies > 0 ? 'Available' : 'Unavailable');

                                            $bookStatusClass = $bookAvailableCopies > 0
                                                ? 'is-success'
                                                : 'is-neutral';
                                        @endphp

                                        <tr>
                                            <td>
                                                <strong>{{ $book->title ?? 'Untitled book' }}</strong>
                                            </td>

                                            <td>{{ $book->isbn ?? '—' }}</td>

                                            <td>
                                                {{ $book->category?->name ?? 'Uncategorised' }}
                                            </td>

                                            <td>{{ $book->author ?? '—' }}</td>

                                            <td>
                                                <strong>{{ number_format($bookTotalCopies) }}</strong>
                                            </td>

                                            <td>
                                                {{ number_format($bookAvailableCopies) }}
                                            </td>

                                            <td>
                                                <span class="sm-library-status {{ $bookStatusClass }}">
                                                    {{ $bookStatus }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Recent loans --}}
            <section class="sm-panel sm-library-section">
                <div class="sm-panel-head">
                    <div>
                        <h2>Recent Library Transactions</h2>
                        <p>Latest book borrowing and return activity</p>
                    </div>
                </div>

                <div class="sm-panel-body">
                    @if ($recentLoans->isEmpty())
                        <div class="sm-library-empty">
                            <strong>No library transactions yet</strong>
                            <p>Borrowing and return transactions will appear here.</p>
                        </div>
                    @else
                        <div class="sm-library-table-wrap">
                            <table class="sm-library-table">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Borrower</th>
                                        <th>Borrowed Date</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($recentLoans as $loan)
                                        @php
                                            $status = $getLoanStatus($loan);
                                        @endphp

                                        <tr>
                                            <td>
                                                <strong>{{ $getBookTitle($loan) }}</strong>
                                                <div class="sm-meta">
                                                    Accession No:
                                                    {{ $loan->bookCopy?->accession_number ?? '—' }}
                                                </div>
                                            </td>

                                            <td>
                                                {{ $getBorrower($loan) }}
                                                <div class="sm-meta">
                                                    {{ $loan->student ? 'Student' : ($loan->teacher ? 'Teacher' : '—') }}
                                                </div>
                                            </td>

                                            <td>
                                                {{ $formatLibraryDate($loan->borrowed_at ?? $loan->issued_at ?? null) }}
                                            </td>

                                            <td>
                                                {{ $formatLibraryDate($loan->due_date ?? null) }}
                                            </td>

                                            <td>
                                                <span class="sm-library-status {{ $getStatusClass($status) }}">
                                                    {{ $status }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Overdue books --}}
            <section class="sm-panel sm-library-section">
                <div class="sm-panel-head">
                    <div>
                        <h2>Overdue Books</h2>
                        <p>Books that have passed their expected return date</p>
                    </div>

                    <span class="sm-library-status {{ $overdueBooks->isNotEmpty() ? 'is-danger' : 'is-success' }}">
                        {{ number_format($overdueBooks->count()) }} overdue
                    </span>
                </div>

                <div class="sm-panel-body">
                    @if ($overdueBooks->isEmpty())
                        <div class="sm-library-empty is-success">
                            <strong>No overdue books</strong>
                            <p>There are currently no books past their due dates.</p>
                        </div>
                    @else
                        <div class="sm-library-table-wrap">
                            <table class="sm-library-table">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Borrower</th>
                                        <th>Borrowed Date</th>
                                        <th>Due Date</th>
                                        <th>Days Overdue</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($overdueBooks as $loan)
                                        @php
                                            $daysOverdue = $loan->due_date
                                                ? max(
                                                    0,
                                                    (int) \Illuminate\Support\Carbon::parse($loan->due_date)
                                                        ->startOfDay()
                                                        ->diffInDays(now()->startOfDay())
                                                )
                                                : 0;
                                        @endphp

                                        <tr>
                                            <td>
                                                <strong>{{ $getBookTitle($loan) }}</strong>
                                                <div class="sm-meta">
                                                    Accession No:
                                                    {{ $loan->bookCopy?->accession_number ?? '—' }}
                                                </div>
                                            </td>

                                            <td>{{ $getBorrower($loan) }}</td>

                                            <td>
                                                {{ $formatLibraryDate($loan->borrowed_at ?? $loan->issued_at ?? null) }}
                                            </td>

                                            <td>
                                                {{ $formatLibraryDate($loan->due_date ?? null) }}
                                            </td>

                                            <td>
                                                <span class="sm-library-status is-danger">
                                                    {{ $daysOverdue }} days
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>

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

        .sm-library-heading-meta {
            color: var(--sm-muted, #5b6b7e);
            font-size: 13px;
            white-space: nowrap;
        }

        .sm-library-section {
            margin-top: 20px;
        }

        .sm-library-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--sm-primary, #043f77);
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }

        .sm-library-link:hover {
            text-decoration: underline;
        }

        .sm-library-borrowers {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .sm-library-borrower {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            min-width: 0;
        }

        .sm-library-borrower-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            border-radius: 10px;
            background: var(--sm-primary-tint, #e8f0f8);
            color: var(--sm-primary, #043f77);
            font-size: 15px;
            font-weight: 750;
        }

        .sm-library-borrower-label {
            color: var(--sm-muted, #5b6b7e);
            font-size: 13px;
        }

        .sm-library-borrower-value {
            margin-top: 3px;
            color: var(--sm-text, #0f1b2d);
            font-size: 21px;
            font-weight: 750;
            line-height: 1.3;
        }

        .sm-library-borrower-detail {
            margin-top: 3px;
            color: var(--sm-muted, #5b6b7e);
            font-size: 12px;
        }

        .sm-library-availability {
            margin-top: 22px;
        }

        .sm-library-availability-head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 9px;
            color: var(--sm-text, #0f1b2d);
            font-size: 13px;
        }

        .sm-library-availability-head strong {
            color: var(--sm-primary, #043f77);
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
            padding: 12px 14px;
            background: #f7f9fc;
            color: var(--sm-muted, #5b6b7e);
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            white-space: nowrap;
        }

        .sm-library-table td {
            padding: 13px 14px;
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

        .sm-library-table td strong {
            font-weight: 650;
        }

        .sm-library-status {
            display: inline-flex;
            align-items: center;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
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
            background: var(--sm-primary-tint, #e8f0f8);
            color: var(--sm-primary, #043f77);
        }

        .sm-library-status.is-neutral {
            background: #f0f2f5;
            color: #596579;
        }

        .sm-library-empty {
            padding: 28px 15px;
            text-align: center;
            color: var(--sm-muted, #5b6b7e);
        }

        .sm-library-empty strong {
            display: block;
            margin-bottom: 5px;
            color: var(--sm-text, #0f1b2d);
            font-size: 14px;
        }

        .sm-library-empty p {
            margin: 0;
            font-size: 13px;
        }

        .sm-library-empty.is-success strong {
            color: #187344;
        }

        @media (max-width: 640px) {
            .sm-library-heading {
                flex-direction: column;
            }

            .sm-library-heading h1 {
                font-size: 20px;
            }

            .sm-library-borrowers {
                grid-template-columns: 1fr;
            }

            .sm-library-table {
                min-width: 650px;
            }
        }
    </style>
</x-app-layout>

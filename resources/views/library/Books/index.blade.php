<x-app-layout>
    <div class="sm-page sm-book-page">
        <div class="sm-wrap">

            {{-- Page Heading --}}
            <div class="sm-book-heading">
                <div>
                    <h1>Books Management</h1>
                    <p>Manage the library catalogue, book details and availability.</p>
                </div>

                <a href="{{ route('library.books.create') }}"
                   class="sm-book-primary-btn">
                    <span aria-hidden="true">+</span>
                    Add New Book
                </a>
            </div>

            {{-- Flash Messages --}}
            @if (session('success'))
                <div class="sm-book-alert sm-book-alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="sm-book-alert sm-book-alert-error">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Summary Cards --}}
            <div class="sm-book-stats">

                <div class="sm-book-stat">
                    <div class="sm-book-stat-icon sm-book-icon-blue">B</div>
                    <div>
                        <span>Total Books</span>
                        <strong>{{ number_format($totalBooks) }}</strong>
                        <small>Registered titles</small>
                    </div>
                </div>

                <div class="sm-book-stat">
                    <div class="sm-book-stat-icon sm-book-icon-green">A</div>
                    <div>
                        <span>Active Books</span>
                        <strong>{{ number_format($activeBooks) }}</strong>
                        <small>Available in catalogue</small>
                    </div>
                </div>

                <div class="sm-book-stat">
                    <div class="sm-book-stat-icon sm-book-icon-orange">I</div>
                    <div>
                        <span>Inactive Books</span>
                        <strong>{{ number_format($inactiveBooks) }}</strong>
                        <small>Deactivated titles</small>
                    </div>
                </div>

            </div>

            {{-- Books Table --}}
            <section class="sm-panel sm-book-panel">

                <div class="sm-panel-head">
                    <div>
                        <h2>Library Catalogue</h2>
                        <p>Browse and manage registered books.</p>
                    </div>

                    <span class="sm-book-total">
                        {{ $books->total() }} records
                    </span>
                </div>

                <div class="sm-panel-body">

                    {{-- Filters --}}
                    <form method="GET"
                          action="{{ route('library.books.index') }}"
                          class="sm-book-filters">

                        <div class="sm-book-search">
                            <label for="book-search">Search books</label>
                            <input
                                type="text"
                                id="book-search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Search title, author, ISBN or publisher..."
                            >
                        </div>

                        <div class="sm-book-filter-field">
                            <label for="book-category">Category</label>
                            <select id="book-category" name="category">
                                <option value="">All Categories</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}"
                                        @selected((string) request('category') === (string) $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm-book-filter-field">
                            <label for="book-status">Status</label>
                            <select id="book-status" name="status">
                                <option value="">All Statuses</option>
                                <option value="active" @selected(request('status') === 'active')>
                                    Active
                                </option>
                                <option value="inactive" @selected(request('status') === 'inactive')>
                                    Inactive
                                </option>
                            </select>
                        </div>

                        <div class="sm-book-filter-actions">
                            <button type="submit" class="sm-book-filter-btn">
                                Filter
                            </button>

                            @if (request()->hasAny(['search', 'category', 'status']))
                                <a href="{{ route('library.books.index') }}"
                                   class="sm-book-clear-btn">
                                    Clear
                                </a>
                            @endif
                        </div>

                    </form>

                    {{-- Table --}}
                    <div class="sm-book-table-wrap">
                        <table class="sm-book-table">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Category</th>
                                    <th>Author</th>
                                    <th>ISBN</th>
                                    <th class="text-center">Copies</th>
                                    <th class="text-center">Loans</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($books as $book)
                                    <tr>
                                        <td>
                                            <div class="sm-book-title-cell">
                                                <div class="sm-book-cover">
                                                    @if ($book->cover_image)
                                                        <img
                                                            src="{{ asset('storage/' . $book->cover_image) }}"
                                                            alt="{{ $book->title }}"
                                                        >
                                                    @else
                                                        <span>BOOK</span>
                                                    @endif
                                                </div>

                                                <div class="sm-book-title-details">
                                                    <strong>{{ $book->title }}</strong>
                                                    <small>
                                                        {{ $book->edition ?: 'Edition not specified' }}
                                                        @if ($book->publication_year)
                                                            · {{ $book->publication_year }}
                                                        @endif
                                                    </small>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            {{ $book->category?->name ?? 'Uncategorised' }}
                                        </td>

                                        <td>{{ $book->author }}</td>

                                        <td>
                                            <span class="sm-book-isbn">
                                                {{ $book->isbn ?: '—' }}
                                            </span>
                                        </td>

                                        <td class="text-center">
                                            <span class="sm-book-count">
                                                {{ number_format($book->copies_count) }}
                                            </span>
                                        </td>

                                        <td class="text-center">
                                            <span class="sm-book-count">
                                                {{ number_format($book->loans_count) }}
                                            </span>
                                        </td>

                                        <td>
                                            @if ($book->is_active)
                                                <span class="sm-book-status sm-book-status-active">
                                                    Active
                                                </span>
                                            @else
                                                <span class="sm-book-status sm-book-status-inactive">
                                                    Inactive
                                                </span>
                                            @endif
                                        </td>

                                        <td>
                                            <div class="sm-book-actions">

                                                <a href="{{ route('library.books.edit', $book) }}"
                                                   class="sm-book-action sm-book-edit">
                                                    Edit
                                                </a>

                                                <form method="POST"
                                                      action="{{ route('library.books.toggle-status', $book) }}">
                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="submit"
                                                            class="sm-book-action {{ $book->is_active ? 'sm-book-deactivate' : 'sm-book-activate' }}"
                                                            onclick="return confirm('Are you sure you want to {{ $book->is_active ? 'deactivate' : 'activate' }} this book?')">
                                                        {{ $book->is_active ? 'Deactivate' : 'Activate' }}
                                                    </button>
                                                </form>

                                                <form method="POST"
                                                      action="{{ route('library.books.destroy', $book) }}">
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit"
                                                            class="sm-book-action sm-book-delete"
                                                            onclick="return confirm('Are you sure you want to delete this book? This action cannot be undone.')">
                                                        Delete
                                                    </button>
                                                </form>

                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8">
                                            <div class="sm-book-empty">
                                                <strong>No books found</strong>
                                                <p>
                                                    @if (request()->hasAny(['search', 'category', 'status']))
                                                        Try changing your search or filters.
                                                    @else
                                                        Start by registering your first library book.
                                                    @endif
                                                </p>

                                                <a href="{{ route('library.books.create') }}"
                                                   class="sm-book-primary-btn">
                                                    Add New Book
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    @if ($books->hasPages())
                        <div class="sm-book-pagination">
                            {{ $books->links() }}
                        </div>
                    @endif

                </div>
            </section>

        </div>
    </div>

    <style>
        .sm-book-page {
            width: 100%;
            min-width: 0;
        }

        .sm-book-page .sm-wrap {
            width: 100%;
            max-width: 1440px;
            min-width: 0;
            margin: 0 auto;
        }

        .sm-book-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 24px;
        }

        .sm-book-heading h1 {
            margin: 0;
            color: #172b3a;
            font-size: 24px;
            font-weight: 700;
            line-height: 1.3;
        }

        .sm-book-heading p {
            margin: 6px 0 0;
            color: #64748b;
            font-size: 14px;
            line-height: 1.5;
        }

        .sm-book-primary-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 40px;
            padding: 10px 16px;
            border: 1px solid #043f77;
            border-radius: 7px;
            background: #043f77;
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
            transition: background .2s ease;
        }

        .sm-book-primary-btn:hover {
            background: #032f59;
            color: #fff;
        }

        .sm-book-alert {
            margin-bottom: 18px;
            padding: 13px 16px;
            border-radius: 7px;
            font-size: 13px;
        }

        .sm-book-alert-success {
            border: 1px solid #bbf7d0;
            background: #f0fdf4;
            color: #166534;
        }

        .sm-book-alert-error {
            border: 1px solid #fecaca;
            background: #fef2f2;
            color: #991b1b;
        }

        .sm-book-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .sm-book-stat {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
            min-height: 125px;
            padding: 20px 22px;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            background: #fff;
            box-shadow: 0 2px 7px rgba(15, 23, 42, .035);
        }

        .sm-book-stat-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 46px;
            width: 46px;
            height: 46px;
            border-radius: 10px;
            font-size: 17px;
            font-weight: 700;
        }

        .sm-book-icon-blue {
            background: #eaf2fb;
            color: #043f77;
        }

        .sm-book-icon-green {
            background: #e9f8ef;
            color: #15803d;
        }

        .sm-book-icon-orange {
            background: #fff4e5;
            color: #c26a13;
        }

        .sm-book-stat span {
            display: block;
            margin-bottom: 5px;
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
        }

        .sm-book-stat strong {
            display: block;
            color: #172b3a;
            font-size: 25px;
            font-weight: 700;
            line-height: 1.2;
        }

        .sm-book-stat small {
            display: block;
            margin-top: 5px;
            color: #94a3b8;
            font-size: 12px;
        }

        .sm-book-panel {
            width: 100%;
            overflow: hidden;
        }

        .sm-book-panel .sm-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .sm-book-panel .sm-panel-head h2 {
            margin: 0;
            color: #172b3a;
            font-size: 16px;
            font-weight: 700;
        }

        .sm-book-panel .sm-panel-head p {
            margin: 5px 0 0;
            color: #64748b;
            font-size: 13px;
        }

        .sm-book-total {
            padding: 6px 10px;
            border: 1px solid #dbe5ee;
            border-radius: 6px;
            background: #f8fafc;
            color: #475569;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .sm-book-panel .sm-panel-body {
            padding: 20px;
        }

        .sm-book-filters {
            display: grid;
            grid-template-columns: minmax(220px, 1fr) 190px 160px auto;
            align-items: end;
            gap: 12px;
            margin-bottom: 20px;
        }

        .sm-book-search,
        .sm-book-filter-field {
            min-width: 0;
        }

        .sm-book-filters label {
            display: block;
            margin-bottom: 7px;
            color: #475569;
            font-size: 12px;
            font-weight: 600;
        }

        .sm-book-filters input,
        .sm-book-filters select {
            width: 100%;
            height: 40px;
            padding: 8px 11px;
            border: 1px solid #dbe3eb;
            border-radius: 6px;
            background: #fff;
            color: #334155;
            font-size: 13px;
            outline: none;
        }

        .sm-book-filters input:focus,
        .sm-book-filters select:focus {
            border-color: #043f77;
            box-shadow: 0 0 0 2px rgba(4, 63, 119, .08);
        }

        .sm-book-filter-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sm-book-filter-btn,
        .sm-book-clear-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 9px 15px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .sm-book-filter-btn {
            border: 1px solid #043f77;
            background: #043f77;
            color: #fff;
        }

        .sm-book-filter-btn:hover {
            background: #032f59;
        }

        .sm-book-clear-btn {
            border: 1px solid #dbe3eb;
            background: #fff;
            color: #475569;
        }

        .sm-book-clear-btn:hover {
            background: #f8fafc;
        }

        .sm-book-table-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e5eaf0;
            border-radius: 7px;
        }

        .sm-book-table {
            width: 100%;
            min-width: 1150px;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .sm-book-table th {
            padding: 13px 12px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: .035em;
            white-space: nowrap;
        }

        .sm-book-table td {
            padding: 13px 12px;
            border-bottom: 1px solid #edf1f5;
            color: #475569;
            font-size: 12px;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .sm-book-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .sm-book-table tbody tr:hover {
            background: #fbfdff;
        }

        .sm-book-table th:nth-child(1) { width: 23%; }
        .sm-book-table th:nth-child(2) { width: 12%; }
        .sm-book-table th:nth-child(3) { width: 12%; }
        .sm-book-table th:nth-child(4) { width: 13%; }
        .sm-book-table th:nth-child(5) { width: 7%; }
        .sm-book-table th:nth-child(6) { width: 7%; }
        .sm-book-table th:nth-child(7) { width: 9%; }
        .sm-book-table th:nth-child(8) { width: 17%; }

        .sm-book-title-cell {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .sm-book-cover {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 40px;
            width: 40px;
            height: 52px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            background: #f1f5f9;
            color: #64748b;
            font-size: 9px;
            font-weight: 700;
        }

        .sm-book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .sm-book-title-details {
            min-width: 0;
        }

        .sm-book-title-details strong {
            display: block;
            color: #172b3a;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.45;
        }

        .sm-book-title-details small {
            display: block;
            margin-top: 4px;
            color: #94a3b8;
            font-size: 11px;
        }

        .sm-book-isbn {
            color: #64748b;
            font-size: 11px;
        }

        .sm-book-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 28px;
            padding: 5px 8px;
            border-radius: 5px;
            background: #f1f5f9;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
        }

        .sm-book-status {
            display: inline-flex;
            align-items: center;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .sm-book-status-active {
            background: #eaf8ef;
            color: #15803d;
        }

        .sm-book-status-inactive {
            background: #f1f5f9;
            color: #64748b;
        }

        .sm-book-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 5px;
        }

        .sm-book-actions form {
            display: inline-flex;
            margin: 0;
        }

        .sm-book-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 29px;
            padding: 5px 8px;
            border: 1px solid transparent;
            border-radius: 5px;
            font-size: 10px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
        }

        .sm-book-edit {
            border-color: #dbeafe;
            background: #eff6ff;
            color: #1d4ed8;
        }

        .sm-book-deactivate {
            border-color: #fed7aa;
            background: #fff7ed;
            color: #c2410c;
        }

        .sm-book-activate {
            border-color: #bbf7d0;
            background: #f0fdf4;
            color: #15803d;
        }

        .sm-book-delete {
            border-color: #fecaca;
            background: #fef2f2;
            color: #b91c1c;
        }

        .sm-book-empty {
            padding: 45px 20px;
            text-align: center;
        }

        .sm-book-empty strong {
            display: block;
            color: #334155;
            font-size: 15px;
        }

        .sm-book-empty p {
            margin: 7px 0 17px;
            color: #94a3b8;
            font-size: 13px;
        }

        .sm-book-pagination {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .text-center {
            text-align: center !important;
        }

        .text-right {
            text-align: right !important;
        }

        @media (max-width: 1100px) {
            .sm-book-filters {
                grid-template-columns: minmax(200px, 1fr) 180px;
            }

            .sm-book-filter-actions {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 850px) {
            .sm-book-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .sm-book-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .sm-book-heading h1 {
                font-size: 21px;
            }

            .sm-book-primary-btn {
                width: 100%;
            }

            .sm-book-stats {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .sm-book-stat {
                min-height: 105px;
            }

            .sm-book-filters {
                grid-template-columns: 1fr;
            }

            .sm-book-filter-actions {
                grid-column: auto;
            }

            .sm-book-filter-btn,
            .sm-book-clear-btn {
                flex: 1;
            }

            .sm-book-panel .sm-panel-body {
                padding: 14px;
            }

            .sm-book-panel .sm-panel-head {
                align-items: flex-start;
                flex-direction: column;
            }

            .sm-book-pagination {
                justify-content: flex-start;
                overflow-x: auto;
            }
        }
    </style>
</x-app-layout>

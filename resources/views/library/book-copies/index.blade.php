<x-app-layout>

<style>
    .sm-copies-page {
        max-width: 1440px;
        margin: 0 auto;
        padding: 22px;
        color: #263746;
    }

    .sm-copies-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
    }

    .sm-copies-header h2 {
        margin: 0 0 5px;
        color: #19364e;
        font-size: 21px;
        font-weight: 700;
    }

    .sm-copies-header p {
        margin: 0;
        color: #778597;
        font-size: 13px;
    }

    .sm-copies-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 39px;
        padding: 9px 15px;
        border: 1px solid transparent;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: .2s;
    }

    .sm-copies-btn-primary {
        color: #fff;
        background: #043f77;
    }

    .sm-copies-btn-primary:hover {
        color: #fff;
        background: #032f5a;
    }

    .sm-copies-btn-edit {
        color: #043f77;
        background: #eef5fb;
        border-color: #dce9f5;
    }

    .sm-copies-btn-edit:hover {
        color: #032f5a;
        background: #e1edf8;
    }

    .sm-copies-btn-delete {
        color: #c0392b;
        background: #fff1ef;
        border-color: #f5d9d5;
    }

    .sm-copies-btn-delete:hover {
        color: #a5281c;
        background: #ffe5e1;
    }

    .sm-copies-stats {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 13px;
        margin-bottom: 20px;
    }

    .sm-copies-stat {
        display: flex;
        align-items: center;
        gap: 13px;
        min-width: 0;
        padding: 16px;
        background: #fff;
        border: 1px solid #e4eaf0;
        border-radius: 9px;
        box-shadow: 0 3px 12px rgba(20, 45, 70, .035);
    }

    .sm-copies-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        flex: 0 0 40px;
        border-radius: 9px;
        background: #eef5fb;
        color: #043f77;
        font-size: 16px;
    }

    .sm-copies-stat-label {
        margin-bottom: 4px;
        color: #778597;
        font-size: 11px;
        font-weight: 600;
    }

    .sm-copies-stat-value {
        color: #19364e;
        font-size: 21px;
        font-weight: 750;
        line-height: 1.2;
    }

    .sm-copies-panel {
        overflow: hidden;
        background: #fff;
        border: 1px solid #e4eaf0;
        border-radius: 10px;
        box-shadow: 0 3px 12px rgba(20, 45, 70, .04);
    }

    .sm-copies-panel-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 16px 18px;
        border-bottom: 1px solid #e9edf2;
    }

    .sm-copies-panel-head h3 {
        margin: 0;
        color: #263746;
        font-size: 15px;
        font-weight: 700;
    }

    .sm-copies-panel-body {
        padding: 18px;
    }

    .sm-copies-filters {
        display: grid;
        grid-template-columns: minmax(200px, 2fr) repeat(3, minmax(140px, 1fr)) auto auto;
        gap: 9px;
        margin-bottom: 17px;
    }

    .sm-copies-filters input,
    .sm-copies-filters select {
        width: 100%;
        min-height: 39px;
        padding: 8px 11px;
        border: 1px solid #d6dee7;
        border-radius: 7px;
        background: #fff;
        color: #405166;
        font-size: 12px;
        outline: none;
    }

    .sm-copies-filters input:focus,
    .sm-copies-filters select:focus {
        border-color: #043f77;
        box-shadow: 0 0 0 3px rgba(4, 63, 119, .08);
    }

    .sm-copies-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .sm-copies-table {
        width: 100%;
        min-width: 1050px;
        border-collapse: collapse;
    }

    .sm-copies-table thead th {
        padding: 12px 11px;
        background: #f7f9fb;
        border-bottom: 1px solid #e5eaf0;
        color: #657487;
        font-size: 11px;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }

    .sm-copies-table tbody td {
        padding: 13px 11px;
        border-bottom: 1px solid #edf0f4;
        color: #405166;
        font-size: 12px;
        vertical-align: middle;
    }

    .sm-copies-table tbody tr:last-child td {
        border-bottom: none;
    }

    .sm-copies-table tbody tr:hover {
        background: #fbfcfe;
    }

    .sm-copies-book-title {
        color: #19364e;
        font-weight: 700;
        font-size: 12px;
    }

    .sm-copies-subtext {
        display: block;
        margin-top: 3px;
        color: #8995a4;
        font-size: 11px;
    }

    .sm-copies-badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        text-transform: capitalize;
        white-space: nowrap;
    }

    .sm-copies-status-available {
        color: #167548;
        background: #e8f7ef;
    }

    .sm-copies-status-borrowed {
        color: #9a6500;
        background: #fff5dc;
    }

    .sm-copies-status-lost {
        color: #a12c35;
        background: #fcebed;
    }

    .sm-copies-status-damaged {
        color: #a84d18;
        background: #fff0e6;
    }

    .sm-copies-status-withdrawn {
        color: #647184;
        background: #edf0f4;
    }

    .sm-copies-condition {
        color: #405166;
        text-transform: capitalize;
    }

    .sm-copies-actions {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .sm-copies-actions .sm-copies-btn {
        min-height: 31px;
        padding: 6px 9px;
        font-size: 11px;
    }

    .sm-copies-empty {
        padding: 45px 15px !important;
        color: #8995a4 !important;
        text-align: center;
    }

    .sm-copies-empty i {
        display: block;
        margin-bottom: 12px;
        color: #b6c2cf;
        font-size: 28px;
    }

    .sm-copies-pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        padding-top: 17px;
        margin-top: 8px;
        border-top: 1px solid #edf0f4;
        color: #778597;
        font-size: 12px;
    }

    .sm-copies-alert {
        padding: 12px 15px;
        margin-bottom: 16px;
        border: 1px solid transparent;
        border-radius: 7px;
        font-size: 13px;
    }

    .sm-copies-alert-success {
        color: #176b43;
        background: #eaf7ef;
        border-color: #ccebd8;
    }

    .sm-copies-alert-error {
        color: #a12c35;
        background: #fcebed;
        border-color: #f3d0d4;
    }

    @media(max-width: 1100px) {
        .sm-copies-stats {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .sm-copies-filters {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media(max-width: 650px) {
        .sm-copies-page {
            padding: 14px;
        }

        .sm-copies-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .sm-copies-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        .sm-copies-stat {
            padding: 12px;
            gap: 9px;
        }

        .sm-copies-stat-icon {
            width: 34px;
            height: 34px;
            flex-basis: 34px;
        }

        .sm-copies-stat-value {
            font-size: 18px;
        }

        .sm-copies-filters {
            grid-template-columns: 1fr 1fr;
        }

        .sm-copies-filters .search-field {
            grid-column: 1 / -1;
        }

        .sm-copies-panel-body {
            padding: 12px;
        }

        .sm-copies-pagination {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>

<div class="sm-copies-page">

    <div class="sm-copies-header">
        <div>
            <h2>Book Copies</h2>
            <p>Manage individual physical copies, accession numbers and availability.</p>
        </div>

        <a href="{{ route('library.book-copies.create') }}"
           class="sm-copies-btn sm-copies-btn-primary">
            <i class="fas fa-plus"></i>
            Register Book Copy
        </a>
    </div>

    @if(session('success'))
        <div class="sm-copies-alert sm-copies-alert-success">
            <i class="fas fa-check-circle"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="sm-copies-alert sm-copies-alert-error">
            <i class="fas fa-exclamation-circle"></i>
            {{ session('error') }}
        </div>
    @endif

    {{-- Statistics --}}
    <div class="sm-copies-stats">

        <div class="sm-copies-stat">
            <div class="sm-copies-stat-icon">
                <i class="fas fa-book"></i>
            </div>
            <div>
                <div class="sm-copies-stat-label">Total Copies</div>
                <div class="sm-copies-stat-value">{{ number_format($stats['total']) }}</div>
            </div>
        </div>

        <div class="sm-copies-stat">
            <div class="sm-copies-stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div>
                <div class="sm-copies-stat-label">Available</div>
                <div class="sm-copies-stat-value">{{ number_format($stats['available']) }}</div>
            </div>
        </div>

        <div class="sm-copies-stat">
            <div class="sm-copies-stat-icon">
                <i class="fas fa-book-reader"></i>
            </div>
            <div>
                <div class="sm-copies-stat-label">Borrowed</div>
                <div class="sm-copies-stat-value">{{ number_format($stats['borrowed']) }}</div>
            </div>
        </div>

        <div class="sm-copies-stat">
            <div class="sm-copies-stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div>
                <div class="sm-copies-stat-label">Damaged</div>
                <div class="sm-copies-stat-value">{{ number_format($stats['damaged']) }}</div>
            </div>
        </div>

        <div class="sm-copies-stat">
            <div class="sm-copies-stat-icon">
                <i class="fas fa-search"></i>
            </div>
            <div>
                <div class="sm-copies-stat-label">Lost</div>
                <div class="sm-copies-stat-value">{{ number_format($stats['lost']) }}</div>
            </div>
        </div>

    </div>

    {{-- Copies table --}}
    <div class="sm-copies-panel">

        <div class="sm-copies-panel-head">
            <h3>Registered Copies</h3>
        </div>

        <div class="sm-copies-panel-body">

            <form method="GET"
                  action="{{ route('library.book-copies.index') }}"
                  class="sm-copies-filters">

                <input
                    class="search-field"
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search title, author, accession number or barcode..."
                >

                <select name="book_id">
                    <option value="">All Books</option>
                    @foreach($books as $book)
                        <option value="{{ $book->id }}"
                            @selected((string) request('book_id') === (string) $book->id)>
                            {{ $book->title }}
                        </option>
                    @endforeach
                </select>

                <select name="status">
                    <option value="">All Statuses</option>
                    @foreach(['available', 'borrowed', 'lost', 'damaged', 'withdrawn'] as $status)
                        <option value="{{ $status }}"
                            @selected(request('status') === $status)>
                            {{ ucfirst($status) }}
                        </option>
                    @endforeach
                </select>

                <select name="condition">
                    <option value="">All Conditions</option>
                    @foreach(['new', 'good', 'fair', 'poor', 'damaged'] as $condition)
                        <option value="{{ $condition }}"
                            @selected(request('condition') === $condition)>
                            {{ ucfirst($condition) }}
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="sm-copies-btn sm-copies-btn-primary">
                    <i class="fas fa-filter"></i>
                    Filter
                </button>

                <a href="{{ route('library.book-copies.index') }}"
                   class="sm-copies-btn sm-copies-btn-edit">
                    Reset
                </a>
            </form>

            <div class="sm-copies-table-wrap">
                <table class="sm-copies-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Book</th>
                            <th>Accession Number</th>
                            <th>Barcode</th>
                            <th>Condition</th>
                            <th>Status</th>
                            <th>Purchase Price</th>
                            <th>Loan Records</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($copies as $copy)
                            <tr>
                                <td>{{ $copies->firstItem() + $loop->index }}</td>

                                <td>
                                    <span class="sm-copies-book-title">
                                        {{ $copy->book?->title ?? 'Book unavailable' }}
                                    </span>

                                    @if($copy->book?->author)
                                        <span class="sm-copies-subtext">
                                            {{ $copy->book->author }}
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <strong>{{ $copy->accession_number }}</strong>
                                </td>

                                <td>
                                    {{ $copy->barcode ?: 'â€”' }}
                                </td>

                                <td>
                                    <span class="sm-copies-condition">
                                        {{ ucfirst($copy->condition) }}
                                    </span>
                                </td>

                                <td>
                                    <span class="sm-copies-badge sm-copies-status-{{ $copy->status }}">
                                        {{ ucfirst($copy->status) }}
                                    </span>
                                </td>

                                <td>
                                    {{ $copy->purchase_price !== null
                                        ? 'KSh ' . number_format((float) $copy->purchase_price, 2)
                                        : 'â€”' }}
                                </td>

                                <td>
                                    {{ number_format($copy->loans_count) }}
                                </td>

                                <td>
                                    <div class="sm-copies-actions">
                                        <a href="{{ route('library.book-copies.edit', $copy) }}"
                                           class="sm-copies-btn sm-copies-btn-edit"
                                           title="Edit copy">
                                            <i class="fas fa-edit"></i>
                                            Edit
                                        </a>

                                        <form
                                            action="{{ route('library.book-copies.destroy', $copy) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this book copy?');"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="sm-copies-btn sm-copies-btn-delete"
                                                    title="Delete copy">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="sm-copies-empty">
                                    <i class="fas fa-book-open"></i>
                                    No book copies found.
                                    <div class="sm-copies-subtext">
                                        Register a book copy or change your search filters.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="sm-copies-pagination">
                <div>
                    Showing {{ $copies->firstItem() ?? 0 }}
                    to {{ $copies->lastItem() ?? 0 }}
                    of {{ $copies->total() }} copies
                </div>

                <div>
                    {{ $copies->links() }}
                </div>
            </div>

        </div>
    </div>
</div>
</x-app-layout>

<x-app-layout>
    <div class="sm-page sm-category-page">
        <div class="sm-wrap">

            {{-- Page heading --}}
            <div class="sm-category-heading">
                <div>
                    <h1>Book Categories</h1>
                    <p>Organise and manage the school's library collection.</p>
                </div>

                <a href="{{ route('library.categories.create') }}" class="sm-category-btn">
                    <span>+</span>
                    Add Category
                </a>
            </div>

            {{-- Notifications --}}
            @if (session('success'))
                <div class="sm-category-alert is-success">
                    <span class="sm-category-alert-icon">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="sm-category-alert is-error">
                    <span class="sm-category-alert-icon">!</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            {{-- Statistics --}}
            <div class="sm-category-stats">

                <div class="sm-category-stat">
                    <div class="sm-category-stat-top">
                        <div class="sm-category-stat-icon">▤</div>
                        <span class="sm-category-stat-label">Total Categories</span>
                    </div>

                    <div class="sm-category-stat-value">
                        {{ number_format($totalCategories) }}
                    </div>

                    <div class="sm-category-stat-note">
                        All registered categories
                    </div>
                </div>

                <div class="sm-category-stat">
                    <div class="sm-category-stat-top">
                        <div class="sm-category-stat-icon is-success">✓</div>
                        <span class="sm-category-stat-label">Active Categories</span>
                    </div>

                    <div class="sm-category-stat-value">
                        {{ number_format($activeCategories) }}
                    </div>

                    <div class="sm-category-stat-note">
                        Available for book registration
                    </div>
                </div>

                <div class="sm-category-stat">
                    <div class="sm-category-stat-top">
                        <div class="sm-category-stat-icon is-neutral">◷</div>
                        <span class="sm-category-stat-label">Inactive Categories</span>
                    </div>

                    <div class="sm-category-stat-value">
                        {{ number_format($inactiveCategories) }}
                    </div>

                    <div class="sm-category-stat-note">
                        Currently disabled
                    </div>
                </div>

            </div>

            {{-- Category management --}}
            <section class="sm-category-panel">

                <div class="sm-category-panel-header">
                    <div>
                        <h2>All Categories</h2>
                        <p>Search, edit and manage library categories.</p>
                    </div>

                    <div class="sm-category-total">
                        {{ number_format($totalCategories) }} categories
                    </div>
                </div>

                <div class="sm-category-panel-body">

                    {{-- Search and filters --}}
                    <form method="GET"
                          action="{{ route('library.categories.index') }}"
                          class="sm-category-filters">

                        <div class="sm-category-search">
                            <span class="sm-category-search-icon">⌕</span>

                            <input
                                type="text"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Search category name or description..."
                                aria-label="Search categories"
                            >
                        </div>

                        <div class="sm-category-filter-status">
                            <select name="status" aria-label="Filter by status">
                                <option value="">All statuses</option>
                                <option value="active" @selected(request('status') === 'active')>
                                    Active
                                </option>
                                <option value="inactive" @selected(request('status') === 'inactive')>
                                    Inactive
                                </option>
                            </select>
                        </div>

                        <button type="submit" class="sm-category-filter-btn">
                            Filter
                        </button>

                        @if (request()->filled('search') || request()->filled('status'))
                            <a href="{{ route('library.categories.index') }}"
                               class="sm-category-reset">
                                Clear filters
                            </a>
                        @endif

                    </form>

                    {{-- Categories table --}}
                    <div class="sm-category-table-wrap">
                        <table class="sm-category-table">
                            <thead>
                                <tr>
                                    <th class="col-category">Category</th>
                                    <th class="col-description">Description</th>
                                    <th class="col-books">Books</th>
                                    <th class="col-status">Status</th>
                                    <th class="col-created">Created</th>
                                    <th class="col-actions">Actions</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($categories as $category)
                                    <tr>
                                        <td>
                                            <div class="sm-category-name">
                                                <span class="sm-category-name-icon">B</span>

                                                <div>
                                                    <strong>{{ $category->name }}</strong>
                                                    <small>Category #{{ $category->id }}</small>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <div class="sm-category-description">
                                                {{ $category->description ?: 'No description provided' }}
                                            </div>
                                        </td>

                                        <td>
                                            <span class="sm-category-book-count">
                                                {{ number_format($category->books_count) }}
                                            </span>
                                        </td>

                                        <td>
                                            @if ($category->is_active)
                                                <span class="sm-category-status is-active">
                                                    <span></span>
                                                    Active
                                                </span>
                                            @else
                                                <span class="sm-category-status is-inactive">
                                                    <span></span>
                                                    Inactive
                                                </span>
                                            @endif
                                        </td>

                                        <td>
                                            <span class="sm-category-date">
                                                {{ $category->created_at?->format('d M Y') ?? '—' }}
                                            </span>
                                        </td>

                                        <td>
                                            <div class="sm-category-actions">

                                                <a href="{{ route('library.categories.edit', $category) }}"
                                                   class="sm-category-action">
                                                    Edit
                                                </a>

                                                <form method="POST"
                                                      action="{{ route('library.categories.toggle-status', $category) }}">
                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="submit"
                                                            class="sm-category-action"
                                                            onclick="return confirm('Are you sure you want to {{ $category->is_active ? 'deactivate' : 'activate' }} this category?')">
                                                        {{ $category->is_active ? 'Deactivate' : 'Activate' }}
                                                    </button>
                                                </form>

                                                @if ($category->books_count === 0)
                                                    <form method="POST"
                                                          action="{{ route('library.categories.destroy', $category) }}">
                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="submit"
                                                                class="sm-category-action is-danger"
                                                                onclick="return confirm('Delete this category permanently?')">
                                                            Delete
                                                        </button>
                                                    </form>
                                                @endif

                                            </div>
                                        </td>
                                    </tr>

                                @empty
                                    <tr>
                                        <td colspan="6">
                                            <div class="sm-category-empty">
                                                <div class="sm-category-empty-icon">▤</div>

                                                <strong>No categories found</strong>

                                                <p>
                                                    @if (request()->filled('search') || request()->filled('status'))
                                                        Try changing your search or filter.
                                                    @else
                                                        Start by adding your first library category.
                                                    @endif
                                                </p>

                                                @if (!request()->filled('search') && !request()->filled('status'))
                                                    <a href="{{ route('library.categories.create') }}"
                                                       class="sm-category-empty-link">
                                                        Add your first category
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    @if ($categories->hasPages())
                        <div class="sm-category-pagination">
                            {{ $categories->links() }}
                        </div>
                    @endif

                </div>
            </section>

        </div>
    </div>

    <style>
        /* =========================================
           CATEGORY PAGE LAYOUT
        ========================================= */

        .sm-category-page {
            width: 100%;
            min-width: 0;
        }

        .sm-category-page .sm-wrap {
            width: 100%;
            max-width: 1440px;
            min-width: 0;
            margin-left: auto;
            margin-right: auto;
        }

        .sm-category-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 24px;
        }

        .sm-category-heading h1 {
            margin: 0;
            color: var(--sm-text, #0f1b2d);
            font-size: 23px;
            font-weight: 750;
            line-height: 1.3;
        }

        .sm-category-heading p {
            margin: 6px 0 0;
            color: var(--sm-muted, #5b6b7e);
            font-size: 14px;
        }

        /* =========================================
           BUTTONS
        ========================================= */

        .sm-category-btn,
        .sm-category-filter-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 40px;
            padding: 9px 17px;
            border: 1px solid var(--sm-primary, #043f77);
            border-radius: 7px;
            background: var(--sm-primary, #043f77);
            color: #fff;
            font-size: 13px;
            font-weight: 650;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
            transition: background .15s ease;
        }

        .sm-category-btn:hover,
        .sm-category-filter-btn:hover {
            background: var(--sm-primary-dark, #032f58);
            color: #fff;
        }

        .sm-category-btn span {
            font-size: 19px;
            line-height: 1;
        }

        /* =========================================
           NOTIFICATIONS
        ========================================= */

        .sm-category-alert {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 13px 16px;
            margin-bottom: 18px;
            border: 1px solid transparent;
            border-radius: 8px;
            font-size: 13px;
        }

        .sm-category-alert.is-success {
            background: #edf8f1;
            border-color: #ccebd7;
            color: #187344;
        }

        .sm-category-alert.is-error {
            background: #fff1f0;
            border-color: #f4d0cc;
            color: #b42318;
        }

        .sm-category-alert-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            flex: 0 0 22px;
            border-radius: 50%;
            background: rgba(0, 0, 0, .06);
            font-weight: 750;
        }

        /* =========================================
           STATISTICS CARDS
        ========================================= */

        .sm-category-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            width: 100%;
            margin-bottom: 24px;
        }

        .sm-category-stat {
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-width: 0;
            min-height: 135px;
            padding: 20px 22px;
            border: 1px solid var(--sm-border, #dde4ec);
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 2px 7px rgba(15, 27, 45, .035);
        }

        .sm-category-stat-top {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }

        .sm-category-stat-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 37px;
            height: 37px;
            flex: 0 0 37px;
            border-radius: 9px;
            background: var(--sm-primary-tint, #e8f0f8);
            color: var(--sm-primary, #043f77);
            font-size: 18px;
            font-weight: 700;
        }

        .sm-category-stat-icon.is-success {
            background: #e8f6ee;
            color: #187344;
        }

        .sm-category-stat-icon.is-neutral {
            background: #f0f2f5;
            color: #596579;
        }

        .sm-category-stat-label {
            color: var(--sm-muted, #5b6b7e);
            font-size: 13px;
            font-weight: 650;
        }

        .sm-category-stat-value {
            margin-top: 13px;
            color: var(--sm-text, #0f1b2d);
            font-size: 29px;
            font-weight: 750;
            line-height: 1.15;
        }

        .sm-category-stat-note {
            margin-top: 6px;
            color: var(--sm-muted, #5b6b7e);
            font-size: 12px;
            line-height: 1.4;
        }

        /* =========================================
           MAIN PANEL
        ========================================= */

        .sm-category-panel {
            width: 100%;
            min-width: 0;
            overflow: hidden;
            border: 1px solid var(--sm-border, #dde4ec);
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(15, 27, 45, .035);
        }

        .sm-category-panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 20px 22px;
            border-bottom: 1px solid var(--sm-border, #dde4ec);
        }

        .sm-category-panel-header h2 {
            margin: 0;
            color: var(--sm-text, #0f1b2d);
            font-size: 16px;
            font-weight: 750;
        }

        .sm-category-panel-header p {
            margin: 5px 0 0;
            color: var(--sm-muted, #5b6b7e);
            font-size: 13px;
        }

        .sm-category-total {
            padding: 6px 11px;
            border-radius: 6px;
            background: var(--sm-primary-tint, #e8f0f8);
            color: var(--sm-primary, #043f77);
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .sm-category-panel-body {
            width: 100%;
            min-width: 0;
            padding: 21px 22px;
        }

        /* =========================================
           SEARCH AND FILTERS
        ========================================= */

        .sm-category-filters {
            display: grid;
            grid-template-columns: minmax(220px, 1fr) 190px auto auto;
            align-items: center;
            gap: 12px;
            width: 100%;
            margin-bottom: 21px;
        }

        .sm-category-search {
            position: relative;
            width: 100%;
            min-width: 0;
        }

        .sm-category-search-icon {
            position: absolute;
            top: 50%;
            left: 13px;
            transform: translateY(-50%);
            color: var(--sm-muted, #5b6b7e);
            font-size: 21px;
            pointer-events: none;
        }

        .sm-category-search input,
        .sm-category-filter-status select {
            display: block;
            width: 100%;
            height: 42px;
            padding: 9px 12px;
            border: 1px solid var(--sm-border, #dde4ec);
            border-radius: 7px;
            background: #fff;
            color: var(--sm-text, #0f1b2d);
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        .sm-category-search input {
            padding-left: 40px;
        }

        .sm-category-search input:focus,
        .sm-category-filter-status select:focus {
            border-color: var(--sm-primary, #043f77);
            box-shadow: 0 0 0 3px rgba(4, 63, 119, .08);
        }

        .sm-category-reset {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 7px;
            color: var(--sm-muted, #5b6b7e);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }

        .sm-category-reset:hover {
            color: var(--sm-primary, #043f77);
        }

        /* =========================================
           CATEGORY TABLE
        ========================================= */

        .sm-category-table-wrap {
            width: 100%;
            min-width: 0;
            overflow-x: auto;
            border: 1px solid var(--sm-border, #dde4ec);
            border-radius: 8px;
        }

        .sm-category-table {
            width: 100%;
            min-width: 1050px;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 13px;
        }

        .sm-category-table th {
            padding: 14px 13px;
            background: #f5f8fb;
            border-bottom: 1px solid var(--sm-border, #dde4ec);
            color: var(--sm-muted, #5b6b7e);
            text-align: left;
            font-size: 11px;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: .04em;
            white-space: nowrap;
        }

        .sm-category-table td {
            padding: 15px 13px;
            border-bottom: 1px solid var(--sm-border, #dde4ec);
            color: var(--sm-text, #0f1b2d);
            vertical-align: middle;
            overflow-wrap: break-word;
        }

        .sm-category-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .sm-category-table tbody tr:hover {
            background: #fafbfd;
        }

        .sm-category-table .col-category {
            width: 19%;
        }

        .sm-category-table .col-description {
            width: 25%;
        }

        .sm-category-table .col-books {
            width: 9%;
        }

        .sm-category-table .col-status {
            width: 12%;
        }

        .sm-category-table .col-created {
            width: 13%;
        }

        .sm-category-table .col-actions {
            width: 22%;
        }

        /* Category name */

        .sm-category-name {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .sm-category-name-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            border-radius: 8px;
            background: var(--sm-primary-tint, #e8f0f8);
            color: var(--sm-primary, #043f77);
            font-size: 13px;
            font-weight: 750;
        }

        .sm-category-name strong {
            display: block;
            color: var(--sm-text, #0f1b2d);
            font-size: 13px;
            font-weight: 700;
        }

        .sm-category-name small {
            display: block;
            margin-top: 4px;
            color: var(--sm-muted, #5b6b7e);
            font-size: 11px;
        }

        .sm-category-description {
            display: block;
            color: var(--sm-muted, #5b6b7e);
            line-height: 1.55;
        }

        .sm-category-book-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            padding: 5px 9px;
            border-radius: 6px;
            background: var(--sm-primary-tint, #e8f0f8);
            color: var(--sm-primary, #043f77);
            font-weight: 700;
        }

        .sm-category-date {
            color: var(--sm-muted, #5b6b7e);
            white-space: nowrap;
        }

        /* =========================================
           STATUS
        ========================================= */

        .sm-category-status {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .sm-category-status > span {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }

        .sm-category-status.is-active {
            background: #e8f6ee;
            color: #187344;
        }

        .sm-category-status.is-inactive {
            background: #f0f2f5;
            color: #596579;
        }

        /* =========================================
           ACTIONS
        ========================================= */

        .sm-category-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }

        .sm-category-actions form {
            display: inline-flex;
            margin: 0;
        }

        .sm-category-action {
            padding: 0;
            border: 0;
            background: transparent;
            color: var(--sm-primary, #043f77);
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
        }

        .sm-category-action:hover {
            text-decoration: underline;
        }

        .sm-category-action.is-danger {
            color: #b42318;
        }

        /* =========================================
           EMPTY STATE
        ========================================= */

        .sm-category-empty {
            padding: 45px 20px;
            text-align: center;
        }

        .sm-category-empty-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            margin: 0 auto 13px;
            border-radius: 12px;
            background: var(--sm-primary-tint, #e8f0f8);
            color: var(--sm-primary, #043f77);
            font-size: 22px;
        }

        .sm-category-empty strong {
            display: block;
            color: var(--sm-text, #0f1b2d);
            font-size: 14px;
        }

        .sm-category-empty p {
            margin: 7px 0 0;
            color: var(--sm-muted, #5b6b7e);
            font-size: 13px;
        }

        .sm-category-empty-link {
            display: inline-block;
            margin-top: 15px;
            color: var(--sm-primary, #043f77);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }

        .sm-category-empty-link:hover {
            text-decoration: underline;
        }

        /* =========================================
           PAGINATION
        ========================================= */

        .sm-category-pagination {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }

        /* =========================================
           RESPONSIVE
        ========================================= */

        @media (max-width: 1000px) {
            .sm-category-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .sm-category-filters {
                grid-template-columns: minmax(0, 1fr) 180px auto;
            }
        }

        @media (max-width: 650px) {
            .sm-category-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .sm-category-heading h1 {
                font-size: 20px;
            }

            .sm-category-stats {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .sm-category-stat {
                min-height: 115px;
            }

            .sm-category-filters {
                grid-template-columns: 1fr;
            }

            .sm-category-panel-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .sm-category-panel-header,
            .sm-category-panel-body {
                padding: 16px;
            }

            .sm-category-pagination {
                justify-content: center;
            }
        }
    </style>
</x-app-layout>

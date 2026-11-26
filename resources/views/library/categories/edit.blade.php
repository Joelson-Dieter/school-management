<x-app-layout>
    <div class="sm-page sm-category-page">
        <div class="sm-wrap">

            {{-- Page Heading --}}
            <div class="sm-category-heading">
                <div>
                    <h1>Edit Book Category</h1>
                    <p>Update the details for {{ $bookCategory->name }}.</p>
                </div>

                <a href="{{ route('library.categories.index') }}"
                   class="sm-category-cancel">
                    <span aria-hidden="true">&larr;</span>
                    Back to Categories
                </a>
            </div>

            {{-- Validation Errors --}}
            @if ($errors->any())
                <div class="sm-category-alert">
                    <strong>Please correct the following errors:</strong>

                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Category Form --}}
            <section class="sm-panel sm-category-form-panel">

                <div class="sm-panel-head">
                    <div>
                        <h2>Category Information</h2>
                        <p>
                            Update the category name, description and availability.
                        </p>
                    </div>

                    <span class="sm-category-reference">
                        Category #{{ $bookCategory->id }}
                    </span>
                </div>

                <div class="sm-panel-body">

                    <form method="POST"
                          action="{{ route('library.categories.update', $bookCategory) }}">
                        @csrf
                        @method('PUT')

                        @include('library.categories._form')

                    </form>

                </div>
            </section>

        </div>
    </div>

    <style>
        .sm-category-page {
            width: 100%;
            min-width: 0;
        }

        .sm-category-page .sm-wrap {
            width: 100%;
            max-width: 1440px;
            min-width: 0;
            margin: 0 auto;
        }

        .sm-category-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 24px;
        }

        .sm-category-heading h1 {
            margin: 0;
            color: #073155;
            font-size: 24px;
            font-weight: 700;
            line-height: 1.3;
        }

        .sm-category-heading p {
            margin: 6px 0 0;
            color: #64748b;
            font-size: 14px;
            line-height: 1.5;
        }

        .sm-category-cancel {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 40px;
            padding: 9px 15px;
            border: 1px solid #dbe3eb;
            border-radius: 7px;
            background: #fff;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: background .2s ease, border-color .2s ease;
        }

        .sm-category-cancel:hover {
            background: #f8fafc;
            border-color: #b8c6d5;
        }

        .sm-category-alert {
            margin-bottom: 20px;
            padding: 14px 16px;
            border: 1px solid #fecaca;
            border-radius: 8px;
            background: #fef2f2;
            color: #991b1b;
            font-size: 13px;
        }

        .sm-category-alert strong {
            display: block;
            margin-bottom: 6px;
            font-weight: 700;
        }

        .sm-category-alert ul {
            margin: 0;
            padding-left: 20px;
        }

        .sm-category-alert li {
            margin-top: 3px;
        }

        .sm-category-form-panel {
            width: 100%;
            overflow: hidden;
        }

        .sm-category-form-panel .sm-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .sm-category-form-panel .sm-panel-head h2 {
            margin: 0;
            color: #172b3a;
            font-size: 16px;
            font-weight: 700;
        }

        .sm-category-form-panel .sm-panel-head p {
            margin: 5px 0 0;
            color: #64748b;
            font-size: 13px;
            line-height: 1.5;
        }

        .sm-category-reference {
            display: inline-flex;
            align-items: center;
            padding: 6px 10px;
            border: 1px solid #dbe5ee;
            border-radius: 6px;
            background: #f8fafc;
            color: #475569;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .sm-category-form-panel .sm-panel-body {
            padding: 22px;
        }

        @media (max-width: 640px) {
            .sm-category-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .sm-category-heading h1 {
                font-size: 21px;
            }

            .sm-category-form-panel .sm-panel-head {
                align-items: flex-start;
                flex-direction: column;
            }

            .sm-category-form-panel .sm-panel-body {
                padding: 16px;
            }

            .sm-category-cancel {
                width: 100%;
            }
        }
    </style>
</x-app-layout>

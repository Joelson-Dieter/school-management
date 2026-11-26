<x-app-layout>
    <div class="sm-page sm-book-page">
        <div class="sm-wrap">

            {{-- Page Heading --}}
            <div class="sm-book-heading">
                <div>
                    <h1>Edit Book</h1>
                    <p>Update the catalogue details for {{ $book->title }}.</p>
                </div>

                <a href="{{ route('library.books.index') }}"
                   class="sm-book-cancel">
                    <span aria-hidden="true">&larr;</span>
                    Back to Books
                </a>
            </div>

            {{-- Validation Errors --}}
            @if ($errors->any())
                <div class="sm-book-form-alert">
                    <strong>Please correct the following errors:</strong>

                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Book Form --}}
            <section class="sm-panel sm-book-form-panel">

                <div class="sm-panel-head">
                    <div>
                        <h2>Book Information</h2>
                        <p>Update the book's catalogue and publication details.</p>
                    </div>

                    <span class="sm-book-reference">
                        Book #{{ $book->id }}
                    </span>
                </div>

                <div class="sm-panel-body">
                    <form method="POST"
                          action="{{ route('library.books.update', $book) }}"
                          enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        @include('library.books._form')

                    </form>
                </div>

            </section>

        </div>
    </div>

    @include('library.books._form_styles')
</x-app-layout>

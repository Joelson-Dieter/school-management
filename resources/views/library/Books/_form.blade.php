@php
    $editing = isset($book);
@endphp

<div class="sm-book-form-grid">

    {{-- Title --}}
    <div class="sm-book-field sm-book-field-full">
        <label for="title">Book Title <span>*</span></label>
        <input
            type="text"
            id="title"
            name="title"
            value="{{ old('title', $book->title ?? '') }}"
            placeholder="Enter the book title"
            maxlength="255"
            required
        >
        @error('title')
            <small class="sm-book-field-error">{{ $message }}</small>
        @enderror
    </div>

    {{-- Category --}}
    <div class="sm-book-field">
        <label for="book_category_id">Book Category</label>
        <select id="book_category_id" name="book_category_id">
            <option value="">Select Category</option>

            @foreach ($categories as $category)
                <option
                    value="{{ $category->id }}"
                    @selected(
                        (string) old(
                            'book_category_id',
                            $book->book_category_id ?? ''
                        ) === (string) $category->id
                    )
                >
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        @error('book_category_id')
            <small class="sm-book-field-error">{{ $message }}</small>
        @enderror

        @if ($categories->isEmpty())
            <small class="sm-book-field-hint">
                No categories found. You can add categories from Book Categories.
            </small>
        @endif
    </div>

    {{-- Author --}}
    <div class="sm-book-field">
        <label for="author">Author <span>*</span></label>
        <input
            type="text"
            id="author"
            name="author"
            value="{{ old('author', $book->author ?? '') }}"
            placeholder="Enter author name"
            maxlength="255"
            required
        >
        @error('author')
            <small class="sm-book-field-error">{{ $message }}</small>
        @enderror
    </div>

    {{-- ISBN --}}
    <div class="sm-book-field">
        <label for="isbn">ISBN</label>
        <input
            type="text"
            id="isbn"
            name="isbn"
            value="{{ old('isbn', $book->isbn ?? '') }}"
            placeholder="Enter ISBN"
            maxlength="30"
        >
        @error('isbn')
            <small class="sm-book-field-error">{{ $message }}</small>
        @enderror
    </div>

    {{-- Publisher --}}
    <div class="sm-book-field">
        <label for="publisher">Publisher</label>
        <input
            type="text"
            id="publisher"
            name="publisher"
            value="{{ old('publisher', $book->publisher ?? '') }}"
            placeholder="Enter publisher"
            maxlength="255"
        >
        @error('publisher')
            <small class="sm-book-field-error">{{ $message }}</small>
        @enderror
    </div>

    {{-- Edition --}}
    <div class="sm-book-field">
        <label for="edition">Edition</label>
        <input
            type="text"
            id="edition"
            name="edition"
            value="{{ old('edition', $book->edition ?? '') }}"
            placeholder="e.g. Third Edition"
            maxlength="50"
        >
        @error('edition')
            <small class="sm-book-field-error">{{ $message }}</small>
        @enderror
    </div>

    {{-- Publication Year --}}
    <div class="sm-book-field">
        <label for="publication_year">Publication Year</label>
        <input
            type="number"
            id="publication_year"
            name="publication_year"
            value="{{ old('publication_year', $book->publication_year ?? '') }}"
            placeholder="e.g. 2024"
            min="1000"
            max="{{ date('Y') }}"
        >
        @error('publication_year')
            <small class="sm-book-field-error">{{ $message }}</small>
        @enderror
    </div>

    {{-- Language --}}
    <div class="sm-book-field">
        <label for="language">Language <span>*</span></label>
        <input
            type="text"
            id="language"
            name="language"
            value="{{ old('language', $book->language ?? 'English') }}"
            placeholder="e.g. English"
            maxlength="50"
            required
        >
        @error('language')
            <small class="sm-book-field-error">{{ $message }}</small>
        @enderror
    </div>

    {{-- Description --}}
    <div class="sm-book-field sm-book-field-full">
        <label for="description">Description</label>
        <textarea
            id="description"
            name="description"
            rows="4"
            maxlength="10000"
            placeholder="Enter a brief description of the book..."
        >{{ old('description', $book->description ?? '') }}</textarea>

        @error('description')
            <small class="sm-book-field-error">{{ $message }}</small>
        @enderror
    </div>

    {{-- Cover Image --}}
    <div class="sm-book-field sm-book-field-full">
        <label for="cover_image">Book Cover Image</label>

        <div class="sm-book-upload-area">
            <div class="sm-book-current-cover">
                @if ($editing && $book->cover_image)
                    <img
                        src="{{ asset('storage/' . $book->cover_image) }}"
                        alt="{{ $book->title }}"
                    >
                @else
                    <span>No cover selected</span>
                @endif
            </div>

            <div class="sm-book-upload-details">
                <input
                    type="file"
                    id="cover_image"
                    name="cover_image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >

                <small>
                    Accepted formats: JPG, JPEG, PNG and WEBP. Maximum size: 2MB.
                    @if ($editing && $book->cover_image)
                        Upload a new image only if you want to replace the current cover.
                    @endif
                </small>
            </div>
        </div>

        @error('cover_image')
            <small class="sm-book-field-error">{{ $message }}</small>
        @enderror
    </div>

    {{-- Active Status --}}
    <div class="sm-book-field sm-book-field-full">
        <div class="sm-book-active-box">
            <div>
                <strong>Book Status</strong>
                <small>Determine whether this title is active in the library catalogue.</small>
            </div>

            <label class="sm-book-switch">
                <input
                    type="hidden"
                    name="is_active"
                    value="0"
                >

                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked(
                        (bool) old(
                            'is_active',
                            $book->is_active ?? true
                        )
                    )
                >

                <span>Active</span>
            </label>
        </div>

        @error('is_active')
            <small class="sm-book-field-error">{{ $message }}</small>
        @enderror
    </div>

</div>

{{-- Form Actions --}}
<div class="sm-book-form-actions">
    <a href="{{ route('library.books.index') }}"
       class="sm-book-form-cancel">
        Cancel
    </a>

    <button type="submit" class="sm-book-form-submit">
        {{ $editing ? 'Update Book' : 'Save Book' }}
    </button>
</div>

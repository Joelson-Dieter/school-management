@php
    $editing = isset($bookCopy);

    $selectedBook = old('book_id', $bookCopy->book_id ?? '');
    $selectedCondition = old('condition', $bookCopy->condition ?? 'good');
    $selectedStatus = old('status', $bookCopy->status ?? 'available');
@endphp

<div class="sm-copy-form">
    <div class="sm-copy-grid">

        <div class="sm-copy-field full">
            <label for="book_id">Book <span>*</span></label>

            <select name="book_id" id="book_id" required>
                <option value="">Select a book</option>

                @foreach($books as $book)
                    <option value="{{ $book->id }}"
                        @selected((string) $selectedBook === (string) $book->id)>
                        {{ $book->title }}
                        @if($book->author)
                            — {{ $book->author }}
                        @endif
                    </option>
                @endforeach
            </select>

            @error('book_id')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="sm-copy-field">
            <label for="accession_number">Accession Number <span>*</span></label>

            <input
                type="text"
                name="accession_number"
                id="accession_number"
                value="{{ old('accession_number', $bookCopy->accession_number ?? '') }}"
                maxlength="50"
                placeholder="e.g. LIB-0001"
                required
            >

            @error('accession_number')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="sm-copy-field">
            <label for="barcode">Barcode</label>

            <input
                type="text"
                name="barcode"
                id="barcode"
                value="{{ old('barcode', $bookCopy->barcode ?? '') }}"
                maxlength="100"
                placeholder="Enter barcode if available"
            >

            @error('barcode')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="sm-copy-field">
            <label for="condition">Physical Condition <span>*</span></label>

            <select name="condition" id="condition" required>
                <option value="new" @selected($selectedCondition === 'new')>New</option>
                <option value="good" @selected($selectedCondition === 'good')>Good</option>
                <option value="fair" @selected($selectedCondition === 'fair')>Fair</option>
                <option value="poor" @selected($selectedCondition === 'poor')>Poor</option>
                <option value="damaged" @selected($selectedCondition === 'damaged')>Damaged</option>
            </select>

            @error('condition')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="sm-copy-field">
            <label for="status">Copy Status <span>*</span></label>

            <select name="status" id="status" required>
                <option value="available" @selected($selectedStatus === 'available')>Available</option>
                <option value="borrowed" @selected($selectedStatus === 'borrowed')>Borrowed</option>
                <option value="lost" @selected($selectedStatus === 'lost')>Lost</option>
                <option value="damaged" @selected($selectedStatus === 'damaged')>Damaged</option>
                <option value="withdrawn" @selected($selectedStatus === 'withdrawn')>Withdrawn</option>
            </select>

            @error('status')
                <span class="field-error">{{ $message }}</span>
            @enderror

            <span class="sm-copy-help">
                Loan processing should normally manage the borrowed status.
            </span>
        </div>

        <div class="sm-copy-field">
            <label for="purchase_date">Purchase Date</label>

            <input
                type="date"
                name="purchase_date"
                id="purchase_date"
                value="{{ old('purchase_date', isset($bookCopy) && $bookCopy->purchase_date ? $bookCopy->purchase_date->format('Y-m-d') : '') }}"
            >

            @error('purchase_date')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="sm-copy-field">
            <label for="purchase_price">Purchase Price (KSh)</label>

            <input
                type="number"
                name="purchase_price"
                id="purchase_price"
                value="{{ old('purchase_price', $bookCopy->purchase_price ?? '') }}"
                min="0"
                step="0.01"
                placeholder="0.00"
            >

            @error('purchase_price')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="sm-copy-field full">
            <label for="notes">Notes</label>

            <textarea
                name="notes"
                id="notes"
                rows="4"
                placeholder="Additional information about this copy..."
            >{{ old('notes', $bookCopy->notes ?? '') }}</textarea>

            @error('notes')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

    </div>

    <div class="sm-copy-form-actions">
        <a href="{{ route('library.book-copies.index') }}" class="sm-copy-btn sm-copy-btn-light">
            Cancel
        </a>

        <button type="submit" class="sm-copy-btn sm-copy-btn-primary">
            <i class="fas fa-save"></i>
            {{ $editing ? 'Update Copy' : 'Register Copy' }}
        </button>
    </div>
</div>
@php
    $editing = isset($bookCategory);
@endphp

<div class="sm-category-form-grid">

    <div class="sm-category-field">
        <label for="name">Category Name <span>*</span></label>

        <input
            type="text"
            id="name"
            name="name"
            value="{{ old('name', $bookCategory->name ?? '') }}"
            placeholder="e.g. Mathematics"
            maxlength="100"
            required
            autofocus
        >

        @error('name')
            <small class="sm-category-error">{{ $message }}</small>
        @enderror
    </div>

    <div class="sm-category-field">
        <label for="description">Description</label>

        <textarea
            id="description"
            name="description"
            rows="4"
            maxlength="2000"
            placeholder="Briefly describe the books that belong to this category..."
        >{{ old('description', $bookCategory->description ?? '') }}</textarea>

        @error('description')
            <small class="sm-category-error">{{ $message }}</small>
        @enderror
    </div>

    <div class="sm-category-field">
        <label>Category Status</label>

        <input
            type="hidden"
            name="is_active"
            value="0"
        >

        <label class="sm-category-checkbox">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $bookCategory->is_active ?? true))
            >

            <span>Active category</span>
        </label>

        <small class="sm-category-help">
            Active categories can be selected when registering books.
            Deactivated categories remain in the system.
        </small>

        @error('is_active')
            <small class="sm-category-error">{{ $message }}</small>
        @enderror
    </div>

</div>

<div class="sm-category-form-actions">
    <a href="{{ route('library.categories.index') }}" class="sm-category-cancel">
        Cancel
    </a>

    <button type="submit" class="sm-category-btn">
        {{ $editing ? 'Update Category' : 'Save Category' }}
    </button>
</div>

<style>
    .sm-category-form-grid {
        display: grid;
        gap: 20px;
        max-width: 720px;
    }

    .sm-category-field label:not(.sm-category-checkbox) {
        display: block;
        margin-bottom: 7px;
        color: var(--sm-text, #0f1b2d);
        font-size: 13px;
        font-weight: 650;
    }

    .sm-category-field label span {
        color: #b42318;
    }

    .sm-category-field input[type="text"],
    .sm-category-field textarea {
        display: block;
        width: 100%;
        padding: 10px 12px;
        border: 1px solid var(--sm-border, #dde4ec);
        border-radius: 7px;
        background: #fff;
        color: var(--sm-text, #0f1b2d);
        font-size: 14px;
    }

    .sm-category-field input:focus,
    .sm-category-field textarea:focus {
        outline: none;
        border-color: var(--sm-primary, #043f77);
        box-shadow: 0 0 0 3px rgba(4, 63, 119, .08);
    }

    .sm-category-field textarea {
        resize: vertical;
        min-height: 100px;
    }

    .sm-category-checkbox {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        color: var(--sm-text, #0f1b2d);
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .sm-category-checkbox input {
        width: 16px;
        height: 16px;
        accent-color: var(--sm-primary, #043f77);
    }

    .sm-category-help {
        display: block;
        margin-top: 7px;
        color: var(--sm-muted, #5b6b7e);
        font-size: 12px;
        line-height: 1.5;
    }

    .sm-category-error {
        display: block;
        margin-top: 6px;
        color: #b42318;
        font-size: 12px;
    }

    .sm-category-form-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        margin-top: 25px;
        padding-top: 18px;
        border-top: 1px solid var(--sm-border, #dde4ec);
    }

    .sm-category-cancel {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 38px;
        padding: 8px 14px;
        border: 1px solid var(--sm-border, #dde4ec);
        border-radius: 7px;
        color: var(--sm-text, #0f1b2d);
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }
</style>

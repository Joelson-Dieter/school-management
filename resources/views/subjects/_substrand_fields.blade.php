@php $s = $sub ?? null; @endphp

<div class="sm-grid-2">
    <div class="sm-field">
        <label class="sm-label">Code</label>
        <input type="text" name="code" value="{{ $s?->code }}" placeholder="e.g. 1.1" class="sm-input">
    </div>

    <div class="sm-field">
        <label class="sm-label">Suggested lessons</label>
        <input type="number" name="suggested_lessons" min="0" max="200"
               value="{{ $s?->suggested_lessons ?? 0 }}" class="sm-input">
    </div>

    <div class="sm-field sm-field-full">
        <label class="sm-label">Sub-strand name <span>*</span></label>
        <input type="text" name="name" value="{{ $s?->name }}" required
               placeholder="e.g. Addition of whole numbers" class="sm-input">
    </div>

    <div class="sm-field sm-field-full">
        <label class="sm-label">Specific learning outcomes</label>
        <textarea name="learning_outcomes" rows="4"
                  placeholder="One outcome per line" class="sm-input">{{ $s?->learning_outcomes }}</textarea>
    </div>

    <div class="sm-field sm-field-full">
        <label class="sm-label">Key inquiry questions</label>
        <textarea name="key_inquiry_questions" rows="2"
                  placeholder="One question per line" class="sm-input">{{ $s?->key_inquiry_questions }}</textarea>
    </div>

    <div class="sm-field sm-field-full">
        <label class="sm-label">Suggested learning experiences</label>
        <textarea name="learning_experiences" rows="4"
                  placeholder="Activities learners will do" class="sm-input">{{ $s?->learning_experiences }}</textarea>
    </div>
</div>
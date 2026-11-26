<div class="sm-form-grid">

    <div class="sm-section-title first">Learning Area</div>

    <div class="sm-field sm-field-half">
        <label for="name" class="sm-label">Learning area name <span>*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $subject->name) }}"
               placeholder="e.g. Integrated Science" required
               class="sm-input @error('name') sm-input-error @enderror">
        @error('name') <p class="sm-error">{{ $message }}</p> @enderror
    </div>

    <div class="sm-field">
        <label for="code" class="sm-label">Code <span>*</span></label>
        <input type="text" id="code" name="code" value="{{ old('code', $subject->code) }}"
               placeholder="e.g. INS-JS" required
               class="sm-input @error('code') sm-input-error @enderror">
        @error('code')
            <p class="sm-error">{{ $message }}</p>
        @else
            <p class="sm-hint">Unique, e.g. subject plus level.</p>
        @enderror
    </div>

    <div class="sm-field">
        <label for="level" class="sm-label">CBC level <span>*</span></label>
        <select id="level" name="level" required
                class="sm-input @error('level') sm-input-error @enderror">
            @foreach (\App\Support\Cbc::LEVELS as $value => $label)
                <option value="{{ $value }}" @selected(old('level', $subject->level) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('level') <p class="sm-error">{{ $message }}</p> @enderror
    </div>

    <div class="sm-field" id="pathwayField">
        <label for="pathway" class="sm-label">Senior School pathway</label>
        <select id="pathway" name="pathway" class="sm-input @error('pathway') sm-input-error @enderror">
            <option value="">All pathways (common)</option>
            @foreach (\App\Support\Cbc::PATHWAYS as $value => $label)
                <option value="{{ $value }}" @selected(old('pathway', $subject->pathway) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('pathway') <p class="sm-error">{{ $message }}</p> @enderror
    </div>

    <div class="sm-field">
        <label for="lessons_per_week" class="sm-label">Lessons per week <span>*</span></label>
        <input type="number" id="lessons_per_week" name="lessons_per_week" min="1" max="15" required
               value="{{ old('lessons_per_week', $subject->lessons_per_week) }}"
               class="sm-input @error('lessons_per_week') sm-input-error @enderror">
        @error('lessons_per_week') <p class="sm-error">{{ $message }}</p> @enderror
    </div>

    <div class="sm-field sm-field-wide">
        <label for="description" class="sm-label">Description</label>
        <textarea id="description" name="description" rows="3"
                  placeholder="Short essence statement for this learning area"
                  class="sm-input @error('description') sm-input-error @enderror">{{ old('description', $subject->description) }}</textarea>
        @error('description') <p class="sm-error">{{ $message }}</p> @enderror
    </div>

    <div class="sm-field sm-field-wide">
        <label class="sm-check">
            <input type="checkbox" name="is_core" value="1"
                   @checked($errors->any() ? old('is_core') : $subject->is_core)>
            Core learning area (compulsory for all learners at this level)
        </label>
    </div>

</div>

<script>
    (function () {
        var level = document.getElementById('level');
        var field = document.getElementById('pathwayField');
        function sync() { field.style.display = level.value === 'senior' ? '' : 'none'; }
        level.addEventListener('change', sync);
        sync();
    })();
</script>
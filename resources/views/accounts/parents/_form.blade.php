<div class="sm-form-grid">

    <div class="sm-section-title first">Login Account</div>

    <div class="sm-field">
        <label for="name" class="sm-label">Full name <span>*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $guardian->name) }}" required
               placeholder="e.g. Fatuma Hassan" class="sm-input @error('name') sm-input-error @enderror">
        @error('name') <p class="sm-error">{{ $message }}</p> @enderror
    </div>

    <div class="sm-field">
        <label for="email" class="sm-label">Email address <span>*</span></label>
        <input type="email" id="email" name="email" value="{{ old('email', $guardian->email) }}" required
               placeholder="parent@example.com" class="sm-input @error('email') sm-input-error @enderror">
        @error('email') <p class="sm-error">{{ $message }}</p> @enderror
    </div>

    <div class="sm-field">
        <label for="password" class="sm-label">Password @unless ($guardian->exists) <span>*</span> @endunless</label>
        <input type="text" id="password" name="password" autocomplete="off" minlength="8"
               {{ $guardian->exists ? '' : 'required' }}
               placeholder="{{ $guardian->exists ? 'Leave blank to keep current' : 'At least 8 characters' }}"
               class="sm-input @error('password') sm-input-error @enderror">
        @error('password')
            <p class="sm-error">{{ $message }}</p>
        @else
            <p class="sm-hint">Shown as plain text so you can share it with the parent.
                <a href="#" id="genPassword" style="color: var(--sm-primary); font-weight: 600;">Generate one</a>
            </p>
        @enderror
    </div>
    <div class="sm-section-title">Contact and Notifications</div>

    <div class="sm-field">
        <label for="phone" class="sm-label">Mobile number</label>
        <input type="tel" id="phone" name="phone" value="{{ old('phone', $guardian->phone) }}"
               placeholder="e.g. 0712 345 678" class="sm-input @error('phone') sm-input-error @enderror">
        @error('phone')
            <p class="sm-error">{{ $message }}</p>
        @else
            <p class="sm-hint">SMS goes here. If empty, the guardian number on the learner's record is used.</p>
        @enderror
    </div>

    <div class="sm-field">
        <span class="sm-label">Send SMS</span>
        <label class="sm-check" style="height: 44px;">
            <input type="checkbox" name="notify_sms" value="1"
                   @checked($errors->any() ? old('notify_sms') : ($guardian->exists ? ($guardian->notify_sms ?? true) : true))>
            Receipts, reminders and absence alerts
        </label>
    </div>

    <div class="sm-field">
        <span class="sm-label">Send email</span>
        <label class="sm-check" style="height: 44px;">
            <input type="checkbox" name="notify_email" value="1"
                   @checked($errors->any() ? old('notify_email') : ($guardian->exists ? ($guardian->notify_email ?? true) : true))>
            Same messages by email
        </label>
    </div>
    <div class="sm-section-title">Learners</div>

    <div class="sm-field">
        <label for="relationship" class="sm-label">Relationship <span>*</span></label>
        <select id="relationship" name="relationship" required class="sm-input @error('relationship') sm-input-error @enderror">
            @foreach ($relationships as $value => $label)
                <option value="{{ $value }}" @selected(old('relationship', $relationship) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('relationship') <p class="sm-error">{{ $message }}</p> @enderror
    </div>

    <div class="sm-field sm-field-wide">
        <label class="sm-label">Link to learners <span>*</span></label>

        <div class="sm-picker">
            <div class="sm-picker-bar">
                <input type="text" id="pickFilter" class="sm-input" autocomplete="off"
                       placeholder="Search by learner, admission no, class, guardian name or phone...">
                <button type="button" id="pickAll" class="sm-btn sm-btn-sm sm-btn-outline">Tick all shown</button>
                <button type="button" id="pickNone" class="sm-btn sm-btn-sm sm-btn-outline">Clear</button>
            </div>

            <div class="sm-picker-list">
                @foreach ($students as $s)
                    @php
                        $haystack = strtolower(implode(' ', [
                            $s->full_name, $s->admission_no, $s->section?->schoolClass?->name, $s->section?->name,
                            $s->guardian_name, $s->guardian_phone,
                        ]));
                    @endphp
                    <label class="sm-picker-item" data-search="{{ $haystack }}">
                        <input type="checkbox" name="student_ids[]" value="{{ $s->id }}"
                               @checked(in_array($s->id, array_map('intval', (array) old('student_ids', $selected))))>
                        <div>
                            <strong>{{ $s->full_name }}</strong>
                            <span>
                                {{ $s->admission_no }} &middot; {{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}
                                &middot; Guardian on file: {{ $s->guardian_name }} ({{ $s->guardian_phone }})
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>

        @error('student_ids') <p class="sm-error">{{ $message }}</p> @enderror
        <p class="sm-hint"><strong id="pickCount">0</strong> selected. Tip: search the guardian's phone number to find all their children at once, then click Tick all shown.</p>
    </div>

</div>

<script>
    (function () {
        var filter = document.getElementById('pickFilter');
        var items = document.querySelectorAll('.sm-picker-item');
        var count = document.getElementById('pickCount');

        function tally() {
            count.textContent = document.querySelectorAll('.sm-picker-item input:checked').length;
        }

        filter.addEventListener('input', function () {
            var q = filter.value.trim().toLowerCase();
            items.forEach(function (item) {
                item.style.display = !q || item.dataset.search.indexOf(q) !== -1 ? '' : 'none';
            });
        });

        document.getElementById('pickAll').addEventListener('click', function () {
            items.forEach(function (item) {
                if (item.style.display !== 'none') item.querySelector('input').checked = true;
            });
            tally();
        });

        document.getElementById('pickNone').addEventListener('click', function () {
            items.forEach(function (item) { item.querySelector('input').checked = false; });
            tally();
        });

        items.forEach(function (item) { item.querySelector('input').addEventListener('change', tally); });

        var gen = document.getElementById('genPassword');
        if (gen) {
            gen.addEventListener('click', function (e) {
                e.preventDefault();
                var chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
                var out = '';
                for (var i = 0; i < 10; i++) out += chars.charAt(Math.floor(Math.random() * chars.length));
                document.getElementById('password').value = out;
            });
        }

        tally();
    })();
</script>
@php
    use App\Support\Notify\Announcer;

    $editing   = $announcement->exists;
    $type      = old('audience_type', $announcement->audience_type ?? ($ctx['full'] ? 'all' : 'sections'));
    $classIds  = array_map('intval', (array) old('class_ids', $announcement->audience_type === 'grades' ? ($announcement->audience_ids ?? []) : []));
    $sectionIds = array_map('intval', (array) old('section_ids', $announcement->audience_type === 'sections' ? ($announcement->audience_ids ?? []) : ($ctx['full'] ? [] : $ctx['sections']->pluck('id')->all())));
    $channels  = (array) old('channels', $announcement->channels ?? ['sms', 'portal']);
    $when      = old('when', $announcement->send_at && $announcement->send_at->isFuture() ? 'later' : 'now');
    $school    = config('notify.school_name');
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $editing ? 'Edit Draft' : 'New Announcement' }}</h1>
                    <p class="sm-subtitle">Write the message and choose who gets it. You will see a preview before anything is sent.</p>
                </div>
                <a href="{{ route('announce.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back
                </a>
            </div>

            @include('fees._alerts')

            @if ($announcement->status === 'returned' && $announcement->review_comment)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div><strong>Returned by {{ $announcement->reviewer?->name ?? 'the reviewer' }}:</strong> {{ $announcement->review_comment }}</div>
                </div>
            @endif

            @if (\App\Support\Notify\AnnouncementReview::needsApproval())
                <div class="sm-note" style="margin: 0 0 22px;">
                    The headteacher checks every announcement from a class teacher before parents see it. You write it and check the preview, then submit it for approval.
                </div>
            @endif

            <form method="POST" action="{{ $editing ? route('announce.update', $announcement) : route('announce.store') }}">
                @csrf
                @if ($editing) @method('PUT') @endif

                {{-- 1. Message --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>1. The Message</h2>
                            <p>Placeholders fill in for each parent</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">

                        <p class="sm-detail-label" style="margin-bottom: 8px;">Quick start</p>
                        <div class="sm-quickfill">
                            <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-sample="early">Early closing</button>
                            <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-sample="pta">PTA meeting</button>
                            <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-sample="closed">School closed</button>
                            <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-sample="trip">School trip</button>
                        </div>

                        <div class="sm-field" style="margin-bottom: 16px;">
                            <label for="title" class="sm-label">Title <span>*</span></label>
                            <input type="text" id="title" name="title" maxlength="150" required
                                   value="{{ old('title', $announcement->title) }}" placeholder="e.g. Early closing on Friday"
                                   class="sm-input @error('title') sm-input-error @enderror">
                            @error('title')
                                <p class="sm-error">{{ $message }}</p>
                            @else
                                <p class="sm-hint">Used as the email subject and the heading on the notice board.</p>
                            @enderror
                        </div>

                        <div class="sm-field">
                            <label for="body" class="sm-label">Message <span>*</span></label>
                            <textarea id="body" name="body" rows="6" maxlength="1000" required
                                      placeholder="Dear {parent}, ..."
                                      class="sm-input @error('body') sm-input-error @enderror">{{ old('body', $announcement->body) }}</textarea>
                            @error('body') <p class="sm-error">{{ $message }}</p> @enderror
                            <div class="sm-counter" id="counter"></div>

                            <div class="sm-vars">
                                @foreach (Announcer::PLACEHOLDERS as $name)
                                    <button type="button" data-insert="{{ '{' . $name . '}' }}">{{ '{' . $name . '}' }}</button>
                                @endforeach
                            </div>
                            <p class="sm-hint" style="margin-top: 8px;">
                                <code class="sm-code">{parent}</code> is the parent's name, <code class="sm-code">{learners}</code> their children's first names in this audience.
                                SMS starts with "{{ $school }}:" automatically. Keep it short: one SMS part is 160 plain characters.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- 2. Audience --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>2. Who Gets It</h2>
                            <p>Parents with children in the audience, one message per parent</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">

                        @if ($ctx['full'])
                            <div class="sm-seg">
                                <label><input type="radio" name="audience_type" value="all" @checked($type === 'all')><span>Whole school</span></label>
                                <label><input type="radio" name="audience_type" value="grades" @checked($type === 'grades')><span>Selected grades</span></label>
                                <label><input type="radio" name="audience_type" value="sections" @checked($type === 'sections')><span>Selected sections</span></label>
                            </div>
                            @error('audience_type') <p class="sm-error" style="margin-top: 8px;">{{ $message }}</p> @enderror

                            <div class="sm-audience-box" data-aud="grades" style="display: none;">
                                <h4>Grades</h4>
                                <div class="sm-class-grid">
                                    @foreach ($ctx['classes'] as $class)
                                        <label class="sm-class-pill">
                                            <input type="checkbox" name="class_ids[]" value="{{ $class->id }}" @checked(in_array($class->id, $classIds, true))>
                                            <span>{{ $class->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="sm-audience-box" data-aud="sections" style="display: none;">
                                <h4>Sections</h4>
                                @foreach ($ctx['classes'] as $class)
                                    @if ($class->sections->isNotEmpty())
                                        <p class="sm-detail-label" style="margin: 12px 0 6px;">{{ $class->name }}</p>
                                        <div class="sm-class-grid">
                                            @foreach ($class->sections as $section)
                                                <label class="sm-class-pill">
                                                    <input type="checkbox" name="section_ids[]" value="{{ $section->id }}" @checked(in_array($section->id, $sectionIds, true))>
                                                    <span>{{ $class->name }} {{ $section->name }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <input type="hidden" name="audience_type" value="sections">
                            @foreach ($ctx['sections'] as $section)
                                <input type="hidden" name="section_ids[]" value="{{ $section->id }}">
                            @endforeach

                            <div class="sm-note" style="margin: 0;">
                                You are the class teacher of
                                <strong>{{ $ctx['sections']->map(fn ($s) => trim(($s->schoolClass?->name ?? '') . ' ' . $s->name))->implode(', ') }}</strong>.
                                Your announcement goes to the parents of that class only.
                            </div>
                        @endif
                    </div>
                </div>

                {{-- 3. Channels --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>3. How It Is Sent</h2>
                            <p>Parents who switched SMS or email off are skipped for that channel</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-chan-grid">
                            @foreach (Announcer::CHANNELS as $key => [$label, $hint])
                                <label class="sm-chan">
                                    <input type="checkbox" name="channels[]" value="{{ $key }}" @checked(in_array($key, $channels, true))>
                                    <div><strong>{{ $label }}</strong><span>{{ $hint }}</span></div>
                                </label>
                            @endforeach
                        </div>
                        @error('channels') <p class="sm-error" style="margin-top: 10px;">{{ $message }}</p> @enderror

                        @if ($ctx['full'])
                            <label class="sm-check" style="margin-top: 18px;">
                                <input type="checkbox" name="urgent" value="1" @checked(old('urgent', $announcement->urgent))>
                                Urgent: send even during quiet hours (for example a school closure at short notice)
                            </label>
                        @endif
                    </div>
                </div>

                {{-- 4. Timing --}}
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>4. When</h2>
                            <p>Messages outside {{ \App\Support\Notify\NotifySettings::get('quiet_to') }} to {{ \App\Support\Notify\NotifySettings::get('quiet_from') }} go out on time; others wait for the morning unless urgent</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-seg">
                            <label><input type="radio" name="when" value="now" @checked($when === 'now')><span>Send when I confirm</span></label>
                            <label><input type="radio" name="when" value="later" @checked($when === 'later')><span>Schedule for later</span></label>
                        </div>

                        <div class="sm-field" id="laterBox" style="display: none; max-width: 320px; margin-top: 14px;">
                            <label for="send_at" class="sm-label">Send on</label>
                            <input type="datetime-local" id="send_at" name="send_at"
                                   value="{{ old('send_at', $announcement->send_at && $announcement->send_at->isFuture() ? $announcement->send_at->format('Y-m-d\TH:i') : '') }}"
                                   class="sm-input @error('send_at') sm-input-error @enderror">
                            @error('send_at') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="sm-form-footer">
                        <a href="{{ route('announce.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                        <button type="submit" class="sm-btn">
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Save and Preview
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>

    <script>
        (function () {
            var school = @json($school);
            var title = document.getElementById('title');
            var body = document.getElementById('body');
            var counter = document.getElementById('counter');

            var samples = {
                early: ['Early closing on [day]', 'Dear {parent}, please note that school will close early on [day] at [time]. Kindly pick up {learners} by then. Thank you.'],
                pta: ['PTA meeting on [date]', 'Dear {parent}, you are invited to the PTA meeting on [date] at [time] in [venue]. Your attendance is important. Thank you.'],
                closed: ['School closed on [date]', 'Dear {parent}, please note that school will be closed on [date] because [reason]. Classes resume on [date]. Thank you.'],
                trip: ['School trip on [date]', 'Dear {parent}, {learners} will go on a school trip to [place] on [date]. Please send KES [amount] and a signed consent by [date]. Thank you.']
            };

            document.querySelectorAll('[data-sample]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var s = samples[btn.dataset.sample];
                    if ((title.value || body.value) && !confirm('Replace what you have written with this draft?')) return;
                    title.value = s[0];
                    body.value = s[1];
                    update();
                });
            });

            document.querySelectorAll('[data-insert]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var a = body.selectionStart, b = body.selectionEnd;
                    body.value = body.value.slice(0, a) + btn.dataset.insert + body.value.slice(b);
                    body.focus();
                    body.selectionStart = body.selectionEnd = a + btn.dataset.insert.length;
                    update();
                });
            });

            function segments(text) {
                var len = text.length;
                if (!len) return 0;
                if (/^[\x00-\x7F]*$/.test(text)) {
                    len += (text.match(/[\^{}\\\[\]~|]/g) || []).length;
                    return len <= 160 ? 1 : Math.ceil(len / 153);
                }
                return len <= 70 ? 1 : Math.ceil(len / 67);
            }

            function update() {
                var text = school + ': ' + body.value;
                var n = segments(text);
                counter.textContent = body.value.length + ' characters. About ' + n + ' SMS ' + (n === 1 ? 'part' : 'parts')
                    + ' (the real text is longer once names are filled in).';
            }

            body.addEventListener('input', update);
            update();

            // Audience boxes
            function audience() {
                var picked = document.querySelector('input[name="audience_type"]:checked');
                var value = picked ? picked.value : null;
                document.querySelectorAll('[data-aud]').forEach(function (box) {
                    box.style.display = box.dataset.aud === value ? '' : 'none';
                });
            }

            document.querySelectorAll('input[name="audience_type"]').forEach(function (r) { r.addEventListener('change', audience); });
            audience();

            // Schedule box
            function timing() {
                var later = document.querySelector('input[name="when"][value="later"]').checked;
                document.getElementById('laterBox').style.display = later ? '' : 'none';
            }

            document.querySelectorAll('input[name="when"]').forEach(function (r) { r.addEventListener('change', timing); });
            timing();
        })();
    </script>
</x-app-layout>
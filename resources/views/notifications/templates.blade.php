<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Message Wording</h1>
                    <p class="sm-subtitle">Edit what parents receive. Use the placeholders so each message is filled in for the learner.</p>
                </div>
            </div>

            @include('notifications._nav')
            @include('fees._alerts')

            @if ($errors->has('templates'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        Nothing was saved:
                        <ul>@foreach ($errors->get('templates') as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                </div>
            @endif

            <div class="sm-note" style="margin: 0 0 22px;">
                <strong>Keep SMS short and private.</strong> One SMS part is 160 characters of plain text (70 if it has special characters).
                Do not put marks, grades or health details in a message. Click a placeholder to insert it where the cursor is.
            </div>

            <form method="POST" action="{{ route('notify.templates.save') }}">
                @csrf
                @method('PUT')

                @foreach (\App\Models\NotificationTemplate::TYPES as $type => $typeLabel)
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>{{ $typeLabel }}</h2>
                                <p>
                                    @switch($type)
                                        @case('payment_receipt') Sent when a payment is recorded. @break
                                        @case('fee_reminder') Sent for overdue or soon-due fee balances. @break
                                        @case('absence_alert') Sent when a learner is marked absent today. @break
                                        @case('support_joined') Sent when a learner's support group starts, or when they are added to one that is running. @break
                                        @case('support_progress') Sent when a support group is completed, if the teacher chooses to. @break
                                        @case('report_ready') Sent when report cards are published, one message per parent, with a link to the portal. @break
                                    @endswitch
                                </p>
                            </div>
                        </div>

                        <div class="sm-panel-body">
                            @foreach (\App\Models\NotificationTemplate::CHANNELS as $channel => $channelLabel)
                                @php
                                    $t = ($templates[$type] ?? collect())->firstWhere('channel', $channel);
                                    $key = "templates.{$type}.{$channel}";
                                @endphp
                                @if ($t)
                                    <div class="sm-tpl">
                                        <div class="sm-tpl-head">
                                            <strong>{{ $channelLabel }}</strong>
                                            <label class="sm-check">
                                                <input type="checkbox" name="templates[{{ $type }}][{{ $channel }}][enabled]" value="1"
                                                       @checked($errors->has('templates') ? old("{$key}.enabled") : $t->enabled)>
                                                Send this message
                                            </label>
                                        </div>

                                        <div class="sm-tpl-body">
                                            @if ($channel === 'email')
                                                <div class="sm-field" style="margin-bottom: 14px;">
                                                    <label class="sm-label">Subject</label>
                                                    <input type="text" name="templates[{{ $type }}][{{ $channel }}][subject]" maxlength="200"
                                                           value="{{ old("{$key}.subject", $t->subject) }}" class="sm-input">
                                                </div>
                                            @endif

                                            <div class="sm-field">
                                                <label class="sm-label">Message</label>
                                                <textarea name="templates[{{ $type }}][{{ $channel }}][body]" rows="{{ $channel === 'sms' ? 3 : 8 }}" maxlength="1500" required
                                                          data-tpl="{{ $channel }}"
                                                          class="sm-input @error("{$key}.body") sm-input-error @enderror">{{ old("{$key}.body", $t->body) }}</textarea>
                                                @error("{$key}.body") <p class="sm-error">{{ $message }}</p> @enderror
                                                @if ($channel === 'sms')
                                                    <div class="sm-counter" data-counter></div>
                                                @endif

                                                <div class="sm-vars">
                                                    @foreach (\App\Models\NotificationTemplate::PLACEHOLDERS[$type] as $name)
                                                        <button type="button" data-insert="{{ '{' . $name . '}' }}">{{ '{' . $name . '}' }}</button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="sm-panel">
                    <div class="sm-form-footer">
                        <button type="submit" class="sm-btn">
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Save Wording
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>

    <script>
        (function () {
            function segments(text) {
                var len = text.length;
                if (!len) return 0;
                if (/^[\x00-\x7F]*$/.test(text)) {
                    len += (text.match(/[\^{}\\\[\]~|]/g) || []).length;
                    return len <= 160 ? 1 : Math.ceil(len / 153);
                }
                return len <= 70 ? 1 : Math.ceil(len / 67);
            }

            document.querySelectorAll('.sm-tpl').forEach(function (card) {
                var box = card.querySelector('textarea');
                var counter = card.querySelector('[data-counter]');

                function update() {
                    if (!counter) return;
                    var n = segments(box.value);
                    counter.textContent = box.value.length + ' characters in the template, about ' + n + ' SMS ' + (n === 1 ? 'part' : 'parts')
                        + ' before names and amounts are filled in (the real message is longer).';
                }

                box.addEventListener('input', update);
                update();

                card.querySelectorAll('[data-insert]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var start = box.selectionStart, end = box.selectionEnd;
                        box.value = box.value.slice(0, start) + btn.dataset.insert + box.value.slice(end);
                        box.focus();
                        box.selectionStart = box.selectionEnd = start + btn.dataset.insert.length;
                        update();
                    });
                });
            });
        })();
    </script>
</x-app-layout>
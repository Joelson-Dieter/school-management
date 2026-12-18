<x-app-layout>
    @php
        $tick = '<svg fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>';
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Notification Settings</h1>
                    <p class="sm-subtitle">Connect your SMS gateway and email, and choose when messages are sent.</p>
                </div>
            </div>

            @include('notifications._nav')
            @include('fees._alerts')

            <div class="sm-steps-2" style="margin-bottom: 24px;">

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Connection Status</h2>
                            <p>What is set up and what still needs doing</p>
                        </div>
                    </div>

                    <div class="sm-todo {{ $driver === 'africastalking' ? 'is-done' : 'is-bad' }}">
                        <div class="sm-todo-icon">{!! $driver === 'africastalking' ? $tick : '!' !!}</div>
                        <div class="sm-todo-text">
                            <strong>SMS gateway: {{ $driver === 'africastalking' ? "Africa's Talking" : 'test mode (log)' }}</strong>
                            @if ($driver !== 'africastalking')<span>No real SMS is sent. Set SMS_DRIVER=africastalking and your gateway keys in .env.</span>@endif
                        </div>
                    </div>

                    <div class="sm-todo {{ $ready ? 'is-done' : 'is-bad' }}">
                        <div class="sm-todo-icon">{!! $ready ? $tick : '!' !!}</div>
                        <div class="sm-todo-text">
                            <strong>Gateway credentials</strong>
                            @unless ($ready)<span>Set AT_USERNAME and AT_API_KEY in .env.</span>@endunless
                        </div>
                    </div>

                    <div class="sm-todo is-done">
                        <div class="sm-todo-icon">{!! $tick !!}</div>
                        <div class="sm-todo-text">
                            <strong>Sender ID: {{ $sender ?: 'gateway default' }}</strong>
                            <span>An alphanumeric sender ID must be approved by your gateway before production use.</span>
                        </div>
                    </div>

                    <div class="sm-todo {{ in_array($mailer, ['log', 'array'], true) ? 'is-bad' : 'is-done' }}">
                        <div class="sm-todo-icon">{!! in_array($mailer, ['log', 'array'], true) ? '!' : $tick !!}</div>
                        <div class="sm-todo-text">
                            <strong>Email: {{ $mailer }} @if ($mailFrom) from {{ $mailFrom }} @endif</strong>
                            @if (in_array($mailer, ['log', 'array'], true))<span>Emails are only written to the log. Set MAIL_MAILER=smtp and your mail server details in .env.</span>@endif
                        </div>
                    </div>

                    <div class="sm-todo {{ $alive ? 'is-done' : 'is-bad' }}">
                        <div class="sm-todo-icon">{!! $alive ? $tick : '!' !!}</div>
                        <div class="sm-todo-text">
                            <strong>Scheduler {{ $alive ? 'is running' : 'is not running' }}</strong>
                            <span>
                                @if ($beat) Last run {{ $beat->diffForHumans() }}. @else It has never run. @endif
                                @unless ($alive) Held, retried and automatic messages need it. See the notes below. @endunless
                            </span>
                        </div>
                    </div>
                </div>

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Who Can Be Reached</h2>
                            <p>{{ $coverage['learners'] }} active learners</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-dist">
                            <div class="sm-dist-item"><strong>{{ $coverage['sms'] }}</strong><span>By SMS</span></div>
                            <div class="sm-dist-item"><strong>{{ $coverage['email'] }}</strong><span>By email</span></div>
                            <div class="sm-dist-item"><strong>{{ $coverage['none'] }}</strong><span>No contact</span></div>
                        </div>

                        @if ($coverage['none'] > 0)
                            <p class="sm-hint" style="margin-top: 14px;">
                                {{ $coverage['none'] }} learners have no usable phone number or email. Add a guardian number on the learner record, or a mobile number on the parent account.
                            </p>
                        @endif

                        <p class="sm-detail-label" style="margin: 20px 0 6px;">Delivery report address</p>
                        <div class="sm-url">
                            <input type="text" readonly id="dlr" value="{{ $dlrUrl }}" class="sm-input">
                            <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" id="copyDlr">Copy</button>
                        </div>
                        <p class="sm-hint" style="margin-top: 6px;">
                            Paste this into your gateway's delivery-report callback setting so messages change from Sent to Delivered.
                            It must be a public https address.
                            @unless ($tokenOk) <strong>Set SMS_CALLBACK_TOKEN (24+ characters) in .env first.</strong> @endunless
                        </p>
                    </div>
                </div>

            </div>

            <form method="POST" action="{{ route('notify.settings.save') }}" class="sm-panel">
                @csrf
                @method('PUT')

                <div class="sm-panel-head">
                    <div>
                        <h2>When Messages Are Sent</h2>
                        <p>Changes apply immediately</p>
                    </div>
                </div>

                <div class="sm-panel-body">
                    <div class="sm-form-grid">

                        <div class="sm-section-title first">Switches</div>

                        <div class="sm-field">
                            <label class="sm-check"><input type="checkbox" name="receipts" value="1" @checked($settings['receipts'])> Payment receipts</label>
                            <p class="sm-hint">A message the moment a payment is recorded.</p>
                        </div>
                        <div class="sm-field">
                            <label class="sm-check"><input type="checkbox" name="absence_alerts" value="1" @checked($settings['absence_alerts'])> Absence alerts</label>
                            <p class="sm-hint">When a learner is marked absent today.</p>
                        </div>
                        <div class="sm-field">
                            <label class="sm-check"><input type="checkbox" name="fallback_guardian" value="1" @checked($settings['fallback_guardian'])> Use guardian number on file</label>
                            <p class="sm-hint">For learners with no parent login (SMS only).</p>
                        </div>
                        <div class="sm-field">
                            <label class="sm-check"><input type="checkbox" name="support_notices" value="1" @checked($settings['support_notices'] ?? true)> Support group messages</label>
                            <p class="sm-hint">Tell parents when a learner joins a support group, and send a progress note when it finishes. This switch also controls the Extra Support card in the parent portal.</p>
                        </div>
                        <div class="sm-section-title">Absence alerts</div>

                        <div class="sm-field">
                            <label for="absence_after" class="sm-label">Hold alerts until</label>
                            <input type="text" id="absence_after" name="absence_after" value="{{ old('absence_after', $settings['absence_after']) }}"
                                   placeholder="09:00" class="sm-input @error('absence_after') sm-input-error @enderror">
                            @error('absence_after')
                                <p class="sm-error">{{ $message }}</p>
                            @else
                                <p class="sm-hint">Gives teachers time to correct a register. Leave empty to send at once. Needs the scheduler.</p>
                            @enderror
                        </div>

                        <div class="sm-section-title">Quiet hours</div>

                        <div class="sm-field">
                            <label for="quiet_from" class="sm-label">No reminders or alerts from</label>
                            <input type="text" id="quiet_from" name="quiet_from" value="{{ old('quiet_from', $settings['quiet_from']) }}"
                                   placeholder="20:00" class="sm-input @error('quiet_from') sm-input-error @enderror">
                            @error('quiet_from') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm-field">
                            <label for="quiet_to" class="sm-label">until</label>
                            <input type="text" id="quiet_to" name="quiet_to" value="{{ old('quiet_to', $settings['quiet_to']) }}"
                                   placeholder="06:00" class="sm-input @error('quiet_to') sm-input-error @enderror">
                            @error('quiet_to')
                                <p class="sm-error">{{ $message }}</p>
                            @else
                                <p class="sm-hint">Receipts are never held back.</p>
                            @enderror
                        </div>

                        <div class="sm-section-title">Fee reminders</div>

                        <div class="sm-field sm-field-wide">
                            <label class="sm-check"><input type="checkbox" name="auto_reminders" value="1" @checked($settings['auto_reminders'])> Send fee reminders automatically every morning (08:00)</label>
                            <p class="sm-hint">Uses the rules below. You can always send reminders by hand from the Fee Reminders page.</p>
                        </div>

                        <div class="sm-field">
                            <label for="reminder_days_before" class="sm-label">Remind this many days before the due date</label>
                            <input type="number" id="reminder_days_before" name="reminder_days_before" min="0" max="30" required
                                   value="{{ old('reminder_days_before', $settings['reminder_days_before']) }}" class="sm-input">
                            @error('reminder_days_before') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm-field">
                            <label for="reminder_every_days" class="sm-label">Wait at least this many days between reminders</label>
                            <input type="number" id="reminder_every_days" name="reminder_every_days" min="1" max="60" required
                                   value="{{ old('reminder_every_days', $settings['reminder_every_days']) }}" class="sm-input">
                            @error('reminder_every_days') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm-field">
                            <label for="reminder_max" class="sm-label">Most reminders per learner in 60 days</label>
                            <input type="number" id="reminder_max" name="reminder_max" min="1" max="20" required
                                   value="{{ old('reminder_max', $settings['reminder_max']) }}" class="sm-input">
                            @error('reminder_max') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm-field">
                            <label for="reminder_min_balance" class="sm-label">Ignore balances below (KES)</label>
                            <input type="number" id="reminder_min_balance" name="reminder_min_balance" min="0" required
                                   value="{{ old('reminder_min_balance', $settings['reminder_min_balance']) }}" class="sm-input">
                            @error('reminder_min_balance') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                    </div>
                </div>

                <div class="sm-form-footer">
                    <button type="submit" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Save Settings
                    </button>
                </div>
            </form>

            <div class="sm-steps-2" style="margin-bottom: 24px;">

                <form method="POST" action="{{ route('notify.test') }}" class="sm-panel" style="margin-bottom: 0;">
                    @csrf
                    <div class="sm-panel-head">
                        <div>
                            <h2>Send a Test Message</h2>
                            <p>Check the connection before real parents get anything</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-grid-2">
                            <div class="sm-field">
                                <label class="sm-label">Channel</label>
                                <select name="channel" class="sm-input">
                                    <option value="sms" @selected(old('channel') === 'sms')>SMS</option>
                                    <option value="email" @selected(old('channel') === 'email')>Email</option>
                                </select>
                            </div>
                            <div class="sm-field">
                                <label class="sm-label">Send to</label>
                                <input type="text" name="to" value="{{ old('to') }}" required
                                       placeholder="0712 345 678 or you@example.com"
                                       class="sm-input @error('to') sm-input-error @enderror">
                                @error('to') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="sm-form-footer">
                        <button type="submit" class="sm-btn">Send Test</button>
                    </div>
                </form>

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Running the Scheduler</h2>
                            <p>Needed for held, retried and automatic messages</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <p class="sm-hint" style="margin: 0 0 8px;"><strong>While developing:</strong> keep this running in its own terminal.</p>
                        <pre class="sm-pre">php artisan schedule:work</pre>
                        <p class="sm-hint" style="margin: 14px 0 8px;"><strong>On a live server (Linux):</strong> one cron line.</p>
                        <pre class="sm-pre">* * * * * cd /path/to/school-management &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</pre>
                        <p class="sm-hint" style="margin: 14px 0 0;"><strong>On Windows:</strong> a Task Scheduler task that runs <code>php artisan schedule:run</code> every minute.</p>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <script>
        var copy = document.getElementById('copyDlr');
        if (copy) {
            copy.addEventListener('click', function () {
                var input = document.getElementById('dlr');
                input.select();
                navigator.clipboard.writeText(input.value).then(function () {
                    copy.textContent = 'Copied';
                    setTimeout(function () { copy.textContent = 'Copy'; }, 1500);
                });
            });
        }
    </script>
</x-app-layout>
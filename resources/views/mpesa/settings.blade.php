<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">M-Pesa Setup</h1>
                    <p class="sm-subtitle">Connect your Paybill so payments are recorded automatically.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('mpesa.requests') }}" class="sm-btn sm-btn-outline">Payment Prompts</a>
                    <a href="{{ route('mpesa.transactions') }}" class="sm-btn sm-btn-outline">M-Pesa Payments</a>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-hero" style="padding: 22px 28px;">
                <div>
                    <h1 style="font-size: 22px;">{{ $checks['ready'] ? 'Ready to receive payments' : 'Setup not finished' }}</h1>
                    <p>
                        Environment: <strong style="color: #fff;">{{ strtoupper($env) }}</strong>
                        &middot; Paybill: <strong style="color: #fff;">{{ $shortcode ?: 'not set' }}</strong>
                        &middot; Validation: <strong style="color: #fff;">{{ $validate ? 'on' : 'off' }}</strong>
                        &middot; Pay now: <strong style="color: #fff;">{{ $stk['ready'] ? 'ready' : ($stk['on'] ? 'not ready' : 'off') }}</strong>
                    </p>
                </div>
                <span class="sm-badge sm-badge-light" style="margin-top: 0;">
                    {{ collect($checks['items'])->where('ok', true)->count() }} of {{ count($checks['items']) }} checks passed
                </span>
            </div>

            <div class="sm-steps-2" style="margin-bottom: 24px;">

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>1. Checklist</h2>
                            <p>Everything here must pass before you register your addresses</p>
                        </div>
                    </div>

                    @foreach ($checks['items'] as $item)
                        <div class="sm-todo {{ $item['ok'] ? 'is-done' : 'is-bad' }}">
                            <div class="sm-todo-icon">
                                @if ($item['ok'])
                                    <svg fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                @else
                                    !
                                @endif
                            </div>
                            <div class="sm-todo-text">
                                <strong>{{ $item['label'] }}</strong>
                                @unless ($item['ok'])
                                    <span>{{ $item['detail'] }}</span>
                                @endunless
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>2. Your callback addresses</h2>
                            <p>These are what Safaricom calls when a payment is made</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        @foreach (['confirmation' => 'Confirmation address (Paybill payments)', 'validation' => 'Validation address (Paybill payments)', 'express' => 'Prompt result address (Pay now)'] as $key => $label)
                            <div class="sm-field" style="margin-bottom: 14px;">
                                <label class="sm-label">{{ $label }}</label>
                                <div class="sm-url">
                                    <input type="text" readonly value="{{ $urls[$key] }}" class="sm-input" id="url-{{ $key }}">
                                    <button type="button" class="sm-btn sm-btn-sm sm-btn-outline" data-copy="url-{{ $key }}">Copy</button>
                                </div>
                            </div>
                        @endforeach

                        <p class="sm-hint">
                            The secret in the address is your <code class="sm-code">MPESA_CALLBACK_TOKEN</code>. Treat these addresses like a password.
                            Callbacks from {{ $ipCount ? $ipCount . ' allowed IP address' . ($ipCount === 1 ? '' : 'es') : 'any address' }} are accepted.
                            The prompt result address is sent with each prompt, so it is not registered separately.
                        </p>
                    </div>
                </div>

            </div>

            <div class="sm-steps-2" style="margin-bottom: 24px;">

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>3. Connect to Safaricom</h2>
                            <p>Test your keys, then register your addresses</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">

                        <form method="POST" action="{{ route('mpesa.test') }}" style="margin-bottom: 18px;">
                            @csrf
                            <button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Test Connection</button>
                            <p class="sm-hint" style="margin-top: 6px;">Checks that your consumer key and secret are accepted.</p>
                        </form>

                        <form method="POST" action="{{ route('mpesa.register') }}">
                            @csrf

                            @if (! $sandbox)
                                <div class="sm-note" style="margin: 0 0 14px;">
                                    <strong>Production.</strong> In production this is a one-time step. Changing an address later means deleting it in
                                    Safaricom's self-service portal first. Make sure your domain is final.
                                </div>
                                <label class="sm-check" style="margin-bottom: 14px;">
                                    <input type="checkbox" name="confirm" value="1">
                                    I understand and my domain is final
                                </label>
                            @endif

                            <button type="submit" class="sm-btn" style="width: 100%;" @disabled(! $checks['ready'])>Register Addresses with Safaricom</button>
                            <p class="sm-hint" style="margin-top: 6px;">
                                Response type: <strong>{{ $responseType }}</strong>.
                                {{ $responseType === 'Completed' ? 'If your validation address is unreachable, the payment is still accepted.' : 'If your validation address is unreachable, the payment is cancelled.' }}
                            </p>
                        </form>

                    </div>
                </div>

                @if ($sandbox)
                    <div class="sm-panel" style="margin-bottom: 0;">
                        <div class="sm-panel-head">
                            <div>
                                <h2>4. Send a test payment</h2>
                                <p>Sandbox only. Pretends a parent paid your Paybill.</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('mpesa.simulate') }}" class="sm-panel-body">
                            @csrf

                            <div class="sm-field" style="margin-bottom: 14px;">
                                <label class="sm-label">Account number (admission number)</label>
                                <input type="text" name="bill_ref" value="{{ old('bill_ref', $sampleAccount) }}" required maxlength="100" class="sm-input">
                            </div>

                            <div class="sm-grid-2" style="margin-bottom: 16px;">
                                <div class="sm-field">
                                    <label class="sm-label">Amount (KES)</label>
                                    <input type="number" name="amount" min="1" max="150000" value="{{ old('amount', 100) }}" required class="sm-input">
                                </div>
                                <div class="sm-field">
                                    <label class="sm-label">Phone</label>
                                    <input type="text" name="msisdn" value="{{ old('msisdn', '254708374149') }}" required class="sm-input">
                                </div>
                            </div>

                            <button type="submit" class="sm-btn" style="width: 100%;" @disabled(! $checks['ready'])>Send Test Payment</button>
                            <p class="sm-hint" style="margin-top: 6px;">Use a real admission number to see it matched, or a made-up one to see it land in the review inbox.</p>
                        </form>
                    </div>
                @else
                    <div class="sm-panel" style="margin-bottom: 0;">
                        <div class="sm-panel-head">
                            <div>
                                <h2>4. Going live</h2>
                                <p>Production checklist</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            <div class="sm-kv"><span>Last payment received</span><span>{{ $lastPayment ? $lastPayment->trans_time->diffForHumans() : 'None yet' }}</span></div>
                            <p class="sm-hint" style="margin-top: 12px;">
                                Tell parents to pay <strong>Paybill {{ $shortcode }}</strong> with the learner's <strong>admission number</strong> as the account number.
                                Invoices and the parent portal already show this.
                            </p>
                        </div>
                    </div>
                @endif

            </div>

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>5. "Pay now" payment prompts</h2>
                        <p>Parents get the M-Pesa PIN prompt on their phone from the portal</p>
                    </div>
                </div>

                <div class="sm-todo {{ $stk['on'] ? 'is-done' : 'is-bad' }}">
                    <div class="sm-todo-icon">@if ($stk['on'])<svg fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>@else !@endif</div>
                    <div class="sm-todo-text">
                        <strong>Payment prompts are switched on</strong>
                        @unless ($stk['on'])<span>Set MPESA_STK_ENABLED=true in .env.</span>@endunless
                    </div>
                </div>
                <div class="sm-todo {{ $stk['passkey'] ? 'is-done' : 'is-bad' }}">
                    <div class="sm-todo-icon">@if ($stk['passkey'])<svg fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>@else !@endif</div>
                    <div class="sm-todo-text">
                        <strong>Passkey is set</strong>
                        @unless ($stk['passkey'])<span>Set MPESA_PASSKEY. The sandbox passkey is on your Daraja app's M-Pesa Express simulator.</span>@endunless
                    </div>
                </div>
                <div class="sm-todo {{ $stk['ready'] ? 'is-done' : 'is-bad' }}">
                    <div class="sm-todo-icon">@if ($stk['ready'])<svg fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>@else !@endif</div>
                    <div class="sm-todo-text">
                        <strong>Ready to send prompts</strong>
                        <span>Prompt shortcode: {{ $stk['shortcode'] ?: 'not set' }} &middot; smallest payment KES {{ number_format($stk['min']) }}@unless ($stk['ready']) &middot; finish the items above and the checklist in step 1.@endunless</span>
                    </div>
                </div>

                <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);">
                    <p class="sm-hint" style="margin: 0;">
                        In the sandbox, prompts use a different test shortcode from Paybill payments, so set <code class="sm-code">MPESA_STK_SHORTCODE</code>.
                        In production leave it empty, and prompts use your Paybill.
                        To test, log in as a parent with a balance and tap <strong>Pay now</strong> on the fees page.
                    </p>
                </div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Settings File</h2>
                        <p>Keys live in your <code>.env</code> file and are never shown or stored in the database</p>
                    </div>
                </div>
                <div class="sm-panel-body">
<pre class="sm-pre">MPESA_ENABLED=true
MPESA_ENV=sandbox            # or production
MPESA_CONSUMER_KEY=...
MPESA_CONSUMER_SECRET=...
MPESA_SHORTCODE=600984       # your Paybill number
MPESA_RESPONSE_TYPE=Completed
MPESA_VALIDATE=false         # true only after Safaricom enables external validation
MPESA_CALLBACK_TOKEN=...     # 24+ random characters
MPESA_CALLBACK_BASE=         # optional: https://your-tunnel-address while testing locally
MPESA_ALLOWED_IPS=           # optional: comma separated list from Safaricom

MPESA_STK_ENABLED=true       # "Pay now" prompts on the parent portal
MPESA_PASSKEY=...            # sandbox passkey, or the one Safaricom issues at go-live
MPESA_STK_SHORTCODE=174379   # sandbox test shortcode; leave empty in production
MPESA_STK_MIN=10             # smallest payment per prompt (KES)</pre>
                    <p class="sm-hint" style="margin-top: 10px;">After changing <code>.env</code>, run <code>php artisan config:clear</code>.</p>
                </div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Callback Log</h2>
                        <p>The last {{ $logs->count() }} calls received from Safaricom. Use this to troubleshoot.</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 820px;">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Type</th>
                                <th>Result</th>
                                <th>Transaction</th>
                                <th>Detail</th>
                                <th>From</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($logs as $log)
                                @php
                                    $badge = match ($log->outcome) {
                                        'accepted' => 'sm-badge-graduated',
                                        'unmatched', 'rejected' => 'sm-badge-transferred',
                                        'forbidden', 'error' => 'sm-badge-active',
                                        default => 'sm-badge-suspended',
                                    };
                                @endphp
                                <tr>
                                    <td>{{ $log->created_at->format('d M, H:i:s') }}</td>
                                    <td>{{ ucfirst($log->type) }}</td>
                                    <td><span class="sm-badge {{ $badge }}">{{ ucfirst($log->outcome) }}</span></td>
                                    <td>{{ $log->trans_id ?: '-' }}</td>
                                    <td class="sm-meta">{{ $log->detail }}</td>
                                    <td class="sm-meta">{{ $log->ip }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="sm-empty" style="padding: 32px 20px;">
                                            <h3>No calls received yet</h3>
                                            <p>Once Safaricom contacts your addresses, each call is listed here.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <script>
        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.dataset.copy);
                input.select();
                navigator.clipboard.writeText(input.value).then(function () {
                    var old = btn.textContent;
                    btn.textContent = 'Copied';
                    setTimeout(function () { btn.textContent = old; }, 1500);
                });
            });
        });
    </script>
</x-app-layout>
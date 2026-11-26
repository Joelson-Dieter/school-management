<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">M-Pesa Payment</h1>
                    <p class="sm-subtitle">{{ $student->full_name }} &middot; KES {{ number_format($req->amount) }}</p>
                </div>
                <a href="{{ route('portal.fees', $student) }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Fee Statement
                </a>
            </div>

            <div class="sm-panel" style="max-width: 720px; margin-left: auto; margin-right: auto;">
                <div class="sm-state" id="state">
                    <div id="visual"></div>
                    <h2 id="title">{{ $state['title'] }}</h2>
                    <p id="message">{{ $state['message'] }}</p>
                    <div id="extra"></div>
                    <div class="sm-state-actions" id="actions"></div>
                </div>
            </div>

            <p class="sm-meta" style="text-align: center;">
                The request was sent to {{ substr($req->phone, 0, 6) }}&middot;&middot;&middot;&middot;{{ substr($req->phone, -3) }}.
                Do not close this page until it finishes.
            </p>

        </div>
    </div>

    <script>
        (function () {
            var statusUrl = @json(route('portal.pay.status', [$student, $req]));
            var payUrl = @json(route('portal.pay', $student));
            var feesUrl = @json(route('portal.fees', $student));
            var dashUrl = @json(route('dashboard', ['child' => $student->id]));
            var current = @json($state);
            var polls = 0;

            var visual = document.getElementById('visual');
            var title = document.getElementById('title');
            var message = document.getElementById('message');
            var extra = document.getElementById('extra');
            var actions = document.getElementById('actions');

            function esc(s) {
                var d = document.createElement('div');
                d.textContent = s == null ? '' : String(s);
                return d.innerHTML;
            }

            function render(d) {
                title.textContent = d.title;
                message.textContent = d.message;

                if (d.tone === 'wait') {
                    visual.innerHTML = '<div class="sm-spinner"></div>';
                } else if (d.tone === 'ok') {
                    visual.innerHTML = '<div class="sm-state-icon ok">&#10003;</div>';
                } else {
                    visual.innerHTML = '<div class="sm-state-icon bad">!</div>';
                }

                var html = '';
                if (d.status === 'paid') {
                    if (d.receipt) html += '<div class="sm-state-receipt">Receipt ' + esc(d.receipt) + '</div>';
                    if (d.balance) html += '<p style="margin-top: 14px;">Balance remaining: <strong>' + esc(d.balance) + '</strong></p>';
                }
                extra.innerHTML = html;

                if (d.status === 'paid') {
                    actions.innerHTML = '<a class="sm-btn" href="' + feesUrl + '">View Fee Statement</a>'
                        + '<a class="sm-btn sm-btn-outline" href="' + dashUrl + '">Back to Dashboard</a>';
                } else if (d.final) {
                    actions.innerHTML = '<a class="sm-btn" href="' + payUrl + '">Try Again</a>'
                        + '<a class="sm-btn sm-btn-outline" href="' + feesUrl + '">Back to Fees</a>';
                } else {
                    actions.innerHTML = '';
                }
            }

            function tick() {
                fetch(statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        current = d;
                        render(d);
                        if (!d.final && ++polls < 75) setTimeout(tick, 4000);
                    })
                    .catch(function () {
                        if (++polls < 75) setTimeout(tick, 6000);
                    });
            }

            render(current);
            if (!current.final) setTimeout(tick, 3000);
        })();
    </script>
</x-app-layout>
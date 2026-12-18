@php use App\Support\Money; $s = $d['summary']; $latest = $finals->first(); @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">

        <div class="sm-header">
            <div><h1 class="sm-title">Financial Statement: Term {{ $term }}, {{ $year }}</h1>
                <p class="sm-subtitle">{{ \Carbon\Carbon::parse($d['meta']['from'])->format('d M') }} to {{ \Carbon\Carbon::parse($d['meta']['to'])->format('d M Y') }}{{ $d['meta']['interim'] ? ' · interim, to ' . \Carbon\Carbon::parse($d['meta']['as_at'])->format('d M Y') : '' }}
                    @if ($latest) · <span class="sm-badge sm-badge-graduated">Approved, version {{ $latest->version }}</span>@elseif ($draft->requested_at) · <span class="sm-badge sm-badge-transferred">Awaiting approval</span>@else · <span class="sm-badge sm-badge-suspended">Draft</span>@endif</p></div>
            <div class="sm-header-actions">
                <a href="{{ route('statements.index') }}" class="sm-btn sm-btn-outline">All Terms</a>
                <a href="{{ route('statements.draft_pdf', [$year, $term]) }}" target="_blank" class="sm-btn sm-btn-outline">Download Draft PDF</a>
            </div>
        </div>

        @include('finance._nav')
        @include('fees._alerts')

        @unless ($library)
            <div class="sm-alert"><div><strong>The PDF library is not installed.</strong> Run <code>composer require dompdf/dompdf</code> in the project folder, then <code>php artisan statement:check</code>.</div></div>
        @endunless

        @foreach ($d['checks'] as $c)
            <div class="sm-alert" style="{{ $c['level'] === 'info' ? 'opacity: .88;' : '' }}"><div><strong>{{ $c['level'] === 'warn' ? 'Check:' : 'Note:' }}</strong> {{ $c['text'] }}</div></div>
        @endforeach

        <div class="sm-stats">
            <div class="sm-stat"><div><p class="sm-stat-label">Total Income (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($s['income_total'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Paid Out (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($s['paid_out'], false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">{{ $s['net'] >= 0 ? 'Surplus' : 'Deficit' }} (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format(abs($s['net']), false) }}</p></div></div>
            <div class="sm-stat"><div><p class="sm-stat-label">Cash at End (KES)</p><p class="sm-stat-value" style="font-size: 24px;">{{ Money::format($s['closing'], false) }}</p></div></div>
        </div>
        @isset($d['stores'])
            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>Stock, Assets and Repairs</h2><p>Worked out as at {{ \Carbon\Carbon::parse($d['meta']['as_at'])->format('d M Y') }}. Included in the PDF for information.</p></div></div>
                <div class="sm-panel-body">
                    <div class="sm-kv"><span>Stock on hand ({{ $d['stores']['items'] }} items) · <a href="{{ route('stores.index') }}" style="color: var(--sm-primary);">Stores</a></span><span>{{ Money::format($d['stores']['closing']) }}</span></div>
                    <div class="sm-kv"><span>Assets, net book value ({{ number_format($d['assets']['count']) }} items) · <a href="{{ route('assets.report') }}" style="color: var(--sm-primary);">Asset report</a></span><span>{{ Money::format($d['assets']['closing']['nbv']) }}</span></div>
                    <div class="sm-kv"><span>Depreciation this term</span><span>{{ Money::format($d['assets']['depreciation']) }}</span></div>
                    <div class="sm-kv"><span>Repairs and maintenance spent · <a href="{{ route('maintenance.index') }}" style="color: var(--sm-primary);">Jobs</a></span><span>{{ Money::format($d['maintenance']['total']) }}</span></div>
                    <div class="sm-kv"><span>Jobs open at the end of the term</span><span>{{ $d['maintenance']['open'] }}</span></div>
                </div>
            </div>
        @endisset
        <form method="POST" action="{{ route('statements.update', [$year, $term]) }}" class="sm-panel">
            @csrf @method('PUT')
            <div class="sm-panel-head"><div><h2>Message to the Board or PTA</h2><p>Printed near the start of the statement. Say what happened this term in plain words.</p></div></div>
            <div class="sm-panel-body">
                <div class="sm-field"><label class="sm-label">Message from the bursar or headteacher</label>
                    <textarea name="commentary" rows="6" maxlength="3000" class="sm-input @error('commentary') sm-input-error @enderror" placeholder="e.g. Fee collection improved to 87% after the reminders. Spending on utilities was above budget because of the new borehole pump. A grant for library books arrived in July...">{{ old('commentary', $draft->commentary) }}</textarea>@error('commentary') <p class="sm-error">{{ $message }}</p> @enderror</div>
                <div class="sm-field" style="margin-top: 14px;"><label class="sm-label">Extra notes (optional)</label>
                    <textarea name="notes" rows="3" maxlength="1500" class="sm-input">{{ old('notes', $draft->notes) }}</textarea><p class="sm-hint">Printed in the notes at the end, for example about one-off items.</p></div>
            </div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Save Message</button></div>
        </form>

        <div class="sm-steps-2" style="margin-bottom: 24px;">
            <div class="sm-panel" style="margin-bottom: 0;">
                <div class="sm-panel-head"><div><h2>Approval</h2><p>Prepared by {{ $draft->preparer?->name ?? 'nobody yet' }}</p></div></div>
                <div class="sm-panel-body">
                    @if ($draft->requested_at)<p class="sm-meta" style="margin-top: 0;">Approval requested by {{ $draft->requester?->name }}, {{ $draft->requested_at->diffForHumans() }}.</p>@endif

                    @if ($canRequest)
                        <form method="POST" action="{{ route('statements.request', [$year, $term]) }}" style="margin-bottom: 10px;">@csrf<button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">{{ $draft->requested_at ? 'Remind the Headteacher' : 'Ask the Headteacher to Approve' }}</button></form>
                    @endif

                    @if ($canApprove)
                        <form method="POST" action="{{ route('statements.finalise', [$year, $term]) }}" onsubmit="return confirm('Approve and issue this statement? The figures are frozen as Version {{ ($latest?->version ?? 0) + 1 }}.')">@csrf
                            <button type="submit" class="sm-btn" style="width: 100%;" @disabled(! $library)>Approve and Issue Version {{ ($latest?->version ?? 0) + 1 }}</button></form>
                        <p class="sm-hint" style="margin-top: 8px;">Look at the draft PDF first. Once approved, the PDF cannot change. Later corrections are issued as a new version.</p>
                    @else
                        <p class="sm-hint" style="margin: 8px 0 0;">The headteacher or an administrator approves the statement. It cannot be approved by the person who prepared it, unless an administrator.</p>
                    @endif
                </div>
            </div>

            <div class="sm-panel" style="margin-bottom: 0;">
                <div class="sm-panel-head"><div><h2>Approved Versions</h2><p>Each is a frozen copy with a fingerprint</p></div></div>
                <div class="sm-panel-body">
                    @forelse ($finals as $f)
                        <div class="sm-kv"><span><strong>Version {{ $f->version }}</strong><br><small>Approved by {{ $f->approver?->name }}, {{ $f->finalised_at?->format('d M Y, H:i') }}<br>{{ number_format($f->pdf_bytes / 1024) }} KB · SHA-256 {{ substr((string) $f->pdf_hash, 0, 16) }}...</small></span>
                            <span><a href="{{ route('statements.download', [$f, 'inline' => 1]) }}" target="_blank" class="sm-btn sm-btn-sm sm-btn-outline">View</a> <a href="{{ route('statements.download', $f) }}" class="sm-btn sm-btn-sm">Download</a></span></div>
                    @empty
                        <p class="sm-meta" style="margin: 0;">Nothing has been approved yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="sm-howto"><strong>What is in the PDF.</strong> A cover with the school's name and logo; income, payments and the surplus; fees billed against collected; spending against budget; restricted fund balances; cash and bank positions; bills still to pay; staff costs; a comparison with the previous term; notes; and signature lines. The figures match the Finance Overview for the same term.</div>

    </div></div>
</x-app-layout>
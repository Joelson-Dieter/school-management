@php use App\Support\Money; [$label, $badge] = $income->statusMeta(); $open = in_array($income->status, ['expected', 'partial'], true); @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div><h1 class="sm-title">{{ $income->number }}: {{ \Illuminate\Support\Str::limit($income->title, 70) }}</h1>
                    <p class="sm-subtitle"><span class="sm-badge {{ $badge }}">{{ $label }}</span> &nbsp;{{ Money::format($income->amount) }} from {{ $income->payerName() }} · {{ $income->source?->name }}{{ $income->in_kind ? ' · gift in kind' : '' }}</p></div>
                <div class="sm-header-actions no-print">
                    <a href="{{ route('income.index') }}" class="sm-btn sm-btn-outline">All Income</a>
                    @if ($canManage && $income->status !== 'cancelled')<a href="{{ route('income.edit', $income) }}" class="sm-btn sm-btn-outline">Edit</a>@endif
                    @if ($canManage && $income->restricted && ! $income->in_kind && $fund && $fund['left'] > 0)<a href="{{ route('expenses.create', ['income' => $income->id]) }}" class="sm-btn">Spend From This Fund</a>@endif
                </div>
            </div>

            @include('finance._nav')
            @include('fees._alerts')

            @if ($income->isOverdue())<div class="sm-alert"><div>This was expected by {{ $income->due_date->format('d M Y') }} and {{ Money::format($balance) }} has not arrived.</div></div>@endif
            @if ($income->status === 'cancelled')<div class="sm-alert"><div><strong>Cancelled:</strong> {{ $income->cancel_reason }} ({{ $income->canceller?->name }}, {{ $income->cancelled_at?->format('d M Y') }})</div></div>@endif

            @if ($canManage && $open && ! $income->in_kind)
                <form method="POST" action="{{ route('income.receive', $income) }}" class="sm-panel no-print">
                    @csrf
                    <div class="sm-panel-head"><div><h2>Record Money Received</h2><p>{{ Money::format($balance) }} still expected. A part payment is fine: each one gets its own receipt.</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-form-grid">
                            <div class="sm-field"><label class="sm-label">Amount (KES)</label><input type="number" name="amount" required min="0.01" step="0.01" max="{{ $balance }}" value="{{ old('amount', $balance) }}" class="sm-input @error('amount') sm-input-error @enderror">@error('amount') <p class="sm-error">{{ $message }}</p> @enderror</div>
                            <div class="sm-field"><label class="sm-label">Received by</label><select name="method" required class="sm-input">@foreach (\App\Support\Finance::METHODS as $k => $l)<option value="{{ $k }}" @selected(old('method') === $k)>{{ $l }}</option>@endforeach</select></div>
                            <div class="sm-field"><label class="sm-label">Date</label><input type="date" name="received_on" required max="{{ today()->format('Y-m-d') }}" value="{{ old('received_on', today()->format('Y-m-d')) }}" class="sm-input"></div>
                            <div class="sm-field"><label class="sm-label">Reference</label><input type="text" name="reference" maxlength="40" value="{{ old('reference') }}" placeholder="M-Pesa code or cheque no." class="sm-input @error('reference') sm-input-error @enderror">@error('reference') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        </div>
                    </div>
                    <div class="sm-form-footer"><button type="submit" class="sm-btn">Record and Issue Receipt</button></div>
                </form>
            @endif

            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div>
                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>Details</h2></div></div>
                        <div class="sm-panel-body">
                            <div class="sm-kv"><span>Agreed</span><span>{{ Money::format($income->amount) }}</span></div>
                            <div class="sm-kv"><span>{{ $income->in_kind ? 'Value received' : 'Received so far' }}</span><span>{{ Money::format($received) }}</span></div>
                            @if (! $income->in_kind)<div class="sm-kv"><span>Still expected</span><span>{{ Money::format($balance) }}</span></div>@endif
                            <div class="sm-kv"><span>Date</span><span>{{ $income->income_date->format('d M Y') }} (Term {{ $income->term }}, {{ $income->year }})</span></div>
                            @if ($income->due_date)<div class="sm-kv"><span>Expected by</span><span>{{ $income->due_date->format('d M Y') }}</span></div>@endif
                            @if ($income->facility)<div class="sm-kv"><span>Facility</span><span>{{ $income->facility }}, {{ $income->hire_from?->format('d M Y') }}{{ $income->hire_to ? ' to ' . $income->hire_to->format('d M Y') : '' }}</span></div>@endif
                            @if ($income->restricted)<div class="sm-kv"><span>Restricted for</span><span>{{ $income->purpose }}</span></div>@endif
                            @php $recurring = \App\Models\RecurringOccurrence::with('template')->where('income_id', $income->id)->first(); @endphp
                            @if ($recurring)<div class="sm-kv"><span>Recurring income</span><span><a href="{{ route('recurring.index', ['tab' => 'history']) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $recurring->template?->name }}, {{ $recurring->period_label }}</a></span></div>@endif
                            @if ($income->schoolClass)<div class="sm-kv"><span>Grade</span><span>{{ $income->schoolClass->name }}</span></div>@endif
                            @if ($income->subject)<div class="sm-kv"><span>Learning area</span><span>{{ $income->subject->name }}</span></div>@endif
                            @if ($income->remedialGroup)<div class="sm-kv"><span>Support group</span><span><a href="{{ route('remedial.groups.show', $income->remedialGroup) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $income->remedialGroup->name }}</a></span></div>@endif
                            <div class="sm-kv"><span>Recorded by</span><span>{{ $income->creator?->name ?? 'System' }}, {{ $income->created_at->format('d M Y') }}</span></div>
                            @if ($income->description)<div class="sm-note" style="margin-top: 12px;">{{ $income->description }}</div>@endif
                            @if ($income->notes)<p class="sm-hint" style="margin: 10px 0 0;">{{ $income->notes }}</p>@endif
                        </div>
                    </div>

                    @if ($conflicts->isNotEmpty())
                        <div class="sm-alert"><div><strong>Booking clash:</strong> {{ $income->facility }} is also booked by {{ $conflicts->map(fn ($c) => $c->payerName() . ' (' . $c->hire_from->format('d M') . ')')->implode(', ') }}.</div></div>
                    @endif

                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>Receipts</h2></div></div>
                        @if ($income->in_kind)
                            <div class="sm-panel-body"><p class="sm-meta" style="margin: 0;">A gift in kind has no receipts, because no money moved. Keep the donor's letter under Documents.</p></div>
                        @else
                            <div class="sm-table-wrap">
                                <table class="sm-table" style="min-width: 560px;">
                                    <thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th class="sm-num">Amount</th><th></th></tr></thead>
                                    <tbody>
                                        @forelse ($income->receipts as $r)
                                            <tr style="{{ $r->isVoid() ? 'opacity: .55;' : '' }}">
                                                <td><a href="{{ route('income.receipts.show', $r) }}" class="sm-name" style="text-decoration: none;">{{ $r->number }}</a>@if ($r->isVoid())<div class="sm-meta">Void: {{ $r->void_reason }}</div>@endif</td>
                                                <td>{{ $r->received_on->format('d M Y') }}</td>
                                                <td>{{ \App\Support\Finance::METHODS[$r->method] ?? $r->method }}{{ $r->reference ? ' · ' . $r->reference : '' }}</td>
                                                <td class="sm-num">{{ Money::format($r->amount, false) }}</td>
                                                <td><a href="{{ route('income.receipts.show', $r) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5"><div class="sm-empty" style="padding: 24px;"><p>No money has been received yet.</p></div></td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    @if ($income->files->isNotEmpty())
                        <div class="sm-panel"><div class="sm-panel-head"><div><h2>Documents</h2></div></div><div class="sm-panel-body"><div class="sm-photos">
                            @foreach ($income->files as $f)<a href="{{ route('income.file', $f) }}" target="_blank" rel="noopener">@if ($f->isImage())<img src="{{ route('income.file', [$f, 'thumb' => 1]) }}" alt="" loading="lazy">@else<div class="sm-ev-thumb" style="aspect-ratio: 4/3;">PDF</div>@endif<span>{{ $f->original_name }}</span></a>@endforeach
                        </div></div></div>
                    @endif
                </div>

                <div>
                    @if ($fund)
                        <div class="sm-panel">
                            <div class="sm-panel-head"><div><h2>Restricted Fund</h2><p>{{ $income->purpose }}</p></div></div>
                            <div class="sm-panel-body">
                                <div class="sm-kv"><span>Received</span><span>{{ Money::format($fund['received']) }}</span></div>
                                <div class="sm-kv"><span>Spent from it</span><span>{{ Money::format($fund['spent']) }}</span></div>
                                <div class="sm-kv"><span><strong>Left</strong></span><span><strong>{{ Money::format($fund['left']) }}</strong></span></div>
                                @foreach ($fund['expenses'] as $e)<div class="sm-kv"><span><a href="{{ route('expenses.show', $e) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $e->number }}</a><br><small>{{ \Illuminate\Support\Str::limit($e->description, 40) }}</small></span><span>{{ Money::format($e->amount, false) }}</span></div>@endforeach
                            </div>
                        </div>
                    @endif

                    @if ($canManage && $income->status !== 'cancelled')
                        <form method="POST" action="{{ route('income.cancel', $income) }}" class="sm-panel no-print" onsubmit="return confirm('Cancel this record? It stops counting as expected income.')">
                            @csrf
                            <div class="sm-panel-body"><label class="sm-label">Cancel this record</label>
                                <input type="text" name="reason" required maxlength="300" placeholder="Why did it not happen?" class="sm-input @error('reason') sm-input-error @enderror" style="margin-bottom: 10px;">@error('reason') <p class="sm-error">{{ $message }}</p> @enderror
                                <button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Cancel Record</button></div>
                        </form>
                    @endif

                    @if ($history->isNotEmpty())
                        <div class="sm-panel no-print"><div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>History</h2></div><a href="{{ route('audit.index', ['type' => 'Income', 'id' => $income->id]) }}" class="sm-btn sm-btn-sm sm-btn-light">Full history</a></div></div>
                            <div class="sm-panel-body">@foreach ($history as $h)<div class="sm-kv"><span>{{ \App\Support\Audit::describe($h) }}<br><small>{{ $h->user_name }}</small></span><span>{{ \Carbon\Carbon::parse($h->created_at)->format('d M, H:i') }}</span></div>@endforeach</div></div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
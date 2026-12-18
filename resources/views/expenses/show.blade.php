@php use App\Support\Money; @endphp
<x-app-layout>
    @php
        [$label, $badge] = $expense->statusMeta();
        $open = in_array($expense->status, ['pending', 'approved', 'rejected'], true);
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $expense->number }}: {{ \Illuminate\Support\Str::limit($expense->description, 70) }}</h1>
                    <p class="sm-subtitle"><span class="sm-badge {{ $badge }}">{{ $label }}</span> &nbsp;{{ Money::format($expense->amount) }} &middot; {{ $expense->payeeName() }} &middot; {{ $expense->expense_date->format('d M Y') }}</p>
                </div>
                <div class="sm-header-actions no-print">
                    <a href="{{ route('expenses.index') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                        All Expenses
                    </a>
                    @if ($canManage && $expense->status !== 'void')<a href="{{ route('expenses.edit', $expense) }}" class="sm-btn sm-btn-outline">Edit</a>@endif
                    <button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print</button>
                </div>
            </div>

            @include('fees._alerts')

            @if ($expense->status === 'rejected' && $expense->review_note)
                <div class="sm-alert"><div><strong>Rejected:</strong> {{ $expense->review_note }} @if ($canManage) Edit it to resubmit. @endif</div></div>
            @endif

            {{-- Actions --}}
            @if ($expense->status === 'pending' && $canApprove)
                <form method="POST" action="{{ route('expenses.approve', $expense) }}" class="sm-panel no-print">
                    @csrf
                    <div class="sm-panel-head"><div><h2>Approve This Expense?</h2><p>Recorded by {{ $expense->creator?->name }}, above the approval limit of {{ Money::format($threshold) }}</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-field"><label class="sm-label">Comment (needed only if you reject it)</label><input type="text" name="note" maxlength="300" class="sm-input @error('note') sm-input-error @enderror">@error('note') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    </div>
                    <div class="sm-form-footer">
                        <button type="submit" formaction="{{ route('expenses.reject', $expense) }}" class="sm-btn sm-btn-outline">Reject</button>
                        <button type="submit" class="sm-btn">Approve</button>
                    </div>
                </form>
            @endif

            @if ($expense->status === 'approved' && $canManage)
                <form method="POST" action="{{ route('expenses.pay', $expense) }}" class="sm-panel no-print">
                    @csrf
                    <div class="sm-panel-head"><div><h2>Mark as Paid</h2><p>Approved{{ $expense->approver ? ' by ' . $expense->approver->name : '' }}. Record how it was paid.</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-form-grid">
                            <div class="sm-field"><label class="sm-label">Paid by</label><select name="method" required class="sm-input">@foreach (\App\Support\Finance::METHODS as $k => $l)<option value="{{ $k }}" @selected(old('method') === $k)>{{ $l }}</option>@endforeach</select></div>
                            <div class="sm-field"><label class="sm-label">Date paid</label><input type="date" name="paid_on" required max="{{ today()->format('Y-m-d') }}" value="{{ old('paid_on', today()->format('Y-m-d')) }}" class="sm-input"></div>
                            <div class="sm-field"><label class="sm-label">Reference</label><input type="text" name="reference" maxlength="40" value="{{ old('reference') }}" placeholder="M-Pesa code or cheque no." class="sm-input @error('reference') sm-input-error @enderror">@error('reference') <p class="sm-error">{{ $message }}</p> @enderror</div>
                        </div>
                    </div>
                    <div class="sm-form-footer"><button type="submit" class="sm-btn">Mark Paid</button></div>
                </form>
            @endif

            <div class="sm-steps-2" style="margin-bottom: 24px;">

                <div>
                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>Details</h2></div></div>
                        <div class="sm-panel-body">
                            <div class="sm-kv"><span>Category</span><span>{{ $expense->category?->name }} <small>({{ $expense->category?->group }})</small></span></div>
                            <div class="sm-kv"><span>Paid to</span><span>@if ($expense->vendor)<a href="{{ route('vendors.show', $expense->vendor) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $expense->vendor->name }}</a>@else {{ $expense->payeeName() }} @endif</span></div>
                            <div class="sm-kv"><span>Date</span><span>{{ $expense->expense_date->format('d M Y') }} (Term {{ $expense->term }}, {{ $expense->year }})</span></div>
                            @if ($expense->status === 'paid')
                                <div class="sm-kv"><span>Paid</span><span>{{ $expense->paid_on?->format('d M Y') }} by {{ \App\Support\Finance::METHODS[$expense->method] ?? $expense->method }}{{ $expense->reference ? ', ' . $expense->reference : '' }}</span></div>
                            @endif
                            @if ($expense->notes)<div class="sm-note" style="margin-top: 12px;">{{ $expense->notes }}</div>@endif
                            @if ($expense->status === 'void')<div class="sm-alert" style="margin-top: 12px;"><div><strong>Void:</strong> {{ $expense->void_reason }} ({{ $expense->voider?->name }}, {{ $expense->voided_at?->format('d M Y') }})</div></div>@endif
                        </div>
                    </div>

                    @if ($expense->items->isNotEmpty())
                        <div class="sm-panel">
                            <div class="sm-panel-head"><div><h2>Items</h2></div></div>
                            <div class="sm-table-wrap">
                                <table class="sm-table" style="min-width: 480px;">
                                    <thead><tr><th>Item</th><th class="sm-num">Qty</th><th class="sm-num">Unit price</th><th class="sm-num">Amount</th></tr></thead>
                                    <tbody>
                                        @foreach ($expense->items as $i)
                                            <tr><td>{{ $i->description }}</td><td class="sm-num">{{ rtrim(rtrim(number_format((float) $i->quantity, 2), '0'), '.') }}</td><td class="sm-num">{{ Money::format($i->unit_price, false) }}</td><td class="sm-num">{{ Money::format($i->amount, false) }}</td></tr>
                                        @endforeach
                                        <tr class="sm-grand-row"><td colspan="3" style="text-align: right;">Total</td><td class="sm-num">{{ Money::format($expense->amount, false) }}</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if ($expense->files->isNotEmpty())
                        <div class="sm-panel">
                            <div class="sm-panel-head"><div><h2>Receipts</h2></div></div>
                            <div class="sm-panel-body">
                                <div class="sm-photos">
                                    @foreach ($expense->files as $f)
                                        <a href="{{ route('expenses.file', $f) }}" target="_blank" rel="noopener">
                                            @if ($f->isImage())<img src="{{ route('expenses.file', [$f, 'thumb' => 1]) }}" alt="Receipt" loading="lazy">@else<div class="sm-ev-thumb" style="aspect-ratio: 4/3;">PDF</div>@endif
                                            <span>{{ $f->original_name }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div>
                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>Connected To</h2></div></div>
                        <div class="sm-panel-body">
                            <div class="sm-kv"><span>Grade</span><span>{{ $expense->schoolClass?->name ?? '-' }}</span></div>
                            <div class="sm-kv"><span>Learning area</span><span>{{ $expense->subject?->name ?? '-' }}</span></div>
                            <div class="sm-kv"><span>Fee item</span><span>{{ $expense->feeItem?->name ?? '-' }}</span></div>
                            <div class="sm-kv"><span>Staff member</span><span>{{ $expense->teacher?->user?->name ?? '-' }}</span></div>
                            @if ($expense->remedialGroup)<div class="sm-kv"><span>Support group</span><span><a href="{{ route('remedial.groups.show', $expense->remedialGroup) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $expense->remedialGroup->name }}</a></span></div>@endif
                            @if ($expense->lessonPlan)<div class="sm-kv"><span>Lesson plan</span><span><a href="{{ route('lessons.plans.show', $expense->lessonPlan) }}" style="color: var(--sm-primary); font-weight: 600;">{{ \Illuminate\Support\Str::limit($expense->lessonPlan->title, 40) }}</a></span></div>@endif
                            @php $recurring = \App\Models\RecurringOccurrence::with('template')->where('expense_id', $expense->id)->first(); @endphp
                            @if ($recurring)<div class="sm-kv"><span>Recurring bill</span><span><a href="{{ route('recurring.index', ['tab' => 'history']) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $recurring->template?->name }}, {{ $recurring->period_label }}</a></span></div>@endif
                            @php $grn = \App\Models\StockReceipt::where('expense_id', $expense->id)->first(); @endphp
                            @if ($expense->category?->kind === 'capital' && in_array($expense->status, ['approved', 'paid'], true))
                                @php $registered = \App\Models\Asset::where('expense_id', $expense->id)->count(); @endphp
                                <div class="sm-kv"><span>Asset register</span><span>@if ($registered > 0){{ $registered }} registered @else<a href="{{ route('assets.create', ['expense' => $expense->id]) }}" style="color: var(--sm-primary); font-weight: 600;">Register as an asset</a>@endif</span></div>
                            @endif
                            @if ($grn)<div class="sm-kv"><span>Stock delivery</span><span><a href="{{ route('stores.receipt', $grn) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $grn->number }}</a></span></div>@endif
                            @if ($expense->income_id)<div class="sm-kv"><span>Paid from fund</span><span><a href="{{ route('income.show', $expense->income_id) }}" style="color: var(--sm-primary); font-weight: 600;">View the fund</a></span></div>@endif
                            @if ($expense->requisition)<div class="sm-kv"><span>Request</span><span><a href="{{ route('requisitions.show', $expense->requisition) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $expense->requisition->number }}</a> by {{ $expense->requisition->requester?->name }}</div>@endif
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>Budget</h2><p>{{ $expense->category?->name }}, Term {{ $expense->term }} {{ $expense->year }}</p></div></div>
                        <div class="sm-panel-body">
                            @if ($budget['budget'] > 0)
                                @php $pct = (int) round($budget['used'] / $budget['budget'] * 100); @endphp
                                <div class="sm-progress-label"><span>KES {{ number_format($budget['used']) }} of {{ number_format($budget['budget']) }}</span><span class="{{ $pct >= 100 ? 'sm-over' : '' }}">{{ $pct }}%</span></div>
                                <div class="sm-cover"><span style="width: {{ min(100, $pct) }}%"></span></div>
                            @else
                                <p class="sm-meta" style="margin: 0;">No budget is set for this category and term.</p>
                            @endif
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head"><div><h2>Who Did What</h2></div></div>
                        <div class="sm-panel-body">
                            <div class="sm-kv"><span>Recorded</span><span>{{ $expense->creator?->name ?? 'System' }}, {{ $expense->created_at->format('d M Y, H:i') }}</span></div>
                            @if ($expense->approved_at)<div class="sm-kv"><span>{{ $expense->status === 'rejected' ? 'Rejected' : 'Approved' }}</span><span>{{ $expense->approver?->name ?? 'Within the limit' }}, {{ $expense->approved_at->format('d M Y') }}</span></div>@endif
                            @if ($expense->status === 'paid')<div class="sm-kv"><span>Paid</span><span>{{ $expense->payer?->name }}, {{ $expense->paid_on?->format('d M Y') }}</span></div>@endif
                            @if ($expense->review_note && $expense->status !== 'rejected')<div class="sm-kv"><span>Note</span><span>{{ $expense->review_note }}</span></div>@endif
                        </div>
                    </div>

                    @if ($canManage && $expense->status !== 'void')
                        <form method="POST" action="{{ route('expenses.void', $expense) }}" class="sm-panel no-print" onsubmit="return confirm('Void this expense? It stops counting in every total.')">
                            @csrf
                            <div class="sm-panel-body">
                                <label class="sm-label">Void this expense</label>
                                <input type="text" name="reason" required maxlength="300" placeholder="Why is it being voided?" class="sm-input @error('reason') sm-input-error @enderror" style="margin-bottom: 10px;">
                                @error('reason') <p class="sm-error">{{ $message }}</p> @enderror
                                <button type="submit" class="sm-btn sm-btn-outline" style="width: 100%;">Void Expense</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            @if ($history->isNotEmpty())
                <div class="sm-panel no-print">
                    <div class="sm-panel-head"><div class="sm-panel-head-row"><div><h2>History</h2><p>From the audit log</p></div><a href="{{ route('audit.index', ['type' => 'Expense', 'id' => $expense->id]) }}" class="sm-btn sm-btn-sm sm-btn-light">Full history</a></div></div>
                    <div class="sm-panel-body">
                        @foreach ($history as $h)
                            <div class="sm-kv"><span>{{ \App\Support\Audit::describe($h) }}<br><small>{{ $h->user_name }}</small></span><span>{{ \Carbon\Carbon::parse($h->created_at)->format('d M, H:i') }}</span></div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
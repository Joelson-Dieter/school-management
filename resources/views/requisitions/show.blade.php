@php use App\Support\Money; [$label, $badge] = $requisition->statusMeta(); @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div><h1 class="sm-title">{{ $requisition->title }}</h1><p class="sm-subtitle"><span class="sm-badge {{ $badge }}">{{ $label }}</span> &nbsp;{{ $requisition->number }} · {{ $requisition->requester?->name }} · {{ $requisition->created_at->format('d M Y') }}</p></div>
                <div class="sm-header-actions">
                    <a href="{{ route('requisitions.index') }}" class="sm-btn sm-btn-outline">All Requests</a>
                    @if ($canBuy && $requisition->status === 'approved')<a href="{{ route('expenses.create', ['requisition' => $requisition->id]) }}" class="sm-btn">Record Purchase</a>@endif
                    @if (($owner || auth()->user()->hasRole('admin')) && in_array($requisition->status, ['pending', 'rejected'], true))
                        <form method="POST" action="{{ route('requisitions.cancel', $requisition) }}" onsubmit="return confirm('Cancel this request?')">@csrf<button type="submit" class="sm-btn sm-btn-outline">Cancel Request</button></form>
                    @endif
                </div>
            </div>

            @include('finance._nav')
            @include('fees._alerts')

            @if ($requisition->review_note)
                <div class="sm-note" style="margin: 0 0 22px;"><strong>{{ $requisition->reviewer?->name }}:</strong> {{ $requisition->review_note }}</div>
            @endif

            @if ($canReview && $requisition->status === 'pending')
                <form method="POST" action="{{ route('requisitions.approve', $requisition) }}" class="sm-panel">
                    @csrf
                    <div class="sm-panel-head"><div><h2>Review This Request</h2></div></div>
                    <div class="sm-panel-body"><div class="sm-field"><label class="sm-label">Comment (needed if you return it)</label><input type="text" name="note" maxlength="300" class="sm-input @error('note') sm-input-error @enderror">@error('note') <p class="sm-error">{{ $message }}</p> @enderror</div></div>
                    <div class="sm-form-footer"><button type="submit" formaction="{{ route('requisitions.reject', $requisition) }}" class="sm-btn sm-btn-outline">Return to Requester</button><button type="submit" class="sm-btn">Approve</button></div>
                </form>
            @endif

            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Items</h2><p>Estimated total {{ Money::format($requisition->estimated_total) }}</p></div></div>
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 460px;">
                            <thead><tr><th>Item</th><th class="sm-num">Qty</th><th class="sm-num">Price</th><th class="sm-num">Amount</th></tr></thead>
                            <tbody>@foreach ($requisition->items as $i)<tr><td>{{ $i->description }}</td><td class="sm-num">{{ rtrim(rtrim(number_format((float) $i->quantity, 2), '0'), '.') }}</td><td class="sm-num">{{ Money::format($i->unit_price, false) }}</td><td class="sm-num">{{ Money::format($i->amount, false) }}</td></tr>@endforeach</tbody>
                        </table>
                    </div>
                    @if ($requisition->reason)<div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);"><p class="sm-board-text" style="margin: 0;">{{ $requisition->reason }}</p></div>@endif
                </div>

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Connected To</h2></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-kv"><span>Needed by</span><span>{{ $requisition->needed_by?->format('d M Y') ?? '-' }}</span></div>
                        <div class="sm-kv"><span>Grade</span><span>{{ $requisition->schoolClass?->name ?? '-' }}</span></div>
                        <div class="sm-kv"><span>Learning area</span><span>{{ $requisition->subject?->name ?? '-' }}</span></div>
                        @if ($requisition->lessonPlan)<div class="sm-kv"><span>Lesson plan</span><span><a href="{{ route('lessons.plans.show', $requisition->lessonPlan) }}" style="color: var(--sm-primary); font-weight: 600;">{{ \Illuminate\Support\Str::limit($requisition->lessonPlan->title, 36) }}</a></span></div>@endif
                        @if ($requisition->remedialGroup)<div class="sm-kv"><span>Support group</span><span>{{ $requisition->remedialGroup->name }}</span></div>@endif
                        @if ($leader)
                            @foreach ($requisition->expenses as $e)<div class="sm-kv"><span>Expense</span><span><a href="{{ route('expenses.show', $e) }}" style="color: var(--sm-primary); font-weight: 600;">{{ $e->number }}</a> {{ Money::format($e->amount) }}</span></div>@endforeach
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
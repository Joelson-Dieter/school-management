@php use App\Support\Money; $void = $receipt->isVoid(); @endphp
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap sm-narrow">

            <div class="sm-header no-print">
                <div><h1 class="sm-title">Receipt {{ $receipt->number }}</h1><p class="sm-subtitle">{{ $income->title }}</p></div>
                <div class="sm-header-actions">
                    <a href="{{ route('income.show', $income) }}" class="sm-btn sm-btn-outline">Back to Income</a>
                    @if (! $void && $canManage && $income->payer?->email)
                        <form method="POST" action="{{ route('income.receipts.email', $receipt) }}">@csrf<button type="submit" class="sm-btn sm-btn-outline">Email to {{ $income->payer->name }}</button></form>
                    @endif
                    <button type="button" class="sm-btn" onclick="window.print()">Print</button>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-doc">
                <div class="sm-doc-head">
                    <div><h2>{{ config('notify.school_name') }}</h2><p>Official receipt</p></div>
                    <div class="sm-doc-title"><h2 style="font-size: 16px;">{{ $receipt->number }}</h2><p>{{ $receipt->received_on->format('d M Y') }}{{ $void ? ' · VOID' : '' }}</p></div>
                </div>
                <div class="sm-doc-body">
                    <div class="sm-doc-meta" style="grid-template-columns: repeat(2, 1fr);">
                        <div><p class="sm-detail-label">Received from</p><p class="sm-detail-value">{{ $income->payerName() }}</p></div>
                        <div><p class="sm-detail-label">Paid by</p><p class="sm-detail-value">{{ \App\Support\Finance::METHODS[$receipt->method] ?? $receipt->method }}{{ $receipt->reference ? ' (' . $receipt->reference . ')' : '' }}</p></div>
                        <div style="grid-column: span 2;"><p class="sm-detail-label">In respect of</p><p class="sm-detail-value">{{ $income->title }} ({{ $income->number }})</p></div>
                    </div>

                    <div class="sm-totals" style="margin-top: 18px;">
                        <div><span>Amount received</span><span>{{ Money::format($receipt->amount) }}</span></div>
                        @if (! $void)
                            <div><span>Total agreed</span><span>{{ Money::format($income->amount) }}</span></div>
                            <div><span>Balance still expected</span><span>{{ Money::format($balance) }}</span></div>
                        @endif
                    </div>

                    <div class="sm-words"><p class="sm-detail-label">Amount in words</p><p class="sm-words-text">{{ Money::words($receipt->amount) }}</p></div>

                    @if ($void)<div class="sm-alert" style="margin-top: 16px;"><div><strong>VOID:</strong> {{ $receipt->void_reason }} ({{ $receipt->voider?->name }}, {{ $receipt->voided_at?->format('d M Y') }})</div></div>@endif
                    @if ($receipt->note)<p class="sm-meta" style="margin-top: 14px;">Note: {{ $receipt->note }}</p>@endif

                    <div class="sm-sign" style="grid-template-columns: repeat(2, 1fr);">
                        <div>Received by: {{ $receipt->receiver?->name }}</div>
                        <div>Signature and stamp</div>
                    </div>
                </div>
            </div>

            @if ($canManage && ! $void)
                <form method="POST" action="{{ route('income.receipts.void', $receipt) }}" class="sm-panel no-print" onsubmit="return confirm('Void this receipt? The money stops counting everywhere.')">
                    @csrf
                    <div class="sm-panel-body"><label class="sm-label">Void this receipt</label>
                        <input type="text" name="reason" required maxlength="300" placeholder="Why is it being voided?" class="sm-input @error('reason') sm-input-error @enderror" style="margin-bottom: 10px;">@error('reason') <p class="sm-error">{{ $message }}</p> @enderror
                        <button type="submit" class="sm-btn sm-btn-outline">Void Receipt</button></div>
                </form>
            @endif

        </div>
    </div>
</x-app-layout>
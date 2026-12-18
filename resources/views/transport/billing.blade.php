@php use App\Support\Money; @endphp
<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Bill Transport Fees</h1><p class="sm-subtitle">Add the transport fee to each learner's Term {{ $term }}, {{ $year }} invoice. Check or change the amounts first.</p></div>
            <div class="sm-header-actions">@foreach ([1, 2, 3] as $t)<a href="{{ route('transport.billing', ['term' => $t, 'year' => $year]) }}" class="sm-btn {{ $t === $term ? '' : 'sm-btn-outline' }}">Term {{ $t }}</a>@endforeach</div></div>
        @include('transport._nav')
        @include('fees._alerts')
        @unless ($item)<div class="sm-alert"><div><strong>No fee item is chosen for transport.</strong> Choose one under <a href="{{ route('transport.settings') }}">Settings</a>. Create it first under Fees, Fee Items, if it does not exist.</div></div>@endunless

        <form method="POST" action="{{ route('transport.billing.post') }}" class="sm-panel">@csrf<input type="hidden" name="term" value="{{ $term }}"><input type="hidden" name="year" value="{{ $year }}">
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 800px;"><thead><tr><th style="width: 36px;"></th><th>Learner</th><th>Route</th><th style="width: 150px;">Amount (KES)</th><th>State</th></tr></thead>
                <tbody>@forelse ($rows as $r)@php $e = $r['e']; $ready = $r['state'] === 'ready'; @endphp
                    <tr style="{{ $ready ? '' : 'opacity: .6;' }}"><td>@if ($ready)<input type="checkbox" name="pick[{{ $e->id }}]" value="1" checked style="width: 16px; height: 16px; accent-color: var(--sm-primary);">@endif</td><td><strong>{{ $e->student->full_name }}</strong><div class="sm-meta">{{ $e->student->section?->schoolClass?->name }}</div></td><td>{{ $e->route?->name }}</td>
                        <td>@if ($ready)<input type="number" name="amount[{{ $e->id }}]" min="0" step="0.01" value="{{ $r['amount'] }}" class="sm-input" style="height: 38px;">@else{{ Money::format($r['billed']?->amount ?? $r['amount'], false) }}@endif</td>
                        <td>{{ ['ready' => 'Ready to bill', 'billed' => 'Already billed', 'no_invoice' => 'No invoice for this term yet', 'no_fee' => 'No fee set'][$r['state']] }}</td></tr>
                @empty<tr><td colspan="5"><div class="sm-empty"><h3>Nobody to bill</h3><p>No learners are enrolled for this term.</p></div></td></tr>@endforelse</tbody></table></div>
            @if ($rows->where('state', 'ready')->isNotEmpty())<div class="sm-form-footer"><span class="sm-meta" style="margin-right: auto;">Each charge is added to the learner's invoice, and parents pay it with their other fees.</span><button type="submit" class="sm-btn" @disabled(! $item) onclick="return confirm('Add these transport charges to the invoices?')">Add to Invoices</button></div>@endif
        </form>
    </div></div>
</x-app-layout>
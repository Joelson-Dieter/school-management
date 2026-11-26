@if (config('mpesa.enabled') && filled(config('mpesa.shortcode')) && ! empty($student))
    <div class="sm-note no-print" style="margin-top: 18px;">
        <strong>Pay by M-Pesa:</strong>
        go to Lipa na M-Pesa, then Pay Bill. Business number <strong>{{ config('mpesa.shortcode') }}</strong>,
        account number <strong>{{ $student->admission_no }}</strong>.
        Your payment is recorded automatically and the balance updates within moments.

        @if (auth()->user()->hasRole('parent') && \App\Support\Mpesa\Daraja::stkReady())
            <div style="margin-top: 14px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <a href="{{ route('portal.pay', $student) }}" class="sm-btn">Pay now with M-Pesa</a>
                <span class="sm-meta">Skip the typing: we send a prompt to your phone and fill in the account number for you.</span>
            </div>
        @endif
    </div>
@endif
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Notifications</h1>
                    <p class="sm-subtitle">Choose how the school contacts you about payments, fees and absences.</p>
                </div>
                <a href="{{ route('dashboard') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Dashboard
                </a>
            </div>

            @include('fees._alerts')

            <div class="sm-narrow">
                <form method="POST" action="{{ route('portal.notifications.update') }}" class="sm-panel">
                    @csrf
                    @method('PUT')

                    <div class="sm-panel-head">
                        <div>
                            <h2>How We Contact You</h2>
                            <p>For {{ $children->pluck('first_name')->implode(', ') ?: 'your children' }}</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-field" style="margin-bottom: 20px;">
                            <label for="phone" class="sm-label">Your mobile number</label>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}"
                                   placeholder="e.g. 0712 345 678" class="sm-input @error('phone') sm-input-error @enderror">
                            @error('phone')
                                <p class="sm-error">{{ $message }}</p>
                            @else
                                <p class="sm-hint">SMS messages are sent here. If you leave it empty, the school uses the guardian number on your child's record.</p>
                            @enderror
                        </div>

                        <div class="sm-field" style="margin-bottom: 12px;">
                            <label class="sm-check">
                                <input type="checkbox" name="notify_sms" value="1" @checked(old('notify_sms', $user->notify_sms ?? true))>
                                Send me SMS messages
                            </label>
                        </div>

                        <div class="sm-field" style="margin-bottom: 20px;">
                            <label class="sm-check">
                                <input type="checkbox" name="notify_email" value="1" @checked(old('notify_email', $user->notify_email ?? true))>
                                Send me emails at {{ $user->email }}
                            </label>
                        </div>

                        <div class="sm-note" style="margin: 0;">
                            You will receive: a receipt when a payment is recorded, a reminder when fees are due or overdue,
                            and a message if your child is marked absent. We never put exam results in an SMS.
                        </div>
                    </div>

                    <div class="sm-form-footer">
                        <button type="submit" class="sm-btn">Save</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
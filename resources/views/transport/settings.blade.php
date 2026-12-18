<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">
        <div class="sm-header"><div><h1 class="sm-title">Transport Settings</h1></div></div>
        @include('transport._nav')
        @include('fees._alerts')
        <form method="POST" action="{{ route('transport.settings.save') }}">@csrf
            @php $on = fn ($k) => \App\Support\Transport\Transport::on($k); @endphp
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Safety Rules</h2></div></div><div class="sm-panel-body" style="display: grid; gap: 10px;">
                <label class="sm-check"><input type="checkbox" name="block_expired" value="1" @checked($on('block_expired'))> A trip cannot start if a required document has expired (vehicle, driver or conductor)</label>
                <label class="sm-check"><input type="checkbox" name="block_missing" value="1" @checked($on('block_missing'))> ... or if a required document has not been recorded yet</label>
                <label class="sm-check"><input type="checkbox" name="require_check" value="1" @checked($on('require_check'))> The daily vehicle check must be done before a trip starts</label></div></div>
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Messages to Parents</h2><p>They are sent as SMS or email, according to each parent's preferences. SMS costs money.</p></div></div><div class="sm-panel-body" style="display: grid; gap: 10px;">
                <label class="sm-check"><input type="checkbox" name="notify_dropped" value="1" @checked($on('notify_dropped'))> When a learner is dropped off in the afternoon</label>
                <label class="sm-check"><input type="checkbox" name="notify_boarded" value="1" @checked($on('notify_boarded'))> When a learner boards the bus</label>
                <label class="sm-check"><input type="checkbox" name="notify_delay" value="1" @checked($on('notify_delay'))> When the bus is running late, at least <input type="number" name="delay_minutes" min="1" max="120" value="{{ \App\Support\Transport\Transport::setting('delay_minutes') }}" class="sm-input" style="width: 80px; height: 34px; display: inline-block; margin: 0 6px;"> minutes</label>
                <label class="sm-check"><input type="checkbox" name="notify_cancelled" value="1" @checked($on('notify_cancelled'))> When a trip is cancelled</label>
                <label class="sm-check"><input type="checkbox" name="notify_decision" value="1" @checked($on('notify_decision'))> When an application for a bus place is decided</label></div></div>
            <div class="sm-panel"><div class="sm-panel-head"><div><h2>Parents and Billing</h2></div></div><div class="sm-panel-body" style="display: grid; gap: 12px;">
                <label class="sm-check"><input type="checkbox" name="accept_applications" value="1" @checked($on('accept_applications'))> Parents can apply for a bus place on the portal</label>
                <label class="sm-check"><input type="checkbox" name="share_driver_phone" value="1" @checked($on('share_driver_phone'))> Show the driver's and conductor's phone numbers to parents</label>
                <div class="sm-field"><label class="sm-label">School office number shown to parents</label><input type="text" name="contact_phone" maxlength="30" value="{{ \App\Support\Transport\Transport::setting('contact_phone') }}" class="sm-input"></div>
                <div class="sm-field"><label class="sm-label">Fee item used for transport</label><select name="fee_item_id" class="sm-input"><option value="">Not chosen</option>@foreach ($fees as $f)<option value="{{ $f->id }}" @selected((string) \App\Support\Transport\Transport::setting('fee_item_id') === (string) $f->id)>{{ $f->name }}</option>@endforeach</select><p class="sm-hint">Create a fee item called Transport under Fees first. Transport charges are added to invoices under it.</p></div></div>
                <div class="sm-form-footer"><button type="submit" class="sm-btn">Save Settings</button></div></div>
        </form>
    </div></div>
</x-app-layout>
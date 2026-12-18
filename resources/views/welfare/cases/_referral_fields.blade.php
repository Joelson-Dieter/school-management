<select name="agency_type" class="sm-input">@foreach (config('welfare.agency_types') as $k => $l)<option value="{{ $k }}" @selected(($r?->agency_type ?? 'children_officer') === $k)>{{ $l }}</option>@endforeach</select>
<input type="text" name="agency" required maxlength="150" value="{{ $r?->agency }}" placeholder="Name of the agency or office" class="sm-input">
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px;">
    <input type="date" name="referred_on" required max="{{ today()->format('Y-m-d') }}" value="{{ $r?->referred_on?->format('Y-m-d') ?? today()->format('Y-m-d') }}" class="sm-input">
    <select name="status" class="sm-input">@foreach (\App\Models\WelfareReferral::STATUSES as $k => $l)<option value="{{ $k }}" @selected(($r?->status ?? 'made') === $k)>{{ $l }}</option>@endforeach</select>
    <input type="text" name="contact_person" maxlength="100" value="{{ $r?->contact_person }}" placeholder="Contact person" class="sm-input">
    <input type="text" name="contact_phone" maxlength="40" value="{{ $r?->contact_phone }}" placeholder="Phone" class="sm-input">
</div>
<input type="text" name="reference" maxlength="60" value="{{ $r?->reference }}" placeholder="Their reference number" class="sm-input">
<textarea name="notes" rows="2" maxlength="3000" placeholder="Notes and feedback" class="sm-input">{{ $r?->notes }}</textarea>
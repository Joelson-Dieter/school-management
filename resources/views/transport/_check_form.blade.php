{{-- Needs: $vehicle --}}
<form method="POST" action="{{ route('transport.check.store') }}" class="sm-panel" id="check">@csrf<input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
    <div class="sm-panel-head"><div><h2>Vehicle Check: {{ $vehicle->name }}</h2><p>Tick everything that is fine. Items marked (!) are important: if one is not ticked, the vehicle cannot be used.</p></div></div>
    <div class="sm-panel-body" style="display: grid; gap: 4px;">
        @foreach (config('transport.checklist') as $key => [$label, $critical])
            <label class="sm-check" style="padding: 12px 6px; border-bottom: 1px solid var(--sm-border); font-size: 16px;"><input type="checkbox" name="items[{{ $key }}]" value="1" style="width: 22px; height: 22px; margin-right: 10px;"> {{ $label }}@if ($critical) <strong style="color: #b3261e;">(!)</strong>@endif</label>
        @endforeach
        <input type="text" name="notes" maxlength="300" placeholder="Anything else to report? (optional)" class="sm-input" style="margin-top: 10px;">
    </div>
    <div class="sm-form-footer"><button type="submit" class="sm-btn" style="font-size: 16px; padding: 12px 22px;">Save the Check</button></div>
</form>
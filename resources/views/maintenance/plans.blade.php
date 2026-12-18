<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Service Plans</h1><p class="sm-subtitle">Repeating maintenance. A job is created before each is due, and the next date moves on when it is completed.</p></div>
            <form method="POST" action="{{ route('maintenance.plans.run') }}">@csrf<button type="submit" class="sm-btn sm-btn-outline">Create Due Jobs Now</button></form></div>
        @include('assets._nav')
        @include('fees._alerts')

        <details class="sm-panel" {{ $errors->any() ? 'open' : '' }}><summary class="sm-panel-summary">Add a service plan</summary>
            <form method="POST" action="{{ route('maintenance.plans.store') }}" class="sm-inline-form" style="border-bottom: none;">@csrf
                <div class="sm-grid-2">
                    <div class="sm-field sm-field-full"><label class="sm-label">What needs doing <span>*</span></label><input type="text" name="title" required maxlength="200" value="{{ old('title') }}" placeholder="e.g. Service the generator" class="sm-input @error('title') sm-input-error @enderror">@error('title') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Asset tag (optional)</label><input type="text" name="asset_tag" maxlength="20" value="{{ old('asset_tag') }}" class="sm-input @error('asset_tag') sm-input-error @enderror">@error('asset_tag') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">Or a place</label><select name="location_id" class="sm-input"><option value="">None</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected((int) old('location_id') === $l->id)>{{ $l->name }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Repeat every (months) <span>*</span></label><input type="number" name="interval_months" min="1" max="120" required value="{{ old('interval_months', 6) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Next due <span>*</span></label><input type="date" name="next_due_on" required value="{{ old('next_due_on', today()->addMonths(6)->format('Y-m-d')) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Create the job this many days before</label><input type="number" name="lead_days" min="0" max="60" required value="{{ old('lead_days', 7) }}" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Usually done by</label><select name="assigned_to" class="sm-input"><option value="">Decide later</option>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Or a contractor</label><select name="vendor_id" class="sm-input"><option value="">None</option>@foreach ($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Usual cost (KES)</label><input type="number" name="est_cost" min="0" step="0.01" class="sm-input"></div>
                    <div class="sm-field sm-field-full"><label class="sm-label">Notes</label><input type="text" name="notes" maxlength="255" class="sm-input"></div>
                </div><div class="sm-inline-actions"><button type="submit" class="sm-btn">Add Plan</button></div></form></details>

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 800px;">
            <thead><tr><th>Plan</th><th>For</th><th>Every</th><th>Last done</th><th>Next due</th><th>By</th><th></th></tr></thead>
            <tbody>@forelse ($plans as $p)<tr style="{{ $p->active ? '' : 'opacity: .55;' }}"><td><strong>{{ $p->title }}</strong></td><td>{{ $p->asset ? $p->asset->tag . ' ' . $p->asset->name : ($p->location?->name ?? '-') }}</td><td>{{ $p->interval_months }} {{ $p->interval_months === 1 ? 'month' : 'months' }}</td><td>{{ $p->last_done_on?->format('d M Y') ?? '-' }}</td>
                <td class="{{ $p->active && $p->next_due_on->lt(today()) ? 'sm-over' : '' }}">{{ $p->next_due_on->format('d M Y') }}</td><td>{{ $p->assignee?->name ?? $p->vendor?->name ?? '-' }}</td>
                <td><form method="POST" action="{{ route('maintenance.plans.toggle', $p) }}">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">{{ $p->active ? 'Pause' : 'Resume' }}</button></form></td></tr>
            @empty<tr><td colspan="7"><div class="sm-empty"><h3>No service plans</h3><p>Add plans for the generator, fire extinguishers, computers, water tanks and anything that needs regular attention.</p></div></td></tr>@endforelse</tbody></table></div></div>
    </div></div>
</x-app-layout>
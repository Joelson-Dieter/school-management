@php
    use App\Support\Money;

    $categories = $categories ?? collect();
    $locations = $locations ?? collect();
    $users = $users ?? collect();
    $vendors = $vendors ?? collect();
    $unregistered = $unregistered ?? collect();

    $conditions = config('assets.conditions', []);
    $fundingOptions = config('assets.funding', []);

    $conditions = is_array($conditions) ? $conditions : [];
    $fundingOptions = is_array($fundingOptions) ? $fundingOptions : [];
@endphp

<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">
                        {{ $editing ? 'Edit ' . $asset->tag : 'Add an Asset' }}
                    </h1>
                    <p class="sm-subtitle">
                        {{ $editing ? $asset->name : 'Register something the school owns.' }}
                    </p>
                </div>

                <a href="{{ $editing ? route('assets.show', $asset) : route('assets.index') }}"
                   class="sm-btn sm-btn-outline">
                    Back
                </a>
            </div>

            @include('fees._alerts')

            @if (! $editing && $unregistered->isNotEmpty())
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Capital Purchases Not Yet Registered</h2>
                            <p>Click one to fill in the details from the expense.</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        @foreach ($unregistered as $e)
                            <div class="sm-kv">
                                <span>
                                    <a href="{{ route('assets.create', ['expense' => $e->id]) }}"
                                       style="color: var(--sm-primary); font-weight: 600;">
                                        {{ \Illuminate\Support\Str::limit($e->description, 60) }}
                                    </a>
                                    <br>
                                    <small>
                                        {{ $e->number }} ·
                                        {{ $e->expense_date?->format('d M Y') ?? '-' }} ·
                                        {{ $e->vendor?->name ?? $e->payee }}
                                    </small>
                                </span>

                                <span>{{ Money::format($e->amount) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="POST"
                  action="{{ $editing ? route('assets.update', $asset) : route('assets.store') }}"
                  enctype="multipart/form-data">

                @csrf

                @if ($editing)
                    @method('PUT')
                @endif

                {{-- 1. WHAT IT IS --}}

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>1. What It Is</h2>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-form-grid">

                            <div class="sm-field sm-field-half">
                                <label class="sm-label">Name <span>*</span></label>

                                <input type="text"
                                       name="name"
                                       required
                                       maxlength="150"
                                       value="{{ old('name', $asset->name) }}"
                                       placeholder="e.g. Student desk and bench"
                                       class="sm-input @error('name') sm-input-error @enderror">

                                @error('name')
                                    <p class="sm-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm-field">
                                <label class="sm-label">Category <span>*</span></label>

                                @if ($editing)
                                    <input type="text"
                                           value="{{ $asset->category?->name }}"
                                           disabled
                                           class="sm-input">
                                @else
                                    <select name="asset_category_id"
                                            required
                                            class="sm-input @error('asset_category_id') sm-input-error @enderror">

                                        <option value="">Choose</option>

                                        @foreach ($categories as $c)
                                            <option value="{{ $c->id }}"
                                                @selected((int) old('asset_category_id', $asset->asset_category_id) === (int) $c->id)>
                                                {{ $c->name }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('asset_category_id')
                                        <p class="sm-error">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div class="sm-field">
                                <label class="sm-label">Make</label>
                                <input type="text"
                                       name="make"
                                       maxlength="80"
                                       value="{{ old('make', $asset->make) }}"
                                       class="sm-input">
                            </div>

                            <div class="sm-field">
                                <label class="sm-label">Model</label>
                                <input type="text"
                                       name="model"
                                       maxlength="80"
                                       value="{{ old('model', $asset->model) }}"
                                       class="sm-input">
                            </div>

                            <div class="sm-field">
                                <label class="sm-label">Serial number</label>
                                <input type="text"
                                       name="serial"
                                       maxlength="80"
                                       value="{{ old('serial', $asset->serial) }}"
                                       class="sm-input @error('serial') sm-input-error @enderror">

                                @error('serial')
                                    <p class="sm-error">{{ $message }}</p>
                                @enderror
                            </div>

                            @unless ($editing)

                                <div class="sm-field">
                                    <label class="sm-label">How many <span>*</span></label>
                                    <input type="number"
                                           name="quantity"
                                           min="1"
                                           max="5000"
                                           required
                                           value="{{ old('quantity', 1) }}"
                                           class="sm-input">
                                </div>

                                <div class="sm-field">
                                    <label class="sm-label">Record them as</label>

                                    <select name="tagging" class="sm-input">
                                        <option value="group"
                                            @selected(old('tagging', 'group') === 'group')>
                                            One record for the whole group
                                        </option>

                                        <option value="each"
                                            @selected(old('tagging') === 'each')>
                                            A separate tagged item for each
                                        </option>
                                    </select>

                                    <p class="sm-hint">
                                        Use separate items for laptops and anything with its own serial number.
                                    </p>
                                </div>

                            @endunless

                            <div class="sm-field sm-field-wide">
                                <label class="sm-label">Description</label>
                                <textarea name="description"
                                          rows="2"
                                          maxlength="2000"
                                          class="sm-input">{{ old('description', $asset->description) }}</textarea>
                            </div>

                        </div>
                    </div>
                </div>

                {{-- 2. LOCATION AND CUSTODIAN --}}

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>2. Where It Is and Who Looks After It</h2>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-form-grid">

                            @unless ($editing)

                                <div class="sm-field">
                                    <label class="sm-label">Location</label>

                                    <select name="location_id" class="sm-input">
                                        <option value="">Not set</option>

                                        @foreach ($locations as $l)
                                            <option value="{{ $l->id }}"
                                                @selected((int) old('location_id', $asset->location_id) === (int) $l->id)>
                                                {{ $l->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="sm-field">
                                    <label class="sm-label">Held by</label>

                                    <select name="custodian_id" class="sm-input">
                                        <option value="">Nobody in particular</option>

                                        @foreach ($users as $u)
                                            <option value="{{ $u->id }}"
                                                @selected((int) old('custodian_id', $asset->custodian_id) === (int) $u->id)>
                                                {{ $u->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="sm-field">
                                    <label class="sm-label">Or a department</label>

                                    <input type="text"
                                           name="custodian_note"
                                           maxlength="120"
                                           value="{{ old('custodian_note', $asset->custodian_note) }}"
                                           class="sm-input">
                                </div>

                                <div class="sm-field">
                                    <label class="sm-label">Condition</label>

                                    <select name="condition_rating" class="sm-input">
                                        @foreach ($conditions as $k => $condition)
                                            <option value="{{ $k }}"
                                                @selected(old('condition_rating', $asset->condition_rating) === $k)>
                                                {{ $condition[0] ?? $k }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="sm-field">
                                    <label class="sm-label">Status</label>

                                    <select name="status" class="sm-input">
                                        <option value="in_use"
                                            @selected(old('status', 'in_use') === 'in_use')>
                                            In use
                                        </option>

                                        <option value="in_store"
                                            @selected(old('status') === 'in_store')>
                                            In store
                                        </option>
                                    </select>
                                </div>

                            @else

                                <p class="sm-meta" style="margin: 0;">
                                    Move it, change its condition or record a disposal from the asset's page,
                                    so the history is kept.
                                </p>

                            @endunless

                        </div>
                    </div>
                </div>

                {{-- 3. COST AND SOURCE --}}

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>3. Cost, Source and Warranty</h2>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-form-grid">

                            <div class="sm-field">
                                <label class="sm-label">Cost of each (KES) <span>*</span></label>

                                <input type="number"
                                       name="unit_cost"
                                       required
                                       min="0"
                                       step="0.01"
                                       value="{{ old('unit_cost', $asset->unit_cost ?: '') }}"
                                       class="sm-input @error('unit_cost') sm-input-error @enderror">

                                <p class="sm-hint">For a gift, use a fair value, or 0.</p>

                                @error('unit_cost')
                                    <p class="sm-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm-field">
                                <label class="sm-label">Date acquired</label>

                                <input type="date"
                                       name="purchase_date"
                                       max="{{ today()->format('Y-m-d') }}"
                                       value="{{ old('purchase_date', $asset->purchase_date?->format('Y-m-d')) }}"
                                       class="sm-input">
                            </div>

                            <div class="sm-field">
                                <label class="sm-label">How it came</label>

                                <select name="funding" class="sm-input">
                                    @foreach ($fundingOptions as $k => $l)
                                        <option value="{{ $k }}"
                                            @selected(old('funding', $asset->funding) === $k)>
                                            {{ $l }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="sm-field">
                                <label class="sm-label">Supplier</label>

                                <select name="vendor_id" class="sm-input">
                                    <option value="">None</option>

                                    @foreach ($vendors as $v)
                                        <option value="{{ $v->id }}"
                                            @selected((int) old('vendor_id', $asset->vendor_id) === (int) $v->id)>
                                            {{ $v->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="sm-field">
                                <label class="sm-label">Warranty ends</label>

                                <input type="date"
                                       name="warranty_until"
                                       value="{{ old('warranty_until', $asset->warranty_until?->format('Y-m-d')) }}"
                                       class="sm-input">
                            </div>

                            <div class="sm-field">
                                <label class="sm-label">Expense that paid for it</label>

                                <input type="number"
                                       name="expense_id"
                                       value="{{ old('expense_id', $asset->expense_id) }}"
                                       placeholder="Expense id"
                                       class="sm-input">

                                <p class="sm-hint">
                                    Filled in when you start from the list above.
                                </p>
                            </div>

                            <div class="sm-field">
                                <label class="sm-label">Useful life (years)</label>

                                <input type="number"
                                       name="useful_life_years"
                                       min="0.5"
                                       step="0.5"
                                       value="{{ old('useful_life_years', $asset->useful_life_years) }}"
                                       class="sm-input">

                                <p class="sm-hint">Empty uses the category's.</p>
                            </div>

                            <div class="sm-field">
                                <label class="sm-label">Value left at the end (%)</label>

                                <input type="number"
                                       name="residual_percent"
                                       min="0"
                                       max="100"
                                       step="1"
                                       value="{{ old('residual_percent', $asset->residual_percent) }}"
                                       class="sm-input">
                            </div>

                            <div class="sm-field sm-field-wide">
                                <label class="sm-label">Notes</label>

                                <input type="text"
                                       name="notes"
                                       maxlength="2000"
                                       value="{{ old('notes', $asset->notes) }}"
                                       class="sm-input">
                            </div>

                            @unless ($editing)
                                <div class="sm-field sm-field-wide">
                                    <label class="sm-label">Photos or documents (optional)</label>

                                    <input type="file"
                                           name="files[]"
                                           multiple
                                           accept=".jpg,.jpeg,.png,.webp,.pdf"
                                           class="sm-input"
                                           style="height: auto; padding: 9px 12px;">
                                </div>
                            @endunless

                        </div>
                    </div>
                </div>

                {{-- FORM ACTIONS --}}

                <div class="sm-panel">
                    <div class="sm-form-footer">

                        <a href="{{ $editing ? route('assets.show', $asset) : route('assets.index') }}"
                           class="sm-btn sm-btn-outline">
                            Cancel
                        </a>

                        <button type="submit" class="sm-btn">
                            {{ $editing ? 'Save' : 'Register' }}
                        </button>

                    </div>
                </div>

            </form>

        </div>
    </div>
</x-app-layout>

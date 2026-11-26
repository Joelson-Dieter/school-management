<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Edit Fee Structure</h1>
                    <p class="sm-subtitle">{{ $structure->schoolClass?->name }} &middot; {{ $structure->label }}</p>
                </div>
                <a href="{{ route('fee-structures.show', $structure) }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back
                </a>
            </div>

            @include('fees._alerts')

            @if ($invoices > 0)
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        {{ $invoices }} {{ $invoices === 1 ? 'invoice has' : 'invoices have' }} already been issued from this structure.
                        Changes here affect only invoices generated from now on. Existing invoices keep their amounts.
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('fee-structures.update', $structure) }}">
                @csrf
                @method('PUT')

                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Fee Items</h2>
                            <p>{{ $structure->schoolClass?->name }} &middot; {{ $structure->label }}</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-form-grid" style="margin-bottom: 22px;">
                            <div class="sm-field">
                                <label for="due_date" class="sm-label">Payment due date</label>
                                <input type="date" id="due_date" name="due_date" class="sm-input"
                                       value="{{ old('due_date', $structure->due_date?->format('Y-m-d')) }}">
                            </div>
                            <div class="sm-field sm-field-half">
                                <label for="notes" class="sm-label">Notes</label>
                                <input type="text" id="notes" name="notes" maxlength="500" class="sm-input"
                                       value="{{ old('notes', $structure->notes) }}">
                            </div>
                            @if ($invoices > 0)
                                <div class="sm-field sm-field-wide">
                                    <label class="sm-check">
                                        <input type="checkbox" name="update_due_dates" value="1">
                                        Also apply this due date to the {{ $invoices }} unvoided {{ $invoices === 1 ? 'invoice' : 'invoices' }} already issued
                                    </label>
                                </div>
                            @endif
                        </div>

                        @include('fees.structures._lines')
                    </div>

                    <div class="sm-form-footer">
                        <a href="{{ route('fee-structures.show', $structure) }}" class="sm-btn sm-btn-outline">Cancel</a>
                        <button type="submit" class="sm-btn">
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Update Fee Structure
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap sm-narrow">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Report a Problem</h1>
                    <p class="sm-subtitle">Something broken, unsafe or in need of repair.</p>
                </div>

                <a href="{{ route('maintenance.index') }}" class="sm-btn sm-btn-outline">
                    Back
                </a>
            </div>

            @include('fees._alerts')

            @php
                $locations = $locations ?? collect();

                $priorities = $priorities ?? config('assets.priorities', []);

                if (!is_array($priorities)) {
                    $priorities = [];
                }

                if (empty($priorities)) {
                    $priorities = [
                        'low' => 'Low',
                        'normal' => 'Normal',
                        'high' => 'High',
                        'urgent' => 'Urgent',
                    ];
                }
            @endphp

            <form method="POST"
                  action="{{ route('maintenance.store') }}"
                  enctype="multipart/form-data"
                  class="sm-panel">

                @csrf

                <div class="sm-panel-body">
                    <div class="sm-form-grid">

                        <div class="sm-field sm-field-wide">
                            <label class="sm-label">
                                What is wrong? <span>*</span>
                            </label>

                            <input
                                type="text"
                                name="title"
                                required
                                maxlength="200"
                                value="{{ old('title') }}"
                                placeholder="e.g. Desk leg broken, projector will not switch on"
                                class="sm-input @error('title') sm-input-error @enderror"
                            >

                            @error('title')
                                <p class="sm-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm-field">
                            <label class="sm-label">Tag on the item (if it has one)</label>

                            <input
                                type="text"
                                name="asset_tag"
                                maxlength="20"
                                value="{{ old('asset_tag', request('tag')) }}"
                                placeholder="e.g. ICT-0012"
                                class="sm-input"
                            >
                        </div>

                        <div class="sm-field">
                            <label class="sm-label">Where is it</label>

                            <select name="location_id" class="sm-input">
                                <option value="">Not sure</option>

                                @foreach ($locations as $l)
                                    <option
                                        value="{{ $l->id }}"
                                        @selected((int) old('location_id') === (int) $l->id)
                                    >
                                        {{ $l->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm-field">
                            <label class="sm-label">How urgent</label>

                            <select name="priority" class="sm-input">
                                @foreach ($priorities as $k => $l)
                                    <option
                                        value="{{ $k }}"
                                        @selected(old('priority', 'normal') === $k)
                                    >
                                        {{ $l }}
                                    </option>
                                @endforeach
                            </select>

                            <p class="sm-hint">
                                Urgent is for danger to people, or something that stops teaching.
                            </p>

                            @error('priority')
                                <p class="sm-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm-field sm-field-wide">
                            <label class="sm-label">More detail</label>

                            <textarea
                                name="description"
                                rows="4"
                                maxlength="3000"
                                class="sm-input"
                            >{{ old('description') }}</textarea>

                            @error('description')
                                <p class="sm-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm-field sm-field-wide">
                            <label class="sm-label">Photos (optional)</label>

                            <input
                                type="file"
                                name="files[]"
                                multiple
                                accept="image/*"
                                class="sm-input"
                                style="height: auto; padding: 9px 12px;"
                            >

                            @error('files')
                                <p class="sm-error">{{ $message }}</p>
                            @enderror

                            @error('files.*')
                                <p class="sm-error">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </div>

                <div class="sm-form-footer">
                    <button type="submit" class="sm-btn">
                        Send Report
                    </button>
                </div>

            </form>

        </div>
    </div>
</x-app-layout>

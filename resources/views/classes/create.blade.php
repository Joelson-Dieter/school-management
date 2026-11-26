<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Add Class</h1>
                    <p class="sm-subtitle">For example Grade 1, Form 2 or Class 8.</p>
                </div>
                <a href="{{ route('classes.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Classes
                </a>
            </div>

            <div class="sm-narrow">
                <form method="POST" action="{{ route('classes.store') }}" class="sm-panel">
                    @csrf

                    <div class="sm-panel-head">
                        <div>
                            <h2>Class Information</h2>
                            <p>Fields marked with * are required.</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">
                        <div class="sm-field">
                            <label for="name" class="sm-label">Class name <span>*</span></label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}"
                                   placeholder="e.g. Grade 1" required autofocus
                                   class="sm-input @error('name') sm-input-error @enderror">
                            @error('name')
                                <p class="sm-error">{{ $message }}</p>
                            @else
                                <p class="sm-hint">Each class name must be unique.</p>
                            @enderror
                        </div>
                    </div>

                    <div class="sm-form-footer">
                        <a href="{{ route('classes.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                        <button type="submit" class="sm-btn">
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Save Class
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
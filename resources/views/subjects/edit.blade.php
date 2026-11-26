<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Edit Learning Area</h1>
                    <p class="sm-subtitle">Update {{ $subject->name }} ({{ $subject->level_short }}).</p>
                </div>
                <a href="{{ route('subjects.show', $subject) }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back
                </a>
            </div>

            @if ($errors->any())
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        Please fix the following {{ $errors->count() === 1 ? 'error' : 'errors' }}:
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('subjects.update', $subject) }}" class="sm-panel">
                @csrf
                @method('PUT')

                <div class="sm-panel-head">
                    <div>
                        <h2>Learning Area Information</h2>
                        <p>Fields marked with * are required.</p>
                    </div>
                </div>

                <div class="sm-panel-body">
                    @include('subjects._form')
                </div>

                <div class="sm-form-footer">
                    <a href="{{ route('subjects.show', $subject) }}" class="sm-btn sm-btn-outline">Cancel</a>
                    <button type="submit" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Update Learning Area
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
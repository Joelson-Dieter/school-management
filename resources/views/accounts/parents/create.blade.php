<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Add Parent</h1>
                    <p class="sm-subtitle">Create a parent login and link it to their children.</p>
                </div>
                <a href="{{ route('parents.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Parents
                </a>
            </div>

            @include('fees._alerts')

            <form method="POST" action="{{ route('parents.store') }}" class="sm-panel">
                @csrf

                <div class="sm-panel-head">
                    <div>
                        <h2>Parent Information</h2>
                        <p>Fields marked with * are required.</p>
                    </div>
                </div>

                <div class="sm-panel-body">
                    @include('accounts.parents._form')
                </div>

                <div class="sm-form-footer">
                    <a href="{{ route('parents.index') }}" class="sm-btn sm-btn-outline">Cancel</a>
                    <button type="submit" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Create Parent Account
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
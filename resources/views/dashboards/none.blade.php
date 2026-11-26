<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">
            <div class="sm-panel">
                <div class="sm-empty">
                    <h3>Your account is not set up yet</h3>
                    <p>You are signed in as {{ auth()->user()->name }}, but no role has been given to this account.
                       Please ask the school administrator to assign you a role.</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
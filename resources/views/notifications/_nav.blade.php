<div class="sm-tabs no-print">
    <a href="{{ route('notify.messages') }}" class="sm-tab {{ request()->routeIs('notify.messages') ? 'is-active' : '' }}">Messages</a>
    <a href="{{ route('notify.reminders') }}" class="sm-tab {{ request()->routeIs('notify.reminders*') ? 'is-active' : '' }}">Fee Reminders</a>
    @role('admin')
        <a href="{{ route('notify.templates') }}" class="sm-tab {{ request()->routeIs('notify.templates*') ? 'is-active' : '' }}">Message Wording</a>
        <a href="{{ route('notify.settings') }}" class="sm-tab {{ request()->routeIs('notify.settings*', 'notify.test') ? 'is-active' : '' }}">Settings</a>
    @endrole
</div>
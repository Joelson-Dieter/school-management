<div class="sm-tabs no-print">
    <a href="{{ route('stores.index') }}" class="sm-tab {{ request()->routeIs('stores.index') ? 'is-active' : '' }}">Stores</a>
    <a href="{{ route('stores.items') }}" class="sm-tab {{ request()->routeIs('stores.items', 'stores.item', 'stores.item.create', 'stores.item.edit') ? 'is-active' : '' }}">Items</a>
    <a href="{{ route('stores.receipts') }}" class="sm-tab {{ request()->routeIs('stores.receipts', 'stores.receipt', 'stores.receive') ? 'is-active' : '' }}">Deliveries</a>
    <a href="{{ route('stores.issue') }}" class="sm-tab {{ request()->routeIs('stores.issue') ? 'is-active' : '' }}">Issue / Wastage</a>
    <a href="{{ route('stores.takes') }}" class="sm-tab {{ request()->routeIs('stores.take*') ? 'is-active' : '' }}">Stock Take</a>
    <a href="{{ route('feeding.index') }}" class="sm-tab {{ request()->routeIs('feeding.index') ? 'is-active' : '' }}">Feeding</a>
    <a href="{{ route('feeding.service') }}" class="sm-tab {{ request()->routeIs('feeding.service*') ? 'is-active' : '' }}">Meals</a>
    <a href="{{ route('feeding.menu') }}" class="sm-tab {{ request()->routeIs('feeding.menu', 'feeding.recipe*') ? 'is-active' : '' }}">Menu &amp; Recipes</a>
    <a href="{{ route('feeding.enrolment') }}" class="sm-tab {{ request()->routeIs('feeding.enrolment') ? 'is-active' : '' }}">Who Eats</a>
    <a href="{{ route('feeding.forecast') }}" class="sm-tab {{ request()->routeIs('feeding.forecast') ? 'is-active' : '' }}">Forecast</a>
    <a href="{{ route('feeding.report') }}" class="sm-tab {{ request()->routeIs('feeding.report') ? 'is-active' : '' }}">Report</a>
</div>
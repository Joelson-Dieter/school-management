<div class="sm-tabs no-print">
    <a href="{{ route('board.index') }}" class="sm-tab {{ request()->routeIs('board.index') ? 'is-active' : '' }}">Home</a>
    <a href="{{ route('board.documents') }}" class="sm-tab {{ request()->routeIs('board.documents') && ! request('category') ? 'is-active' : '' }}">All Documents</a>
    <a href="{{ route('board.documents', ['category' => 'statement']) }}" class="sm-tab {{ request('category') === 'statement' ? 'is-active' : '' }}">Financial Statements</a>
    <a href="{{ route('board.documents', ['category' => 'report']) }}" class="sm-tab {{ request('category') === 'report' ? 'is-active' : '' }}">Reports</a>
    <a href="{{ route('board.documents', ['category' => 'meeting']) }}" class="sm-tab {{ request('category') === 'meeting' ? 'is-active' : '' }}">Agendas and Minutes</a>
</div>
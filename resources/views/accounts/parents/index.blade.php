<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Parents</h1>
                    <p class="sm-subtitle">Parent and guardian logins, each linked to one or more learners.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('learner-logins.index') }}" class="sm-btn sm-btn-outline">Learner Logins</a>
                    <a href="{{ route('parents.create') }}" class="sm-btn">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        Add Parent
                    </a>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-stats" style="grid-template-columns: repeat(3, 1fr);">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Parent Accounts</p>
                    <p class="sm-stat-value">{{ number_format($stats['parents']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Learners Linked</p>
                    <p class="sm-stat-value">{{ number_format($stats['linked']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Learners Without a Parent</p>
                    <p class="sm-stat-value">{{ number_format($stats['withoutParent']) }}</p>
                </div></div>
            </div>

            <form method="GET" action="{{ route('parents.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1fr auto;">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search by name or email..." class="sm-input">
                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Search</button>
                        @if (request('search'))
                            <a href="{{ route('parents.index') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 820px;">
                        <thead>
                            <tr>
                                <th>Parent</th>
                                <th>Children</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($parents as $parent)
                                @php $children = $links->get($parent->id, collect()); @endphp
                                <tr>
                                    <td>
                                        <div class="sm-student">
                                            <div class="sm-avatar">{{ strtoupper(mb_substr($parent->name, 0, 1)) }}</div>
                                            <div>
                                                <div class="sm-name">{{ $parent->name }}</div>
                                                <div class="sm-meta">{{ $parent->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($children->isEmpty())
                                            <span class="sm-meta">None linked</span>
                                        @else
                                            <div class="sm-chips">
                                                @foreach ($children as $c)
                                                    <span class="sm-chip" title="{{ $c->admission_no }}">
                                                        {{ $c->first_name }} {{ $c->last_name }}
                                                        <small>{{ ucfirst($c->relationship ?? '') }}</small>
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="sm-actions">
                                            <a href="{{ route('parents.edit', $parent) }}" class="sm-btn sm-btn-sm">Edit</a>
                                            <form method="POST" action="{{ route('parents.destroy', $parent) }}"
                                                  onsubmit="return confirm('Delete the account for {{ addslashes($parent->name) }}? The learners are not affected.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3">
                                        <div class="sm-empty">
                                            <h3>No parent accounts yet</h3>
                                            <p>Create a login so parents can follow their child's progress and fees.</p>
                                            <a href="{{ route('parents.create') }}" class="sm-btn">Add Parent</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($parents->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $parents->firstItem() }}</strong> to
                            <strong>{{ $parents->lastItem() }}</strong> of
                            <strong>{{ $parents->total() }}</strong> parents
                        </p>
                        @if ($parents->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $parents->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $parents->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $parents->currentPage() }} of {{ $parents->lastPage() }}</span>
                                <a href="{{ $parents->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $parents->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
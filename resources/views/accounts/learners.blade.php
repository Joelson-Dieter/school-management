<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Learner Logins</h1>
                    <p class="sm-subtitle">Give older learners their own login to see their timetable, results and attendance.</p>
                </div>
                <a href="{{ route('parents.index') }}" class="sm-btn sm-btn-outline">Parents</a>
            </div>

            @include('fees._alerts')

            <div class="sm-stats" style="grid-template-columns: repeat(3, 1fr);">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Active Learners</p>
                    <p class="sm-stat-value">{{ number_format($stats['active']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">With a Login</p>
                    <p class="sm-stat-value">{{ number_format($stats['with']) }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Without a Login</p>
                    <p class="sm-stat-value">{{ number_format($stats['without']) }}</p>
                </div></div>
            </div>

            <form method="GET" action="{{ route('learner-logins.index') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1.6fr 1fr auto;">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search by name or admission number..." class="sm-input">
                    <select name="login" class="sm-input">
                        <option value="">All learners</option>
                        <option value="with" @selected(request('login') === 'with')>With a login</option>
                        <option value="without" @selected(request('login') === 'without')>Without a login</option>
                    </select>
                    <div class="sm-filter-actions">
                        <button type="submit" class="sm-btn">Filter</button>
                        @if (request()->hasAny(['search', 'login']))
                            <a href="{{ route('learner-logins.index') }}" class="sm-btn sm-btn-outline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Learners</h2>
                        <p>Fill in an email and password, then click Create. Passwords are shown as plain text so you can hand them over.</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 980px;">
                        <thead>
                            <tr>
                                <th>Learner</th>
                                <th>Grade</th>
                                <th>Login email</th>
                                <th>Password</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($students as $s)
                                <tr>
                                    <td>
                                        <div class="sm-student">
                                            <div class="sm-avatar">
                                                {{ strtoupper(substr($s->first_name, 0, 1) . substr($s->last_name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="sm-name">{{ $s->full_name }}</div>
                                                <div class="sm-meta">{{ $s->admission_no }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}</td>
                                    <td>
                                        <input type="email" name="email" form="save-{{ $s->id }}" required
                                               value="{{ $s->user?->email }}" placeholder="learner@example.com" class="sm-input">
                                    </td>
                                    <td>
                                        <input type="text" name="password" form="save-{{ $s->id }}" autocomplete="off" minlength="8"
                                               {{ $s->user_id ? '' : 'required' }}
                                               placeholder="{{ $s->user_id ? 'New password (optional)' : 'Min. 8 characters' }}" class="sm-input">
                                    </td>
                                    <td>
                                        <div class="sm-actions">
                                            <button type="submit" form="save-{{ $s->id }}" class="sm-btn sm-btn-sm">
                                                {{ $s->user_id ? 'Save' : 'Create' }}
                                            </button>
                                            @if ($s->user_id)
                                                <button type="submit" form="remove-{{ $s->id }}" class="sm-btn sm-btn-sm sm-btn-outline"
                                                        onclick="return confirm('Remove the login for {{ addslashes($s->full_name) }}?')">Remove</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="sm-empty">
                                            <h3>No learners found</h3>
                                            <p>Try changing your filters.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Row forms live outside the table so they stay valid HTML --}}
                @foreach ($students as $s)
                    <form id="save-{{ $s->id }}" method="POST"
                          action="{{ $s->user_id ? route('learner-logins.update', $s) : route('learner-logins.store', $s) }}">
                        @csrf
                        @if ($s->user_id) @method('PUT') @endif
                    </form>
                    @if ($s->user_id)
                        <form id="remove-{{ $s->id }}" method="POST" action="{{ route('learner-logins.destroy', $s) }}">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endif
                @endforeach

                @if ($students->total() > 0)
                    <div class="sm-footer">
                        <p>
                            Showing <strong>{{ $students->firstItem() }}</strong> to
                            <strong>{{ $students->lastItem() }}</strong> of
                            <strong>{{ $students->total() }}</strong> learners
                        </p>
                        @if ($students->hasPages())
                            <div class="sm-pager">
                                <a href="{{ $students->previousPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $students->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a>
                                <span>Page {{ $students->currentPage() }} of {{ $students->lastPage() }}</span>
                                <a href="{{ $students->nextPageUrl() }}"
                                   class="sm-btn sm-btn-sm sm-btn-outline {{ $students->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
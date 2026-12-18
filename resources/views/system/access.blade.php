<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Access Review</h1>
                    <p class="sm-subtitle">Who can sign in, what each role can reach, and what to tighten.</p>
                </div>
                <div class="sm-header-actions">
                    <form method="POST" action="{{ route('access.weak') }}" onsubmit="return confirm('This takes a few seconds. Continue?')">
                        @csrf
                        <button type="submit" class="sm-btn">Check for Weak Passwords</button>
                    </form>
                </div>
            </div>

            @include('system._nav')
            @include('fees._alerts')

            {{-- Statistics --}}
            <div class="sm-stats">
                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Staff Accounts</p>
                        <p class="sm-stat-value">{{ $stats['staff'] }}</p>
                    </div>
                </div>

                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Active Administrators</p>
                        <p class="sm-stat-value">{{ $stats['admins'] }}</p>
                    </div>
                </div>

                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Disabled Accounts</p>
                        <p class="sm-stat-value">{{ $stats['disabled'] }}</p>
                    </div>
                </div>

                <div class="sm-stat">
                    <div>
                        <p class="sm-stat-label">Parent Accounts</p>
                        <p class="sm-stat-value">{{ number_format($stats['parents']) }}</p>
                    </div>
                </div>
            </div>

            {{-- Findings --}}
            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Findings</h2>
                        <p>Worst first</p>
                    </div>
                </div>

                @foreach ($findings as $f)
                    @php
                        [$label, $badge] = \App\Support\AccessReview::LEVELS[$f['level']];
                    @endphp

                    <div class="sm-board-item">
                        <div style="display: flex; gap: 10px; align-items: flex-start;">
                            <span class="sm-badge {{ $badge }}" style="flex-shrink: 0;">
                                {{ $label }}
                            </span>

                            <div>
                                <strong style="font-size: 14.5px;">
                                    {{ $f['title'] }}
                                </strong>

                                <p class="sm-meta" style="margin: 2px 0 0;">
                                    {{ $f['detail'] }}
                                </p>

                                @if (!empty($f['items']))
                                    <ul style="margin: 8px 0 0; padding-left: 18px; font-size: 13px; color: var(--sm-text);">
                                        @foreach (array_slice($f['items'], 0, 12) as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach

                                        @if (count($f['items']) > 12)
                                            <li>and {{ count($f['items']) - 12 }} more</li>
                                        @endif
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Staff Accounts --}}
            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Staff Accounts</h2>
                        <p>Disable a login when someone leaves. They are signed out at once, and the change is logged.</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 900px;">
                        <thead>
                            <tr>
                                <th>Person</th>
                                <th>Roles</th>
                                <th>Last sign-in</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($staff as $u)
                                <tr style="{{ $u->disabled_at ? 'opacity: .6;' : '' }}">

                                    {{-- Person --}}
                                    <td>
                                        <div class="sm-name">{{ $u->name }}</div>
                                        <div class="sm-meta">{{ $u->email }}</div>
                                    </td>

                                    {{-- Roles --}}
                                    <td>
                                        @forelse ($u->roles as $r)
                                            <span
                                                class="sm-badge {{ in_array($r->name, ['admin', 'bursar', 'headteacher'], true) ? 'sm-badge-active' : 'sm-badge-transferred' }}"
                                                style="margin-right: 3px;"
                                            >
                                                {{ ucfirst($r->name) }}
                                            </span>
                                        @empty
                                            <span class="sm-meta">No role assigned</span>
                                        @endforelse
                                    </td>

                                    {{-- Last sign-in --}}
                                    <td>
                                        @if ($u->last_login_at)
                                            {{ \Illuminate\Support\Carbon::parse($u->last_login_at)->format('d M Y, H:i') }}
                                        @else
                                            Never
                                        @endif

                                        <div class="sm-meta">
                                            {{ $u->last_login_ip ?: 'IP not recorded' }}
                                        </div>
                                    </td>

                                    {{-- Account status --}}
                                    <td>
                                        @if ($u->disabled_at)
                                            <span class="sm-badge sm-badge-suspended">Disabled</span>
                                        @elseif ($u->email_verified_at)
                                            <span class="sm-badge sm-badge-graduated">Active</span>
                                        @else
                                            <span class="sm-badge sm-badge-transferred">Unverified</span>
                                        @endif
                                    </td>

                                    {{-- Enable / Disable --}}
                                    <td>
                                        @if ($u->id !== auth()->id())
                                            <form
                                                method="POST"
                                                action="{{ route('access.toggle', $u) }}"
                                                onsubmit="return confirm(@js(($u->disabled_at ? 'Allow' : 'Disable') . ' ' . $u->name . '?'))"
                                            >
                                                @csrf

                                                <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">
                                                    {{ $u->disabled_at ? 'Enable' : 'Disable' }}
                                                </button>
                                            </form>
                                        @endif
                                    </td>

                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 25px;">
                                        No staff accounts found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Access Matrix --}}
            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Who Can Reach What</h2>
                        <p>Built from the system's real routes. Pages that further limit teachers to their own data are checked inside the page and are not shown here.</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 900px;">
                        <thead>
                            <tr>
                                <th>Area</th>

                                @foreach ($roles as $role)
                                    <th style="text-align: center;">
                                        {{ ucfirst($role) }}
                                    </th>
                                @endforeach

                                <th>Pages</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($matrix['rows'] as $row)
                                <tr>
                                    <td>
                                        <strong>/{{ $row['area'] }}</strong>
                                        <div class="sm-meta">
                                            {{ implode(', ', $row['examples']) }}
                                        </div>
                                    </td>

                                    @foreach ($roles as $role)
                                        <td style="text-align: center; color: var(--sm-primary); font-weight: 800;">
                                            {!! in_array($role, $row['roles'], true) ? '&#10003;' : '' !!}
                                        </td>
                                    @endforeach

                                    <td>{{ $row['count'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);">

                    <p class="sm-detail-label" style="margin-bottom: 6px;">
                        Open to any signed-in user (no role needed)
                    </p>

                    @forelse ($matrix['any_user'] as $row)
                        <div class="sm-kv">
                            <span>/{{ $row['area'] }}</span>
                            <span class="sm-meta">
                                {{ $row['count'] }} pages, for example {{ implode(', ', $row['examples']) }}
                            </span>
                        </div>
                    @empty
                        <p class="sm-meta" style="margin: 0;">None.</p>
                    @endforelse

                    <p class="sm-detail-label" style="margin: 18px 0 6px;">
                        Public: no sign-in needed
                    </p>

                    @foreach ($matrix['public'] as $row)
                        <div class="sm-kv">
                            <span>{{ $row['area'] }}</span>
                            <span class="sm-meta">
                                {{ $row['count'] }}, for example {{ implode(', ', $row['examples']) }}
                            </span>
                        </div>
                    @endforeach

                    <p class="sm-hint" style="margin-top: 10px;">
                        Expected here: the home page, login and password reset pages, and the payment and SMS callback addresses (protected by a secret in the address). Anything else deserves a question.
                    </p>
                </div>
            </div>

            {{-- Registration Guidance --}}
            <div class="sm-howto">
                <strong>Closing public registration.</strong>
                Open <code>routes/auth.php</code> and comment out the two lines for <code>register</code> inside the guest group
                (<code>Route::get('register', ...)</code> and <code>Route::post('register', ...)</code>),
                then run <code>php artisan route:clear</code>.
                Accounts are created by an administrator under Accounts.
            </div>

        </div>
    </div>
</x-app-layout>

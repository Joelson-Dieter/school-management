<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'School Management') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    {{-- Restore the collapsed state before first paint (prevents a flash) --}}
    <script>
        try {
            if (localStorage.getItem('sb-collapsed') === '1' && window.innerWidth >= 1024) {
                document.documentElement.classList.add('sb-collapsed');
            }
        } catch (e) {}
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --sb-w: 264px;
            --sb-w-collapsed: 76px;
            --sb-primary: #043f77;
            --sb-primary-dark: #032f58;
            --sb-tint: #e8f0f8;
            --sb-text: #0f1b2d;
            --sb-muted: #5b6b7e;
            --sb-border: #dde4ec;
        }

        body { margin: 0; background: #fff; color: var(--sb-text); font-family: 'Figtree', ui-sans-serif, system-ui, sans-serif; }
        html.sb-open body { overflow: hidden; }

        /* ---------- Sidebar shell ---------- */
        .sb { position: fixed; top: 0; left: 0; bottom: 0; width: var(--sb-w); background: #fff;
            border-right: 1px solid var(--sb-border); display: flex; flex-direction: column; z-index: 40;
            transition: width .22s ease, transform .22s ease; }
        .sb * { box-sizing: border-box; }

        /* ---------- Top (brand) ---------- */
        .sb-top { position: relative; display: flex; align-items: center; gap: 12px; height: 72px; padding: 0 18px;
            border-bottom: 1px solid var(--sb-border); flex-shrink: 0; }
        .sb-logo { width: 40px; height: 40px; border-radius: 10px; background: var(--sb-primary); color: #fff;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .sb-logo svg { width: 22px; height: 22px; }
        .sb-brand { min-width: 0; line-height: 1.2; white-space: nowrap; }
        .sb-brand strong { display: block; font-size: 15px; font-weight: 700; color: var(--sb-text); }
        .sb-brand span { font-size: 12px; color: var(--sb-muted); }

        .sb-collapse { position: absolute; top: 26px; right: -13px; width: 26px; height: 26px; border-radius: 50%;
            background: #fff; border: 1px solid var(--sb-border); color: var(--sb-primary); cursor: pointer;
            display: flex; align-items: center; justify-content: center; padding: 0;
            box-shadow: 0 2px 6px rgba(15, 27, 45, .12); transition: background .15s ease, color .15s ease; }
        .sb-collapse:hover { background: var(--sb-primary); color: #fff; }
        .sb-collapse svg { width: 14px; height: 14px; transition: transform .22s ease; }

        /* ---------- Navigation ---------- */
        .sb-nav { flex: 1; overflow-y: auto; overflow-x: hidden; padding: 16px 14px; }
        .sb-label { margin: 18px 10px 8px; font-size: 11px; font-weight: 700; letter-spacing: .8px;
            text-transform: uppercase; color: #8a97a8; white-space: nowrap; }
        .sb-label:first-child { margin-top: 0; }

        .sb-link { display: flex; align-items: center; gap: 12px; width: 100%; padding: 11px 12px; margin-bottom: 4px;
            border: none; border-radius: 10px; background: transparent; color: var(--sb-text); cursor: pointer;
            font-family: inherit; font-size: 14px; font-weight: 600; text-decoration: none; text-align: left;
            transition: background .15s ease, color .15s ease; }
        .sb-link:hover { background: var(--sb-tint); color: var(--sb-primary); }
        .sb-link .sb-ico { width: 20px; height: 20px; flex-shrink: 0; }
        .sb-link .sb-text { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sb-link.is-active { background: var(--sb-primary); color: #fff; }
        .sb-link.is-active:hover { background: var(--sb-primary-dark); color: #fff; }
        .sb-link.is-parent { background: var(--sb-tint); color: var(--sb-primary); }

        .sb-chevron { width: 16px; height: 16px; flex-shrink: 0; transition: transform .2s ease; }
        .sb-group.open > .sb-link .sb-chevron { transform: rotate(180deg); }

        .sb-sub { max-height: 0; overflow: hidden; transition: max-height .25s ease; margin-left: 22px;
            border-left: 2px solid var(--sb-border); }
        .sb-group.open > .sb-sub { max-height: 400px; margin-bottom: 4px; }
        .sb-sub a { display: block; padding: 9px 12px 9px 16px; margin: 2px 0 2px 8px; border-radius: 8px;
            font-size: 13px; font-weight: 600; color: var(--sb-muted); text-decoration: none; white-space: nowrap;
            transition: background .15s ease, color .15s ease; }
        .sb-sub a:hover { background: var(--sb-tint); color: var(--sb-primary); }
        .sb-sub a.is-active { background: var(--sb-tint); color: var(--sb-primary); }

        /* ---------- Footer ---------- */
        .sb-footer { flex-shrink: 0; padding: 14px; border-top: 1px solid var(--sb-border); background: #fff; }
        .sb-user { display: flex; align-items: center; gap: 12px; padding: 8px; border-radius: 10px; text-decoration: none;
            transition: background .15s ease; }
        .sb-user:hover { background: var(--sb-tint); }
        .sb-avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--sb-primary); color: #fff;
            display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; flex-shrink: 0; }
        .sb-user-info { min-width: 0; line-height: 1.3; }
        .sb-user-info strong { display: block; font-size: 14px; font-weight: 700; color: var(--sb-text);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sb-user-info span { font-size: 12px; color: var(--sb-muted); text-transform: capitalize; }

        .sb-logout { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 10px;
            padding: 10px 12px; background: #fff; color: var(--sb-primary); border: 1px solid var(--sb-primary);
            border-radius: 10px; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer;
            transition: background .15s ease, color .15s ease; }
        .sb-logout:hover { background: var(--sb-primary); color: #fff; }
        .sb-logout svg { width: 18px; height: 18px; flex-shrink: 0; }
        .sb-copy { margin: 12px 0 0; text-align: center; font-size: 11px; color: #8a97a8; white-space: nowrap; }

        /* ---------- Main area ---------- */
        .sb-main { margin-left: var(--sb-w); min-height: 100vh; transition: margin-left .22s ease; }
        .sb-topbar { display: none; }
        .sb-pageheader { background: #fff; border-bottom: 1px solid var(--sb-border); padding: 18px 24px; }
        .sb-overlay { display: none; }

        /* ---------- Desktop: collapsed (icon-only) ---------- */
        @media (min-width: 1024px) {
            html.sb-collapsed { --sb-w: var(--sb-w-collapsed); }
            html.sb-collapsed .sb-brand,
            html.sb-collapsed .sb-label,
            html.sb-collapsed .sb-link .sb-text,
            html.sb-collapsed .sb-chevron,
            html.sb-collapsed .sb-sub,
            html.sb-collapsed .sb-user-info,
            html.sb-collapsed .sb-logout .sb-text,
            html.sb-collapsed .sb-copy { display: none; }
            html.sb-collapsed .sb-top { justify-content: center; padding: 0; }
            html.sb-collapsed .sb-nav { padding: 16px 12px; }
            html.sb-collapsed .sb-link { justify-content: center; padding: 12px 0; }
            html.sb-collapsed .sb-user { justify-content: center; padding: 8px 0; }
            html.sb-collapsed .sb-logout { padding: 10px 0; }
            html.sb-collapsed .sb-collapse svg { transform: rotate(180deg); }
        }

        /* ---------- Mobile / tablet: off-canvas ---------- */
        @media (max-width: 1023px) {
            .sb { transform: translateX(-100%); width: 280px; box-shadow: none; }
            html.sb-open .sb { transform: translateX(0); box-shadow: 0 0 40px rgba(15, 27, 45, .25); }
            .sb-collapse { display: none; }
            .sb-main { margin-left: 0; }

            .sb-topbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; height: 60px;
                padding: 0 16px; background: #fff; border-bottom: 1px solid var(--sb-border);
                position: sticky; top: 0; z-index: 20; }
            .sb-menu-btn { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px;
                border-radius: 10px; border: 1px solid var(--sb-border); background: #fff; color: var(--sb-primary);
                cursor: pointer; padding: 0; }
            .sb-menu-btn svg { width: 22px; height: 22px; }
            .sb-topbar-brand { display: flex; align-items: center; gap: 10px; font-size: 15px; font-weight: 700; color: var(--sb-text); }
            .sb-topbar-brand .sb-logo { width: 32px; height: 32px; border-radius: 8px; }
            .sb-topbar-brand .sb-logo svg { width: 18px; height: 18px; }
            .sb-topbar .sb-avatar { width: 36px; height: 36px; font-size: 13px; }

            .sb-overlay { display: block; position: fixed; inset: 0; background: rgba(15, 27, 45, .45); z-index: 30;
                opacity: 0; pointer-events: none; transition: opacity .22s ease; }
            html.sb-open .sb-overlay { opacity: 1; pointer-events: auto; }
        }
    </style>
</head>

<body>
    @php
        $authUser = auth()->user();
        $initials = strtoupper(
            collect(explode(' ', trim($authUser->name)))->filter()->take(2)
                ->map(fn ($w) => mb_substr($w, 0, 1))->implode('')
        );
        $roleName = $authUser->getRoleNames()->first() ?? 'user';

        $studentsOpen = request()->routeIs('students.*', 'learners.*', 'promotion.*');
        $feesOpen     = request()->routeIs('fees.*', 'fee-structures.*', 'fee-items.*', 'invoices.*', 'payments.*');
        $libraryOpen  = request()->routeIs('library.index', 'library.books.*', 'library.categories.*', 'library.book-copies.*', 'library.book-loans.*');
    @endphp

    <div class="sb-overlay" id="sbOverlay"></div>

    {{-- ================= SIDEBAR ================= --}}
    <aside class="sb" id="sidebar" aria-label="Main navigation">

        {{-- Top: brand --}}
        <div class="sb-top">
            <div class="sb-logo">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0v6m-7-8.5V17l7 3 7-3v-5.5" />
                </svg>
            </div>
            <div class="sb-brand">
                <strong>{{ config('app.name', 'School Management') }}</strong>
                <span>{{ ucfirst($roleName) }} Portal</span>
            </div>

            <button type="button" class="sb-collapse" id="sbCollapse" aria-label="Collapse or expand sidebar" title="Collapse / expand">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="sb-nav">

            <div class="sb-label">Main</div>

            <a href="{{ route('dashboard') }}" title="Dashboard"
               class="sb-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span class="sb-text">Dashboard</span>
            </a>

            {{-- ===== Administrators ===== --}}
            @role('admin')
                <div class="sb-label">Academics</div>

                <div class="sb-group {{ $studentsOpen ? 'open' : '' }}">
                    <button type="button" data-sb-group aria-expanded="{{ $studentsOpen ? 'true' : 'false' }}" title="Students"
                            class="sb-link {{ $studentsOpen ? 'is-parent' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 1a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span class="sb-text">Students</span>
                        <svg class="sb-chevron" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="sb-sub">
                        <a href="{{ route('students.index') }}"
                           class="{{ request()->routeIs('students.index', 'students.show', 'students.edit') ? 'is-active' : '' }}">
                            All Students
                        </a>
                        <a href="{{ route('students.create') }}"
                           class="{{ request()->routeIs('students.create') ? 'is-active' : '' }}">
                            Add Student
                        </a>
                        <a href="{{ route('learners.import') }}"
                           class="{{ request()->routeIs('learners.*') ? 'is-active' : '' }}">
                            Import Learners
                        </a>
                        <a href="{{ route('promotion.index') }}"
                           class="{{ request()->routeIs('promotion.*') ? 'is-active' : '' }}">
                            Class Promotion
                        </a>
                    </div>
                </div>

                <a href="{{ route('classes.index') }}" title="Classes & Sections"
                   class="sb-link {{ request()->routeIs('classes.*', 'sections.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span class="sb-text">Classes &amp; Sections</span>
                </a>

                <a href="{{ route('teachers.index') }}" title="Teachers"
                   class="sb-link {{ request()->routeIs('teachers.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                    </svg>
                    <span class="sb-text">Teachers</span>
                </a>

                <a href="{{ route('subjects.index') }}" title="Learning Areas"
                   class="sb-link {{ request()->routeIs('subjects.*', 'strands.*', 'sub-strands.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5c1.7 0 3.3.5 4.5 1.25v13C19.8 18.5 18.2 18 16.5 18c-1.7 0-3.3.5-4.5 1.25" />
                    </svg>
                    <span class="sb-text">Learning Areas</span>
                </a>

                <a href="{{ route('assignments.index') }}" title="Teacher Assignments"
                   class="sb-link {{ request()->routeIs('assignments.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    <span class="sb-text">Teacher Assignments</span>
                </a>

                {{-- ===== Library ===== --}}
                <div class="sb-group {{ $libraryOpen ? 'open' : '' }}">
                    <button type="button" data-sb-group
                            aria-expanded="{{ $libraryOpen ? 'true' : 'false' }}"
                            title="Library"
                            class="sb-link {{ $libraryOpen ? 'is-parent' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M4 19.5A2.5 2.5 0 016.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z" />
                        </svg>
                        <span class="sb-text">Library</span>
                        <svg class="sb-chevron" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div class="sb-sub">
                        <a href="{{ route('library.index') }}"
                           class="{{ request()->routeIs('library.index') ? 'is-active' : '' }}">
                            Library Dashboard
                        </a>
                        <a href="{{ route('library.books.index') }}"
                           class="{{ request()->routeIs('library.books.*') ? 'is-active' : '' }}">
                            Books
                        </a>
                        <a href="{{ route('library.categories.index') }}"
                           class="{{ request()->routeIs('library.categories.*') ? 'is-active' : '' }}">
                            Book Categories
                        </a>
                        <a href="{{ route('library.book-copies.index') }}"
                           class="{{ request()->routeIs('library.book-copies.*') ? 'is-active' : '' }}">
                            Book Copies
                        </a>
                        <a href="{{ route('library.book-loans.index') }}"
                           class="{{ request()->routeIs('library.book-loans.*') ? 'is-active' : '' }}">
                            Book Loans
                        </a>
                    </div>
                </div>
            @endrole

            {{-- ===== Administrators and teachers ===== --}}
            @hasanyrole('admin|teacher')
                <div class="sb-label">Teaching</div>

                <a href="{{ route('assessments.index') }}" title="CBC Assessment"
                   class="sb-link {{ request()->routeIs('assessments.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.6-3.4a2 2 0 010 2.8l-9 9a2 2 0 01-2.8 0l-4-4a2 2 0 112.8-2.8L9 15.2l7.6-7.6a2 2 0 012.8 0z" />
                    </svg>
                    <span class="sb-text">CBC Assessment</span>
                </a>

                <a href="{{ route('reports.index') }}" title="Report Cards"
                   class="sb-link {{ request()->routeIs('reports.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="sb-text">Report Cards</span>
                </a>

                <a href="{{ route('attendance.index') }}" title="Attendance"
                   class="sb-link {{ request()->routeIs('attendance.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span class="sb-text">Attendance</span>
                </a>

                <a href="{{ route('timetable.index') }}" title="Timetable"
                   class="sb-link {{ request()->routeIs('timetable.index', 'timetable.save', 'periods.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="sb-text">Timetable</span>
                </a>

                @role('teacher')
                    <a href="{{ route('timetable.teacher') }}" title="My Timetable"
                       class="sb-link {{ request()->routeIs('timetable.teacher') ? 'is-active' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span class="sb-text">My Timetable</span>
                    </a>
                @endrole
            @endhasanyrole

            {{-- ===== Headteacher ===== --}}
            @role('headteacher')
                <div class="sb-label">School</div>

                <a href="{{ route('reports.index') }}" title="Report Cards"
                   class="sb-link {{ request()->routeIs('reports.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="sb-text">Report Cards</span>
                </a>

                <a href="{{ route('attendance.index') }}" title="Attendance"
                   class="sb-link {{ request()->routeIs('attendance.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span class="sb-text">Attendance</span>
                </a>
            @endrole

            {{-- ===== Performance analysis ===== --}}
            @hasanyrole('admin|headteacher|teacher')
                <div class="sb-label">Insights</div>

                <a href="{{ route('analysis.index') }}" title="Performance"
                   class="sb-link {{ request()->routeIs('analysis.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span class="sb-text">Performance</span>
                </a>
            @endhasanyrole
            {{-- ===== Finance and expenses ===== --}}
            @hasanyrole('admin|headteacher|bursar')
                @php $financeOpen = request()->routeIs('finance.*', 'expenses.*', 'vendors.*', 'budgets.*', 'requisitions.*', 'income.*', 'payers.*', 'capitation.*', 'payroll.*', 'employees.*', 'payslips.show', 'recurring.*', 'statements.*'); @endphp

                <div class="sb-label">Finance</div>

                <div class="sb-group {{ $financeOpen ? 'open' : '' }}">
                    <button type="button" data-sb-group aria-expanded="{{ $financeOpen ? 'true' : 'false' }}" title="Expenses"
                            class="sb-link {{ $financeOpen ? 'is-parent' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span class="sb-text">Expenses</span>
                        <svg class="sb-chevron" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                    <div class="sb-sub">
                        <a href="{{ route('finance.overview') }}" class="{{ request()->routeIs('finance.overview') ? 'is-active' : '' }}">Finance Overview</a>
                        <a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.index', 'expenses.show', 'expenses.create', 'expenses.edit') ? 'is-active' : '' }}">Expenses</a>
                        <a href="{{ route('income.index') }}" class="{{ request()->routeIs('income.*', 'capitation.*') ? 'is-active' : '' }}">Other Income</a>
                        <a href="{{ route('payers.index') }}" class="{{ request()->routeIs('payers.*') ? 'is-active' : '' }}">Donors &amp; Clients</a>
                        <a href="{{ route('payroll.index') }}" class="{{ request()->routeIs('payroll.*', 'employees.*', 'payslips.show') ? 'is-active' : '' }}">Payroll</a>
                        @php $recurringDue = \App\Support\Recurring::counts()['due']; @endphp
                        <a href="{{ route('recurring.index') }}" class="{{ request()->routeIs('recurring.*') ? 'is-active' : '' }}">Recurring @if ($recurringDue > 0)<span style="margin-left: 6px; padding: 1px 7px; border-radius: 999px; background: var(--sm-primary); color: #fff; font-size: 11px; font-weight: 700;">{{ $recurringDue }}</span>@endif</a>
                        <a href="{{ route('requisitions.index') }}" class="{{ request()->routeIs('requisitions.*') ? 'is-active' : '' }}">Requisitions</a>
                        <a href="{{ route('vendors.index') }}" class="{{ request()->routeIs('vendors.*') ? 'is-active' : '' }}">Vendors</a>
                        <a href="{{ route('budgets.index') }}" class="{{ request()->routeIs('budgets.*') ? 'is-active' : '' }}">Budgets</a>
                        <a href="{{ route('finance.cashbook') }}" class="{{ request()->routeIs('finance.cashbook') ? 'is-active' : '' }}">Cash Book</a>
                        <a href="{{ route('statements.index') }}" class="{{ request()->routeIs('statements.*') ? 'is-active' : '' }}">Financial Statements</a>
                        <a href="{{ route('expenses.categories') }}" class="{{ request()->routeIs('expenses.categories*') ? 'is-active' : '' }}">Categories</a>
                    </div>
                </div>
            @endhasanyrole

            @role('teacher')
                <a href="{{ route('requisitions.index') }}" title="Requests for materials"
                   class="sb-link {{ request()->routeIs('requisitions.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                    <span class="sb-text">Request Materials</span>
                </a>
            @endrole
            {{-- ===== My payslips (staff linked to an employee record) ===== --}}
            @hasanyrole('admin|headteacher|bursar|teacher')
                @if (\App\Models\Employee::where('user_id', auth()->id())->exists())
                    <a href="{{ route('payslips.mine') }}" title="My Payslips"
                       class="sb-link {{ request()->routeIs('payslips.mine*') ? 'is-active' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" /></svg>
                        <span class="sb-text">My Payslips</span>
                    </a>
                @endif
            @endhasanyrole
            {{-- ===== Assets and maintenance ===== --}}
            @hasanyrole('admin|headteacher|bursar|storekeeper|maintenance')
                @php
                    $assetOpen = request()->routeIs('assets.*', 'maintenance.*');
                    $assetSnap = \App\Support\Assets\Assets::snapshot();
                    $assetBadge = $assetSnap['jobs_new'] + $assetSnap['disposals'];
                @endphp

                <div class="sb-label">Assets</div>

                <div class="sb-group {{ $assetOpen ? 'open' : '' }}">
                    <button type="button" data-sb-group aria-expanded="{{ $assetOpen ? 'true' : 'false' }}" title="Assets and maintenance" class="sb-link {{ $assetOpen ? 'is-parent' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                        <span class="sb-text">Assets &amp; Maintenance</span>
                        @if ($assetBadge > 0)<span class="sb-text" style="margin-left: auto; min-width: 20px; padding: 1px 7px; border-radius: 999px; background: var(--sm-primary); color: #fff; font-size: 11px; font-weight: 700; text-align: center;">{{ $assetBadge }}</span>@endif
                        <svg class="sb-chevron" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                    <div class="sb-sub">
                        <a href="{{ route('assets.index') }}" class="{{ request()->routeIs('assets.index', 'assets.show', 'assets.create', 'assets.edit') ? 'is-active' : '' }}">Asset Register</a>
                        <a href="{{ route('maintenance.index') }}" class="{{ request()->routeIs('maintenance.index', 'maintenance.show') ? 'is-active' : '' }}">Maintenance</a>
                        <a href="{{ route('maintenance.create') }}" class="{{ request()->routeIs('maintenance.create') ? 'is-active' : '' }}">Report a Problem</a>
                        @hasanyrole('admin|bursar|storekeeper')<a href="{{ route('maintenance.plans') }}" class="{{ request()->routeIs('maintenance.plans') ? 'is-active' : '' }}">Service Plans</a>@endhasanyrole
                        <a href="{{ route('assets.verify') }}" class="{{ request()->routeIs('assets.verify*') ? 'is-active' : '' }}">Verification</a>
                        <a href="{{ route('assets.report') }}" class="{{ request()->routeIs('assets.report') ? 'is-active' : '' }}">Asset Report</a>
                        @hasanyrole('admin|bursar|storekeeper')<a href="{{ route('assets.setup') }}" class="{{ request()->routeIs('assets.setup') ? 'is-active' : '' }}">Setup</a>@endhasanyrole
                    </div>
                </div>
            @endhasanyrole

            @hasanyrole('teacher|counsellor|fundraiser')
                <a href="{{ route('maintenance.create') }}" title="Report a Problem" class="sb-link {{ request()->routeIs('maintenance.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    <span class="sb-text">Report a Problem</span>
                </a>
            @endhasanyrole
            {{-- ===== Transport ===== --}}
            {{-- ===== School calendar ===== --}}
            <a href="{{ route('calendar.index') }}" title="School Calendar" class="sb-link {{ request()->routeIs('calendar.*') ? 'is-active' : '' }}">
                <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                <span class="sb-text">School Calendar</span>
            </a>
            @role('driver')
                <a href="{{ route('transport.driver') }}" title="My Trips" class="sb-link {{ request()->routeIs('transport.driver', 'transport.trips.show', 'transport.incidents.create') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8m-8 4h8m-6 8h4M5 3h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2zm2 14v2m10-2v2" /></svg>
                    <span class="sb-text">My Trips</span>
                </a>
            @endrole

            @hasanyrole('admin|headteacher|bursar|transport')
                @php $tSnap = \App\Support\Transport\Transport::snapshot(); $tBadge = $tSnap['pending'] + $tSnap['incidents'] + $tSnap['blocked'] + $tSnap['expired']; @endphp
                <a href="{{ route('transport.index') }}" title="Transport" class="sb-link {{ request()->routeIs('transport.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8m-8 4h8m-6 8h4M5 3h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2zm2 14v2m10-2v2" /></svg>
                    <span class="sb-text">Transport</span>
                    @if ($tBadge > 0)<span class="sb-text" style="margin-left: auto; min-width: 20px; padding: 1px 7px; border-radius: 999px; background: var(--sm-primary); color: #fff; font-size: 11px; font-weight: 700; text-align: center;">{{ $tBadge }}</span>@endif
                </a>
            @endhasanyrole
            {{-- ===== Board ===== --}}
            @role('board')
                <a href="{{ route('board.index') }}" title="Board Portal" class="sb-link {{ request()->routeIs('board.index') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                    <span class="sb-text">Board Portal</span>
                </a>
                <a href="{{ route('board.documents') }}" title="Documents" class="sb-link {{ request()->routeIs('board.documents') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    <span class="sb-text">Board Documents</span>
                </a>
            @endrole

            @hasanyrole('admin|headteacher')
                <div class="sb-label">Board</div>
                <a href="{{ route('board.admin') }}" title="Board Documents" class="sb-link {{ request()->routeIs('board.admin*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                    <span class="sb-text">Board Documents</span>
                </a>
                <a href="{{ route('board.members') }}" title="Board Members" class="sb-link {{ request()->routeIs('board.members*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    <span class="sb-text">Board Members</span>
                </a>
            @endhasanyrole
            {{-- ===== Donors and sponsorship ===== --}}
            @hasanyrole('admin|headteacher|bursar|fundraiser')
                @php
                    $donorOpen = request()->routeIs('donors.*', 'pledges.*', 'campaigns.*', 'sponsor.*');
                    $sponsorSnap = \App\Support\Donors\Sponsors::snapshot();
                    $donorBadge = $sponsorSnap['proposed'] + \App\Models\Income::whereNotNull('pledge_id')->whereIn('status', ['expected', 'partial'])->whereDate('due_date', '<', today())->count();
                @endphp

                <div class="sb-label">Donors</div>

                <div class="sb-group {{ $donorOpen ? 'open' : '' }}">
                    <button type="button" data-sb-group aria-expanded="{{ $donorOpen ? 'true' : 'false' }}" title="Donors and sponsors" class="sb-link {{ $donorOpen ? 'is-parent' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span class="sb-text">Donors &amp; Sponsors</span>
                        @if ($donorBadge > 0)<span class="sb-text" style="margin-left: auto; min-width: 20px; padding: 1px 7px; border-radius: 999px; background: var(--sm-primary); color: #fff; font-size: 11px; font-weight: 700; text-align: center;">{{ $donorBadge }}</span>@endif
                        <svg class="sb-chevron" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                    <div class="sb-sub">
                        <a href="{{ route('donors.index') }}" class="{{ request()->routeIs('donors.index', 'donors.show', 'donors.create', 'donors.edit') ? 'is-active' : '' }}">Donors</a>
                        <a href="{{ route('pledges.index') }}" class="{{ request()->routeIs('pledges.*') ? 'is-active' : '' }}">Pledges</a>
                        <a href="{{ route('campaigns.index') }}" class="{{ request()->routeIs('campaigns.*') ? 'is-active' : '' }}">Campaigns</a>
                        <a href="{{ route('sponsor.index') }}" class="{{ request()->routeIs('sponsor.index', 'sponsor.show', 'sponsor.create', 'sponsor.programmes.*') ? 'is-active' : '' }}">Sponsorship</a>
                        <a href="{{ route('sponsor.dues') }}" class="{{ request()->routeIs('sponsor.dues', 'sponsor.payment') ? 'is-active' : '' }}">Sponsor Dues</a>
                        <a href="{{ route('donors.report') }}" class="{{ request()->routeIs('donors.report') ? 'is-active' : '' }}">Fundraising Report</a>
                    </div>
                </div>
            @endhasanyrole
            {{-- ===== Stores and feeding ===== --}}
            @hasanyrole('admin|headteacher|bursar|storekeeper')
                @php
                    $storesOpen = request()->routeIs('stores.*', 'feeding.*');
                    $storeAlerts = \App\Support\Stores\Stock::snapshot();
                    $storeBadge = $storeAlerts['low'] + $storeAlerts['expiring'];
                @endphp

                <div class="sb-label">Stores</div>

                <div class="sb-group {{ $storesOpen ? 'open' : '' }}">
                    <button type="button" data-sb-group aria-expanded="{{ $storesOpen ? 'true' : 'false' }}" title="Stores and feeding" class="sb-link {{ $storesOpen ? 'is-parent' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                        <span class="sb-text">Stores &amp; Feeding</span>
                        @if ($storeBadge > 0)<span class="sb-text" style="margin-left: auto; min-width: 20px; padding: 1px 7px; border-radius: 999px; background: var(--sm-primary); color: #fff; font-size: 11px; font-weight: 700; text-align: center;">{{ $storeBadge }}</span>@endif
                        <svg class="sb-chevron" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                    <div class="sb-sub">
                        <a href="{{ route('stores.index') }}" class="{{ request()->routeIs('stores.index') ? 'is-active' : '' }}">Stores Overview</a>
                        <a href="{{ route('stores.items') }}" class="{{ request()->routeIs('stores.item*', 'stores.categories*') ? 'is-active' : '' }}">Stock Items</a>
                        <a href="{{ route('stores.receipts') }}" class="{{ request()->routeIs('stores.receipt*', 'stores.receive*') ? 'is-active' : '' }}">Deliveries</a>
                        <a href="{{ route('stores.issue') }}" class="{{ request()->routeIs('stores.issue*') ? 'is-active' : '' }}">Issue / Wastage</a>
                        <a href="{{ route('stores.takes') }}" class="{{ request()->routeIs('stores.take*') ? 'is-active' : '' }}">Stock Take</a>
                        <a href="{{ route('feeding.index') }}" class="{{ request()->routeIs('feeding.index') ? 'is-active' : '' }}">Feeding Overview</a>
                        <a href="{{ route('feeding.service') }}" class="{{ request()->routeIs('feeding.service*') ? 'is-active' : '' }}">Meals Served</a>
                        <a href="{{ route('feeding.menu') }}" class="{{ request()->routeIs('feeding.menu', 'feeding.recipe*') ? 'is-active' : '' }}">Menu &amp; Recipes</a>
                        <a href="{{ route('feeding.enrolment') }}" class="{{ request()->routeIs('feeding.enrolment*') ? 'is-active' : '' }}">Who Eats</a>
                        <a href="{{ route('feeding.forecast') }}" class="{{ request()->routeIs('feeding.forecast') ? 'is-active' : '' }}">Forecast</a>
                        <a href="{{ route('feeding.report') }}" class="{{ request()->routeIs('feeding.report') ? 'is-active' : '' }}">Feeding Report</a>
                    </div>
                </div>
            @endhasanyrole
            @role('teacher')
                <a href="{{ route('freeze.index') }}" title="Report Corrections" class="sb-link {{ request()->routeIs('freeze.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                    <span class="sb-text">Report Corrections</span>
                </a>
            @endrole
            {{-- ===== Learner welfare ===== --}}
            @hasanyrole('admin|headteacher|bursar|teacher|counsellor')
                @php
                    $welfareOpen = request()->routeIs('welfare.*', 'concerns.*', 'cases.*');
                    $welfareTeam = \App\Support\Welfare\Access::team(auth()->user());
                    $welfareBadge = $welfareTeam ? \App\Support\Welfare\Welfare::snapshot(auth()->user())['untriaged'] : 0;
                @endphp

                <div class="sb-label">Welfare</div>

                <div class="sb-group {{ $welfareOpen ? 'open' : '' }}">
                    <button type="button" data-sb-group aria-expanded="{{ $welfareOpen ? 'true' : 'false' }}" title="Learner welfare" class="sb-link {{ $welfareOpen ? 'is-parent' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" /></svg>
                        <span class="sb-text">Learner Welfare</span>
                        @if ($welfareBadge > 0)<span class="sb-text" style="margin-left: auto; min-width: 20px; padding: 1px 7px; border-radius: 999px; background: var(--sm-primary); color: #fff; font-size: 11px; font-weight: 700; text-align: center;">{{ $welfareBadge }}</span>@endif
                        <svg class="sb-chevron" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                    <div class="sb-sub">
                        @if ($welfareTeam)
                            <a href="{{ route('welfare.index') }}" class="{{ request()->routeIs('welfare.index') ? 'is-active' : '' }}">Overview</a>
                            <a href="{{ route('concerns.index') }}" class="{{ request()->routeIs('concerns.index') ? 'is-active' : '' }}">Concerns</a>
                            <a href="{{ route('cases.index') }}" class="{{ request()->routeIs('cases.*') ? 'is-active' : '' }}">Cases</a>
                        @endif
                        <a href="{{ route('concerns.create') }}" class="{{ request()->routeIs('concerns.create') ? 'is-active' : '' }}">Raise a Concern</a>
                        <a href="{{ route('concerns.mine') }}" class="{{ request()->routeIs('concerns.mine') ? 'is-active' : '' }}">My Concerns</a>
                        <a href="{{ route('welfare.guidance') }}" class="{{ request()->routeIs('welfare.guidance') ? 'is-active' : '' }}">Learner Support Notes</a>
                        @if ($welfareTeam)
                            <a href="{{ route('welfare.watchlist') }}" class="{{ request()->routeIs('welfare.watchlist') ? 'is-active' : '' }}">Attendance Watchlist</a>
                            <a href="{{ route('welfare.reports') }}" class="{{ request()->routeIs('welfare.reports') ? 'is-active' : '' }}">Reports</a>
                        @endif
                    </div>
                </div>
            @endhasanyrole

            @role('student')
                <a href="{{ route('portal.talk') }}" title="Talk to Someone" class="sb-link {{ request()->routeIs('portal.talk*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                    <span class="sb-text">Talk to Someone</span>
                </a>
            @endrole
            {{-- ===== System and security ===== --}}
            @role('admin')
                <div class="sb-label">System</div>

                <a href="{{ route('audit.index') }}" title="System &amp; Security"
                   class="sb-link {{ request()->routeIs('audit.*', 'backups.*', 'access.*', 'readiness.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span class="sb-text">System &amp; Security</span>
                </a>
            @endrole
            {{-- ===== Alumni and records ===== --}}
            @hasanyrole('admin|headteacher|bursar')
                <div class="sb-label">Records</div>

                <a href="{{ route('alumni.index') }}" title="Alumni &amp; Records"
                   class="sb-link {{ request()->routeIs('alumni.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422A12.083 12.083 0 0121 17.5M12 14L5.84 10.578A12.083 12.083 0 003 17.5M12 14v7" />
                    </svg>
                    <span class="sb-text">Alumni &amp; Records</span>
                </a>
            @endhasanyrole
                        {{-- ===== Publish report cards ===== --}}
            @hasanyrole('admin|headteacher')
                <div class="sb-label">Reports</div>

                @hasanyrole('admin|headteacher')
    <a href="{{ route('freeze.index') }}"
       class="sb-link {{ request()->routeIs('freeze.*') ? 'is-active' : '' }}"
       title="Report Freeze">
        <svg class="sb-ico" fill="none" stroke="currentColor"
             stroke-width="2" viewBox="0 0 24 24"
             width="18" height="18">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 3v18m9-9H3" />
        </svg>
        <span class="sb-text">Report Freeze</span>
    </a>
@endhasanyrole

<a href="{{ route('reports.release') }}"
   title="Publish Report Cards"
   class="sb-link {{ request()->routeIs('reports.release*') ? 'is-active' : '' }}">
    <svg class="sb-ico" fill="none" stroke="currentColor"
         stroke-width="2" viewBox="0 0 24 24"
         width="18" height="18">
        <path stroke-linecap="round" stroke-linejoin="round"
              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
    </svg>
    <span class="sb-text">Publish Report Cards</span>
</a>
            @endhasanyrole
            {{-- ===== Lessons and learner evidence ===== --}}
            @hasanyrole('admin|headteacher|teacher')
                @php $lessonsOpen = request()->routeIs('lessons.*', 'evidence.*', 'remedial.*'); @endphp

                <div class="sb-label">Lessons</div>

                <div class="sb-group {{ $lessonsOpen ? 'open' : '' }}">
                    <button type="button" data-sb-group aria-expanded="{{ $lessonsOpen ? 'true' : 'false' }}" title="Lessons"
                            class="sb-link {{ $lessonsOpen ? 'is-parent' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5c1.7 0 3.3.5 4.5 1.25v13C19.8 18.5 18.2 18 16.5 18c-1.7 0-3.3.5-4.5 1.25" />
                        </svg>
                        <span class="sb-text">Lessons</span>
                        <svg class="sb-chevron" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="sb-sub">
                        <a href="{{ route('lessons.week') }}" class="{{ request()->routeIs('lessons.week') ? 'is-active' : '' }}">Week Planner</a>
                        <a href="{{ route('lessons.plans') }}" class="{{ request()->routeIs('lessons.plans*') ? 'is-active' : '' }}">Lesson Plans</a>
                        <a href="{{ route('lessons.records') }}" class="{{ request()->routeIs('lessons.records*') ? 'is-active' : '' }}">Records of Work</a>
                        <a href="{{ route('lessons.coverage') }}" class="{{ request()->routeIs('lessons.coverage') ? 'is-active' : '' }}">Coverage</a>
                        <a href="{{ route('evidence.index') }}" class="{{ request()->routeIs('evidence.index', 'evidence.show', 'evidence.create', 'evidence.edit') ? 'is-active' : '' }}">Learner Evidence</a>
                        <a href="{{ route('remedial.suggest') }}" class="{{ request()->routeIs('remedial.*') ? 'is-active' : '' }}">Remedial Support</a>
                    </div>
                </div>
            @endhasanyrole
            {{-- ===== Administrators and the bursar ===== --}}
            @hasanyrole('admin|bursar')
                <div class="sb-label">Finance</div>

                <div class="sb-group {{ $feesOpen ? 'open' : '' }}">
                    <button type="button" data-sb-group aria-expanded="{{ $feesOpen ? 'true' : 'false' }}" title="Fees"
                            class="sb-link {{ $feesOpen ? 'is-parent' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="sb-text">Fees</span>
                        <svg class="sb-chevron" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="sb-sub">
                        <a href="{{ route('fees.overview') }}" class="{{ request()->routeIs('fees.overview') ? 'is-active' : '' }}">Overview</a>
                        <a href="{{ route('fee-structures.index') }}" class="{{ request()->routeIs('fee-structures.*') ? 'is-active' : '' }}">Fee Structures</a>
                        <a href="{{ route('invoices.index') }}" class="{{ request()->routeIs('invoices.*') ? 'is-active' : '' }}">Invoices</a>
                        <a href="{{ route('payments.index') }}" class="{{ request()->routeIs('payments.*') ? 'is-active' : '' }}">Payments</a>
                        <a href="{{ route('mpesa.transactions') }}" class="{{ request()->routeIs('mpesa.transactions*') ? 'is-active' : '' }}">M-Pesa Payments</a>
                        @role('admin')
                            <a href="{{ route('mpesa.settings') }}" class="{{ request()->routeIs('mpesa.settings') ? 'is-active' : '' }}">M-Pesa Setup</a>
                        @endrole
                        <a href="{{ route('fees.defaulters') }}" class="{{ request()->routeIs('fees.defaulters') ? 'is-active' : '' }}">Defaulters</a>
                        <a href="{{ route('fee-items.index') }}" class="{{ request()->routeIs('fee-items.*') ? 'is-active' : '' }}">Fee Items</a>
                    </div>
                </div>
            @endhasanyrole
            {{-- ===== Communication ===== --}}
            @php
                $isLeader = auth()->user()->hasAnyRole(['admin', 'headteacher']);
                $isClassTeacher = auth()->user()->hasRole('teacher')
                    && \App\Models\Section::whereIn('class_teacher_id', \App\Models\Teacher::where('user_id', auth()->id())->pluck('id'))->exists();
                $canAnnounce = $isLeader || $isClassTeacher;
            @endphp

            @if ($canAnnounce || auth()->user()->hasAnyRole(['admin', 'bursar']))
                <div class="sb-label">Communication</div>

                @if ($canAnnounce)
                    <a href="{{ route('announce.index') }}" title="Announcements"
                       class="sb-link {{ request()->routeIs('announce.*') ? 'is-active' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                        </svg>
                        <span class="sb-text">Announcements</span>
                        @php
                            $annBadge = $isLeader
                                ? \App\Support\Notify\AnnouncementReview::pendingCount()
                                : \App\Support\Notify\AnnouncementReview::returnedCount(auth()->id());
                        @endphp
                        @if ($annBadge > 0)
                            <span class="sb-text" style="margin-left: auto; min-width: 20px; padding: 1px 7px; border-radius: 999px; background: var(--sm-primary); color: #fff; font-size: 11px; font-weight: 700; text-align: center;">{{ $annBadge }}</span>
                        @endif
                    </a>
                @endif

                @hasanyrole('admin|bursar')
                    <a href="{{ route('notify.messages') }}" title="Notifications"
                       class="sb-link {{ request()->routeIs('notify.*') ? 'is-active' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span class="sb-text">Notifications</span>
                    </a>
                @endhasanyrole
            @endif

            {{-- ===== Administrators: portal accounts ===== --}}
            @role('admin')
                <div class="sb-label">Accounts</div>

                <a href="{{ route('parents.index') }}" title="Parents"
                   class="sb-link {{ request()->routeIs('parents.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                    <span class="sb-text">Parents</span>
                </a>

                <a href="{{ route('learner-logins.index') }}" title="Learner Logins"
                   class="sb-link {{ request()->routeIs('learner-logins.*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a3 3 0 11-6 0 3 3 0 016 0zM12 14c-3.314 0-6 1.79-6 4v1h12v-1c0-2.21-2.686-4-6-4z" />
                    </svg>
                    <span class="sb-text">Learner Logins</span>
                </a>
            @endrole

            {{-- ===== Parents and learners ===== --}}
            @hasanyrole('parent|student')
                <div class="sb-label">My School</div>

                <a href="{{ route('portal.go', 'report') }}" title="Report Card"
                   class="sb-link {{ request()->routeIs('portal.report') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="sb-text">Report Card</span>
                </a>
                <a href="{{ route('portal.go', 'evidence') }}" title="Learning Evidence"
                   class="sb-link {{ request()->routeIs('portal.evidence*') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span class="sb-text">Learning Evidence</span>
                </a>
                <a href="{{ route('portal.go', 'timetable') }}" title="Timetable"
                   class="sb-link {{ request()->routeIs('portal.timetable') ? 'is-active' : '' }}">
                    <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="sb-text">Timetable</span>
                </a>

                @role('parent')
                    <a href="{{ route('portal.announcements') }}" title="Notice Board"
                       class="sb-link {{ request()->routeIs('portal.announcements') ? 'is-active' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                        </svg>
                        <span class="sb-text">Notice Board</span>
                    </a>
                    <a href="{{ route('portal.notifications') }}" title="Notifications"
                       class="sb-link {{ request()->routeIs('portal.notifications*') ? 'is-active' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span class="sb-text">Notifications</span>
                    </a>
                    <a href="{{ route('portal.go', 'fees') }}" title="Fees"
                       class="sb-link {{ request()->routeIs('portal.fees') ? 'is-active' : '' }}">
                        <svg class="sb-ico" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="sb-text">Fees</span>
                    </a>
                @endrole
            @endhasanyrole

        </nav>

        {{-- Footer: user, profile, logout --}}
        <div class="sb-footer">
            <a href="{{ route('profile.edit') }}" class="sb-user" title="My profile">
                <div class="sb-avatar">{{ $initials }}</div>
                <div class="sb-user-info">
                    <strong>{{ $authUser->name }}</strong>
                    <span>{{ $roleName }}</span>
                </div>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="sb-logout" title="Log out">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span class="sb-text">Log out</span>
                </button>
            </form>

            <p class="sb-copy">&copy; {{ date('Y') }} {{ config('app.name', 'School Management') }}</p>
        </div>
    </aside>

    {{-- ================= MAIN ================= --}}
    <div class="sb-main">

        {{-- Mobile top bar --}}
        <header class="sb-topbar">
            <button type="button" class="sb-menu-btn" id="sbOpen" aria-label="Open menu">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
            <div class="sb-topbar-brand">
                <div class="sb-logo">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0v6m-7-8.5V17l7 3 7-3v-5.5" />
                    </svg>
                </div>
                {{ config('app.name', 'School Management') }}
            </div>
            <div class="sb-avatar">{{ $initials }}</div>
        </header>

        {{-- Optional page header slot (used by Breeze's profile page) --}}
        @isset($header)
            <div class="sb-pageheader">{{ $header }}</div>
        @endisset

        <main>
                @include('calendar._banner')
            {{ $slot }}
        </main>
    </div>

    <script>
        (function () {
            var root = document.documentElement;
            var desktop = function () { return window.matchMedia('(min-width: 1024px)').matches; };
            var save = function (collapsed) {
                try { localStorage.setItem('sb-collapsed', collapsed ? '1' : '0'); } catch (e) {}
            };

            // Collapse / expand (desktop)
            document.getElementById('sbCollapse').addEventListener('click', function () {
                save(root.classList.toggle('sb-collapsed'));
            });

            // Expandable groups
            document.querySelectorAll('[data-sb-group]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var group = btn.closest('.sb-group');

                    // In icon-only mode, expand the sidebar first so the sub-menu is visible
                    if (desktop() && root.classList.contains('sb-collapsed')) {
                        root.classList.remove('sb-collapsed');
                        save(false);
                        group.classList.add('open');
                        btn.setAttribute('aria-expanded', 'true');
                        return;
                    }

                    var open = group.classList.toggle('open');
                    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            });

            // Mobile open / close
            var closeMenu = function () { root.classList.remove('sb-open'); };
            document.getElementById('sbOpen').addEventListener('click', function () { root.classList.add('sb-open'); });
            document.getElementById('sbOverlay').addEventListener('click', closeMenu);
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });
            document.querySelectorAll('#sidebar a').forEach(function (a) { a.addEventListener('click', closeMenu); });

            // Reset states when the window is resized
            window.addEventListener('resize', function () {
                if (desktop()) {
                    closeMenu();
                } else {
                    root.classList.remove('sb-collapsed');
                }
            });
        })();
    </script>
</body>
</html>

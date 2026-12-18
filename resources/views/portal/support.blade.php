<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Extra Support</h1>
                    <p class="sm-subtitle">{{ $student->full_name }} &middot; {{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}: small-group help alongside normal lessons.</p>
                </div>
                <a href="{{ route('dashboard', ['child' => $student->id]) }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    Dashboard
                </a>
            </div>

            @include('portal._switcher', ['routeName' => 'portal.support'])
            @include('fees._alerts')

            @if (! $enabled)

                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>Not available right now</h3>
                        <p>The school is not showing support group information in the portal at the moment. Please contact the class teacher.</p>
                    </div>
                </div>

            @elseif ($items->isEmpty())

                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No extra support groups</h3>
                        <p>{{ $student->first_name }} is not in a support group. If a teacher places {{ $student->first_name }} in one, you will be told, and it will appear here.</p>
                    </div>
                </div>

            @else

                @foreach ($items as $s)
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div class="sm-panel-head-row">
                                <div>
                                    <h2>{{ $s['title'] }}</h2>
                                    <p>{{ $s['topic'] ?: 'General support' }}</p>
                                </div>
                                <span class="sm-badge sm-badge-light" style="margin-top: 0;">{{ $s['label'] }}</span>
                            </div>
                        </div>

                        <div class="sm-panel-body">
                            @if ($s['schedule'])
                                <p class="sm-hint" style="margin: 0 0 12px;">{{ $s['schedule'] }}</p>
                            @endif

                            <div class="sm-kv"><span>Led by</span><span>{{ $s['teacher'] ?: 'The class teacher' }}</span></div>
                            @if ($s['started'])<div class="sm-kv"><span>Started</span><span>{{ $s['started']->format('d M Y') }}</span></div>@endif
                            @if ($s['finished'])<div class="sm-kv"><span>Finished</span><span>{{ $s['finished']->format('d M Y') }}</span></div>@endif
                            @if ($s['total'] > 0)<div class="sm-kv"><span>Sessions attended</span><span>{{ $s['attended'] }} of {{ $s['total'] }}</span></div>@endif

                            @if ($s['state'] === 'finished')
                                @if ($s['shared'])
                                    <div class="sm-note" style="margin: 16px 0 0;">
                                        <strong>Progress note.</strong> {{ $s['note'] }} {{ $s['attendance'] }}
                                        @if ($s['parent_note'])<div style="margin-top: 8px;">{{ $s['parent_note'] }}</div>@endif
                                    </div>
                                @else
                                    <p class="sm-hint" style="margin: 16px 0 0;">The teacher has not shared a progress note. Please contact {{ $s['teacher'] ?: 'the class teacher' }} to hear how {{ $student->first_name }} got on.</p>
                                @endif
                            @endif
                        </div>

                        @if ($s['sessions'])
                            <div class="sm-table-wrap" style="border-top: 1px solid var(--sm-border);">
                                <table class="sm-table" style="min-width: 420px;">
                                    <thead><tr><th>Session</th><th>Length</th><th>{{ $student->first_name }}</th></tr></thead>
                                    <tbody>
                                        @foreach (array_reverse($s['sessions']) as $session)
                                            <tr>
                                                <td>{{ $session['date']->format('l, d M Y') }}</td>
                                                <td>{{ $session['minutes'] }} minutes</td>
                                                <td>
                                                    <span class="sm-badge {{ $session['present'] ? 'sm-badge-graduated' : 'sm-badge-suspended' }}">
                                                        {{ $session['present'] ? 'Attended' : 'Missed' }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach

                <div class="sm-note" style="margin: 0;">
                    Extra support groups are small groups where learners get more attention on one topic. Many learners join one at some point.
                    You can help by encouraging {{ $student->first_name }} to attend every session and to explain what was covered.
                    Questions? Please contact the teacher named above or the school office.
                </div>

            @endif

        </div>
    </div>
</x-app-layout>
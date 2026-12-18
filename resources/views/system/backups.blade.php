<x-app-layout>
    @php
        $mb = fn ($bytes) => number_format($bytes / 1048576, 1) . ' MB';
        $gb = fn ($bytes) => number_format($bytes / 1073741824, 1) . ' GB';
        $last = $b['last_success'];
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Backups</h1>
                    <p class="sm-subtitle">The database and evidence files are backed up every night at 02:00.</p>
                </div>
                <div class="sm-header-actions">
                    <form method="POST" action="{{ route('backups.verify') }}">@csrf<button type="submit" class="sm-btn sm-btn-outline">Check Latest Backup</button></form>
                    <form method="POST" action="{{ route('backups.run') }}" onsubmit="return confirm('Start a backup now? It can take several minutes.')">@csrf<button type="submit" class="sm-btn" @disabled($b['running'])>Run Backup Now</button></form>
                </div>
            </div>

            @include('system._nav')
            @include('fees._alerts')

            @if ($b['stale'] && ! $b['running'])
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                    <div><strong>{{ $last ? 'The last good backup was ' . $b['hours'] . ' hours ago.' : 'There has never been a successful backup.' }}</strong> Run one now, and check that the scheduler is running.</div>
                </div>
            @endif

            @if ($b['running'])
                <div class="sm-note" style="margin: 0 0 22px;">A backup started {{ $b['running']->started_at->diffForHumans() }} is still running. Refresh in a minute.</div>
            @endif

            <div class="sm-stats">
                <div class="sm-stat"><div><p class="sm-stat-label">Last Good Backup</p><p class="sm-stat-value" style="font-size: 22px;">{{ $last?->finished_at?->diffForHumans() ?? 'Never' }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Database Size</p><p class="sm-stat-value" style="font-size: 26px;">{{ $last ? $mb($last->db_bytes) : '-' }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Files Copied Last Run</p><p class="sm-stat-value">{{ $last ? number_format($last->files_copied) : '-' }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Disk Free</p><p class="sm-stat-value" style="font-size: 26px;">{{ $b['free'] !== false && $b['free'] !== null ? $gb($b['free']) : '-' }}</p></div></div>
            </div>

            <div class="sm-steps-2" style="margin-bottom: 24px;">
                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Protection</h2><p>What is and is not in place</p></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-kv"><span>Encrypted</span><span>{!! $b['encrypted'] ? '<span class="sm-badge sm-badge-graduated">Yes</span>' : '<span class="sm-badge sm-badge-active">No</span>' !!}</span></div>
                        <div class="sm-kv"><span>Offsite copy</span><span>{!! $b['offsite'] ? '<span class="sm-badge sm-badge-graduated">' . e($b['offsite']) . '</span>' : '<span class="sm-badge sm-badge-active">None</span>' !!}</span></div>
                        <div class="sm-kv"><span>mysqldump found</span><span>{!! $b['mysqldump'] ? '<span class="sm-badge sm-badge-graduated">Yes</span>' : '<span class="sm-badge sm-badge-active">No</span>' !!}</span></div>
                        <div class="sm-kv"><span>Folder outside the website</span><span>{!! $b['in_webroot'] ? '<span class="sm-badge sm-badge-active">NO: inside</span>' : '<span class="sm-badge sm-badge-graduated">Yes</span>' !!}</span></div>
                        <div class="sm-kv"><span>Backup folder</span><span style="word-break: break-all;">{{ $b['path'] }}</span></div>
                        @unless ($b['encrypted'] && $b['offsite'])
                            <div class="sm-note" style="margin-top: 14px;">
                                Backups hold children's and parents' personal data.
                                @unless ($b['encrypted']) Set <code>BACKUP_PASSPHRASE</code> to encrypt the database dump. @endunless
                                @unless ($b['offsite']) Set <code>BACKUP_OFFSITE_DISK</code> so a copy also lives away from this server. @endunless
                            </div>
                        @endunless
                    </div>
                </div>

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head"><div><h2>Restore Test</h2><p>A backup you have not restored is only a hope</p></div></div>
                    <div class="sm-panel-body">
                        @if ($b['restore'])
                            @php [$rl, $rb] = $b['restore']->statusMeta(); @endphp
                            <div class="sm-kv"><span>Last test</span><span>{{ $b['restore']->started_at->format('d M Y, H:i') }} <span class="sm-badge {{ $rb }}">{{ $rl }}</span></span></div>
                            @if ($b['restore']->message)<pre class="sm-pre" style="margin-top: 12px; white-space: pre-wrap;">{{ $b['restore']->message }}</pre>@endif
                        @else
                            <p class="sm-meta" style="margin: 0 0 10px;">No restore test has been run yet.</p>
                        @endif
                        <p class="sm-hint" style="margin-top: 12px;">Run this in a terminal on the server every few months. It restores the newest backup into a temporary database, compares row counts, and deletes it.</p>
                        <pre class="sm-pre">php artisan school:backup-restore-test</pre>
                    </div>
                </div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>Stored Database Backups</h2><p>Newest first. Kept daily for {{ config('backup.keep_daily') }} days, weekly for {{ config('backup.keep_weekly') }} weeks, monthly for {{ config('backup.keep_monthly') }} months.</p></div></div>
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 560px;">
                        <thead><tr><th>File</th><th>Size</th><th>Stored</th></tr></thead>
                        <tbody>
                            @forelse ($b['dumps'] as $d)
                                <tr><td>{{ $d['name'] }}</td><td>{{ $mb($d['size']) }}</td><td>{{ $d['at']->format('d M Y, H:i') }}</td></tr>
                            @empty
                                <tr><td colspan="3"><div class="sm-empty" style="padding: 24px;"><p>No backup files yet.</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="sm-panel">
                <div class="sm-panel-head"><div><h2>History</h2><p>The last {{ $b['history']->count() }} runs</p></div></div>
                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 860px;">
                        <thead><tr><th>Started</th><th>How</th><th>Result</th><th>Database</th><th>Files</th><th>Offsite</th><th>Notes</th></tr></thead>
                        <tbody>
                            @forelse ($b['history'] as $run)
                                @php [$l, $badge] = $run->statusMeta(); @endphp
                                <tr>
                                    <td>{{ $run->started_at?->format('d M Y, H:i') }}<div class="sm-meta">{{ $run->finished_at ? $run->started_at->diffInMinutes($run->finished_at) . ' min' : '' }}</div></td>
                                    <td>{{ ucfirst($run->trigger) }}</td>
                                    <td><span class="sm-badge {{ $badge }}">{{ $l }}</span></td>
                                    <td>{{ $run->db_bytes ? $mb($run->db_bytes) : '-' }}{{ $run->db_encrypted ? ' (encrypted)' : '' }}</td>
                                    <td>{{ $run->files_copied }} new of {{ $run->files_total }}</td>
                                    <td>{{ $run->offsite === 'none' ? '-' : ucfirst($run->offsite) }}</td>
                                    <td class="sm-meta">{{ \Illuminate\Support\Str::limit((string) $run->message, 160) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7"><div class="sm-empty" style="padding: 24px;"><p>No backups have run yet.</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="sm-howto">
                <strong>To restore.</strong> Copy the dump and the <code>files</code> folder to the new server. For an unencrypted dump:
                <code>gunzip &lt; db-....sql.gz | mysql -u USER -p DATABASE</code>. For an encrypted one, first run
                <code>php artisan school:backup-decrypt db-....sql.gz.enc</code>. Copy the <code>files/private</code> folder contents back into <code>storage/app/private</code>.
                Keep the <code>.env</code> file and the backup passphrase somewhere safe. They are not in the backup.
            </div>

        </div>
    </div>
</x-app-layout>
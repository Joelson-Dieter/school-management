<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Import Complete</h1>
                    <p class="sm-subtitle">{{ $s['created'] }} {{ $s['created'] === 1 ? 'learner was' : 'learners were' }} admitted.</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('students.index') }}" class="sm-btn">View Students</a>
                    <a href="{{ route('learners.import') }}" class="sm-btn sm-btn-outline">Import Another File</a>
                    <button type="button" class="sm-btn sm-btn-outline" onclick="window.print()">Print List</button>
                </div>
            </div>

            @include('fees._alerts')

            <div class="sm-stats">
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Learners Admitted</p>
                    <p class="sm-stat-value">{{ $s['created'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Skipped (Existing)</p>
                    <p class="sm-stat-value">{{ $s['skipped_exists'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Parent Logins Created</p>
                    <p class="sm-stat-value">{{ $s['parents_new'] }}</p>
                </div></div>
                <div class="sm-stat"><div>
                    <p class="sm-stat-label">Invoices Created</p>
                    <p class="sm-stat-value">{{ $s['invoices'] }}</p>
                </div></div>
            </div>

            @if ($s['credentials_token'])
                <div class="sm-panel no-print">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Parent Login Details</h2>
                            <p>{{ $s['credentials_count'] }} new {{ $s['credentials_count'] === 1 ? 'login' : 'logins' }}</p>
                        </div>
                    </div>
                    <div class="sm-panel-body">
                        <div class="sm-note" style="margin: 0 0 16px;">
                            <strong>Download this now.</strong> The passwords are not stored anywhere readable, and this file is deleted as soon as you download it.
                            Hand each parent their login in person, and ask them to change the password under their profile.
                        </div>
                        <a href="{{ route('learners.credentials', $s['credentials_token']) }}" class="sm-btn">Download Parent Logins (CSV)</a>
                    </div>
                </div>
            @endif

            @if ($s['parents_linked'] > 0 || $s['parents_blocked'] > 0 || $s['skipped_bad'] > 0)
                <div class="sm-alert no-print">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        @if ($s['parents_linked'] > 0) {{ $s['parents_linked'] }} existing {{ $s['parents_linked'] === 1 ? 'parent was' : 'parents were' }} linked to the new learners. @endif
                        @if ($s['parents_blocked'] > 0) {{ $s['parents_blocked'] }} {{ $s['parents_blocked'] === 1 ? 'email belonged' : 'emails belonged' }} to a non-parent account and {{ $s['parents_blocked'] === 1 ? 'was' : 'were' }} not linked. @endif
                        @if ($s['skipped_bad'] > 0) {{ $s['skipped_bad'] }} {{ $s['skipped_bad'] === 1 ? 'row was' : 'rows were' }} skipped because of problems. Fix them in your spreadsheet and upload the file again: learners already admitted are skipped automatically. @endif
                    </div>
                </div>
            @endif

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>Admitted Learners</h2>
                        <p>Admission numbers as saved</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 560px;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Admission No</th>
                                <th>Learner</th>
                                <th>Class</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($s['admitted'] as $i => $a)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td><strong>{{ $a['adm'] }}</strong></td>
                                    <td>{{ $a['name'] }}</td>
                                    <td>{{ $a['class'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($s['created'] > count($s['admitted']))
                    <div class="sm-footer">
                        <p>Showing the first {{ count($s['admitted']) }} of {{ $s['created'] }}. All of them were admitted.</p>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
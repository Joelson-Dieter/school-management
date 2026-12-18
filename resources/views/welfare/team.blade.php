<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Welfare Team</h1><p class="sm-subtitle">Who works on welfare, and who is the designated safeguarding lead.</p></div></div>

        @include('welfare._nav')
        @include('fees._alerts')

        <div class="sm-note" style="margin: 0 0 22px;">The <strong>welfare team</strong> (counsellors) can see standard cases and concerns, and any case they are assigned to. The <strong>designated safeguarding lead</strong> and the <strong>headteacher</strong> see everything, and are the only ones told about child protection concerns. A safeguarding lead is always on the welfare team.</div>

        <form method="POST" action="{{ route('welfare.team.save') }}" class="sm-panel">@csrf
            <div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;">
                <thead><tr><th>Staff member</th><th>Role</th><th style="text-align: center;">On the welfare team</th><th style="text-align: center;">Designated safeguarding lead</th></tr></thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr><td><strong>{{ $u->name }}</strong><div class="sm-meta">{{ $u->email }}</div></td><td>{{ $u->roles->pluck('name')->map(fn ($r) => ucfirst($r))->implode(', ') }}</td>
                            <td style="text-align: center;"><input type="checkbox" name="members[]" value="{{ $u->id }}" @checked($u->hasRole('counsellor')) style="width: 17px; height: 17px; accent-color: var(--sm-primary);"></td>
                            <td style="text-align: center;"><input type="checkbox" name="leads[]" value="{{ $u->id }}" @checked($u->safeguarding_lead) style="width: 17px; height: 17px; accent-color: var(--sm-primary);"></td></tr>
                    @endforeach
                </tbody></table></div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Save Welfare Team</button></div>
        </form>
        <div class="sm-howto">Appoint a designated safeguarding lead and a deputy, and make sure everyone knows who they are. Training and your child protection policy are on the Go-Live Checklist.</div>
    </div></div>
</x-app-layout>
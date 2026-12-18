<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Board Members</h1><p class="sm-subtitle">Who can sign in to the board portal. Access ends automatically on the last day of each term of office.</p></div>
            <div class="sm-header-actions"><a href="{{ route('board.admin') }}" class="sm-btn sm-btn-outline">Board Documents</a><a href="{{ route('board.members.create') }}" class="sm-btn">Add a Board Member</a></div></div>
        @include('fees._alerts')

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 900px;">
            <thead><tr><th>Member</th><th>Position</th><th>Term</th><th>Status</th><th>Last sign-in</th><th class="sm-num">Downloads</th><th></th></tr></thead>
            <tbody>
                @forelse ($members as $m)@php [$sl, $sb] = $m->statusLabel(); @endphp
                    <tr style="{{ $m->active ? '' : 'opacity: .6;' }}"><td><strong>{{ $m->user->name }}</strong><div class="sm-meta">{{ $m->user->email }}</div></td><td>{{ $m->position }}<div class="sm-meta">{{ $m->represents }}</div></td>
                        <td>{{ $m->term_start->format('d M Y') }} to {{ $m->term_end?->format('d M Y') ?? 'no end date' }}</td><td><span class="sm-badge {{ $sb }}">{{ $sl }}</span>@if ($m->end_reason)<div class="sm-meta">{{ $m->end_reason }}</div>@endif</td>
                        <td>{{ $m->user->last_login_at ? \Carbon\Carbon::parse($m->user->last_login_at)->format('d M Y') : 'Never' }}</td><td class="sm-num">{{ $downloads[$m->user_id] ?? 0 }}</td>
                        <td style="white-space: nowrap;"><a href="{{ route('board.members.edit', $m) }}" class="sm-btn sm-btn-sm sm-btn-outline">Edit</a>
                            @if ($m->active)<form method="POST" action="{{ route('board.members.invite', $m) }}" style="display: inline;">@csrf<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Send invitation again</button></form>
                                <form method="POST" action="{{ route('board.members.end', $m) }}" style="display: inline;" onsubmit="var r = prompt('Why is access ending?'); if (!r) return false; this.reason.value = r; return true;">@csrf<input type="hidden" name="reason"><button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">End access</button></form>
                            @else<form method="POST" action="{{ route('board.members.reactivate', $m) }}" style="display: inline;">@csrf<button type="submit" class="sm-btn sm-btn-sm">Restore</button></form>@endif</td></tr>
                @empty<tr><td colspan="7"><div class="sm-empty"><h3>No board members yet</h3><p>Add the members of the Board of Management or PTA who should receive statements and reports.</p></div></td></tr>@endforelse
            </tbody></table></div></div>
    </div></div>
</x-app-layout>
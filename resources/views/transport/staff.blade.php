<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Drivers and Conductors</h1></div>@hasanyrole('admin|transport')<a href="{{ route('transport.staff.create') }}" class="sm-btn">Add Someone</a>@endhasanyrole</div>
        @include('transport._nav')
        @include('fees._alerts')
        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;"><thead><tr><th>Name</th><th>Role</th><th>Phone</th><th>Documents</th><th>Login</th><th></th></tr></thead>
            <tbody>@forelse ($staff as $x)@php $s = $x['s']; $bad = $x['rows']->whereIn('state', ['expired', 'missing']); $soon = $x['rows']->where('state', 'expiring'); @endphp
                <tr style="{{ $s->active ? '' : 'opacity: .55;' }}"><td><a href="{{ route('transport.staff.edit', $s) }}" class="sm-name" style="text-decoration: none;">{{ $s->name }}</a></td><td>{{ ucfirst($s->kind) }}</td><td>{{ $s->phone }}</td>
                    <td>@if ($bad->isNotEmpty())<span class="sm-badge sm-badge-active">{{ $bad->pluck('label')->implode(', ') }}</span>@elseif ($soon->isNotEmpty())<span class="sm-badge sm-badge-transferred">Expiring: {{ $soon->pluck('label')->implode(', ') }}</span>@else<span class="sm-badge sm-badge-graduated">In order</span>@endif</td>
                    <td>{{ $s->user ? 'Yes' : '-' }}</td><td><a href="{{ route('transport.staff.edit', $s) }}" class="sm-btn sm-btn-sm sm-btn-outline">Open</a></td></tr>
            @empty<tr><td colspan="6"><div class="sm-empty"><h3>No one yet</h3><p>Add the driver, and a conductor or matron if the bus has one.</p></div></td></tr>@endforelse</tbody></table></div></div>
    </div></div>
</x-app-layout>
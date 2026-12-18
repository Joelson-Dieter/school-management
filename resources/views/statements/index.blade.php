<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Financial Statements</h1><p class="sm-subtitle">A branded PDF for the board or PTA each term: income, spending, budgets and fund balances.</p></div></div>

        @include('finance._nav')
        @include('fees._alerts')

        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 760px;">
            <thead><tr><th>Term</th><th>Period</th><th>Status</th><th>Approved versions</th><th></th></tr></thead>
            <tbody>
                @foreach ($rows as $r)
                    @php $latest = $r['finals']->first(); @endphp
                    <tr>
                        <td><strong>Term {{ $r['term'] }}, {{ $r['year'] }}</strong>@if ($r['interim'])<div class="sm-meta">in progress</div>@endif</td>
                        <td>{{ $r['from']->format('d M') }} to {{ $r['to']->format('d M Y') }}</td>
                        <td>
                            @if ($latest)<span class="sm-badge sm-badge-graduated">Approved, version {{ $latest->version }}</span>
                            @elseif ($r['draft'] && $r['draft']->requested_at)<span class="sm-badge sm-badge-transferred">Awaiting approval</span>
                            @elseif ($r['draft'] && ($r['draft']->commentary || $r['draft']->notes))<span class="sm-badge sm-badge-suspended">Draft</span>
                            @else<span class="sm-meta">Not started</span>@endif
                        </td>
                        <td>@forelse ($r['finals'] as $f)<a href="{{ route('statements.download', $f) }}" class="sm-name" style="text-decoration: none; margin-right: 8px;">v{{ $f->version }}</a>@empty <span class="sm-meta">None</span> @endforelse</td>
                        <td><a href="{{ route('statements.show', [$r['year'], $r['term']]) }}" class="sm-btn sm-btn-sm {{ $latest ? 'sm-btn-outline' : '' }}">{{ $latest ? 'Open' : 'Prepare' }}</a></td>
                    </tr>
                @endforeach
            </tbody></table></div></div>
    </div></div>
</x-app-layout>
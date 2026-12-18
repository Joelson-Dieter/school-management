<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header"><div><h1 class="sm-title">Meals Served</h1></div>@if ($canManage)<a href="{{ route('feeding.service.create') }}" class="sm-btn">Record a Meal</a>@endif</div>
        @include('stores._nav')
        @include('fees._alerts')
        <div class="sm-panel"><div class="sm-table-wrap"><table class="sm-table" style="min-width: 820px;">
            <thead><tr><th>Date</th><th>Meal</th><th>Recipe</th><th class="sm-num">Served</th><th class="sm-num">Cost (KES)</th><th class="sm-num">Each</th><th></th></tr></thead>
            <tbody>
                @forelse ($services as $s)
                    <tr style="{{ $s->isVoid() ? 'opacity: .5;' : '' }}"><td>{{ $s->served_on->format('D d M Y') }}</td><td>{{ $s->mealType?->name }}{!! $s->isVoid() ? ' <span class="sm-badge sm-badge-suspended">Void</span>' : '' !!}</td><td>{{ $s->recipe?->name ?? '-' }}</td><td class="sm-num">{{ number_format($s->servings) }}</td><td class="sm-num">{{ number_format($s->cost, 2) }}</td><td class="sm-num">{{ number_format($s->cost_per_serving, 2) }}</td>
                        <td>@if ($canManage && ! $s->isVoid())<form method="POST" action="{{ route('feeding.service.void', $s) }}" style="display: flex; gap: 6px;" onsubmit="return confirm('Void this meal? The stock is put back.')">@csrf<input type="text" name="reason" required maxlength="300" placeholder="Reason" class="sm-input" style="height: 34px; width: 140px;"><button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Void</button></form>@elseif ($s->isVoid())<span class="sm-meta">{{ $s->void_reason }}</span>@endif</td></tr>
                @empty<tr><td colspan="7"><div class="sm-empty"><h3>No meals recorded</h3></div></td></tr>@endforelse
            </tbody></table></div>
            @if ($services->hasPages())<div class="sm-footer"><p></p><div class="sm-pager"><a href="{{ $services->previousPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $services->onFirstPage() ? 'sm-btn-disabled' : '' }}">Previous</a><span>Page {{ $services->currentPage() }} of {{ $services->lastPage() }}</span><a href="{{ $services->nextPageUrl() }}" class="sm-btn sm-btn-sm sm-btn-outline {{ $services->hasMorePages() ? '' : 'sm-btn-disabled' }}">Next</a></div></div>@endif
        </div>
    </div></div>
</x-app-layout>
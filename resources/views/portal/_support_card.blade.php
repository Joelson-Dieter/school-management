@php
    $support = \App\Support\SupportCard::forStudent($student);
    $shown   = $support->take(2);
@endphp

@if ($support->isNotEmpty())
    <div class="sm-panel">
        <div class="sm-panel-head">
            <div>
                <h2>Extra Support</h2>
                <p>Small-group help for {{ $student->first_name }}, alongside normal lessons</p>
            </div>
        </div>

        <div class="sm-panel-body">
            @foreach ($shown as $s)
                <div style="{{ $loop->first ? '' : 'margin-top: 18px; padding-top: 18px; border-top: 1px solid var(--sm-border);' }}">

                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px;">
                        <div>
                            <strong style="font-size: 15px; color: var(--sm-text);">{{ $s['title'] }}</strong>
                            @if ($s['topic'])<div class="sm-meta">{{ $s['topic'] }}</div>@endif
                        </div>
                        <span class="sm-badge {{ $s['badge'] }}">{{ $s['label'] }}</span>
                    </div>

                    @if ($s['schedule'])
                        <p class="sm-hint" style="margin: 10px 0 0;">{{ $s['schedule'] }}</p>
                    @endif

                    <div style="margin-top: 10px;">
                        <div class="sm-kv"><span>Led by</span><span>{{ $s['teacher'] ?: 'The class teacher' }}</span></div>

                        @if ($s['state'] === 'finished' && $s['finished'])
                            <div class="sm-kv"><span>Finished</span><span>{{ $s['finished']->format('d M Y') }}</span></div>
                        @endif

                        @if ($s['total'] > 0)
                            <div class="sm-kv"><span>Sessions attended</span><span>{{ $s['attended'] }} of {{ $s['total'] }}</span></div>
                        @endif
                    </div>

                    @if ($s['state'] === 'finished')
                        @if ($s['shared'])
                            <div class="sm-note" style="margin: 12px 0 0;">
                                {{ $s['note'] }} {{ $s['attendance'] }}
                                @if ($s['parent_note'])<div style="margin-top: 8px;">{{ $s['parent_note'] }}</div>@endif
                            </div>
                        @else
                            <p class="sm-hint" style="margin: 12px 0 0;">
                                To hear how {{ $student->first_name }} got on, please contact {{ $s['teacher'] ?: 'the class teacher' }}.
                            </p>
                        @endif
                    @endif
                </div>
            @endforeach

            <a href="{{ route('portal.support', $student) }}" class="sm-btn sm-btn-outline" style="width: 100%; margin-top: 16px;">
                {{ $support->count() > $shown->count() ? 'See All Support Groups' : 'See Details' }}
            </a>
        </div>
    </div>
@endif
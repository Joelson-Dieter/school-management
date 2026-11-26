<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header no-print">
                <div>
                    <h1 class="sm-title">Weekly Timetable</h1>
                    <p class="sm-subtitle">{{ $student->full_name }} &middot; {{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('dashboard') }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Dashboard
                    </a>
                    <button type="button" class="sm-btn" onclick="window.print()">Print</button>
                </div>
            </div>

            @include('portal._switcher', ['routeName' => 'portal.timetable'])

            @if ($slots->where('is_break', false)->isEmpty() || $entries->isEmpty())
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>The timetable is not ready yet</h3>
                        <p>Your class timetable will appear here once the school has published it.</p>
                    </div>
                </div>
            @else
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>{{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}</h2>
                            <p>Class teacher: {{ $student->section?->classTeacher?->user?->name ?? 'Not assigned' }} &middot; Monday to Friday</p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-tt">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    @foreach ($days as $dayName)
                                        <th>{{ $dayName }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($slots as $slot)
                                    @if ($slot->is_break)
                                        <tr class="sm-tt-break">
                                            <td>{{ $slot->label }}</td>
                                            <td colspan="{{ count($days) }}">{{ $slot->name }}</td>
                                        </tr>
                                    @else
                                        <tr>
                                            <td class="sm-tt-slot">
                                                <strong>{{ $slot->name }}</strong>
                                                <span>{{ $slot->label }}</span>
                                            </td>
                                            @foreach ($days as $day => $dayName)
                                                @php $entry = $entries->get($day . '-' . $slot->id); @endphp
                                                <td>
                                                    @if ($entry)
                                                        <div class="sm-lesson">
                                                            <strong>{{ $entry->subject?->name }}</strong>
                                                            <span>{{ $entry->teacher?->user?->name }}</span>
                                                            @if ($entry->room)
                                                                <span>Room {{ $entry->room }}</span>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <div class="sm-lesson-empty">-</div>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
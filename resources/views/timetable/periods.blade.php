<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Periods</h1>
                    <p class="sm-subtitle">The lessons and breaks that make up the school day.</p>
                </div>
                <a href="{{ route('timetable.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Timetable
                </a>
            </div>

            @if (session('success'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if (session('error'))
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="sm-alert">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        Please fix the following {{ $errors->count() === 1 ? 'error' : 'errors' }}:
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if ($slots->isEmpty())
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No periods yet</h3>
                        <p>Load a typical school day with eight lessons and two breaks, then adjust the times, or add your own below.</p>
                        <form method="POST" action="{{ route('periods.defaults') }}">
                            @csrf
                            <button type="submit" class="sm-btn">Load Standard Periods</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="sm-panel">
                    <div class="sm-panel-head">
                        <div>
                            <h2>School Day</h2>
                            <p>
                                {{ $slots->where('is_break', false)->count() }} lessons and
                                {{ $slots->where('is_break', true)->count() }} breaks &middot; edit a row and click Save
                            </p>
                        </div>
                    </div>

                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 820px;">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Starts</th>
                                    <th>Ends</th>
                                    <th>Break</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($slots as $slot)
                                    <tr>
                                        <td>
                                            <input type="text" name="name" form="update-{{ $slot->id }}"
                                                   value="{{ $slot->name }}" maxlength="50" required class="sm-input sm-time-input">
                                        </td>
                                        <td>
                                            <input type="time" name="start_time" form="update-{{ $slot->id }}"
                                                   value="{{ substr($slot->start_time, 0, 5) }}" required class="sm-input sm-time-input">
                                        </td>
                                        <td>
                                            <input type="time" name="end_time" form="update-{{ $slot->id }}"
                                                   value="{{ substr($slot->end_time, 0, 5) }}" required class="sm-input sm-time-input">
                                        </td>
                                        <td>
                                            <label class="sm-check">
                                                <input type="checkbox" name="is_break" value="1" form="update-{{ $slot->id }}"
                                                       @checked($slot->is_break)>
                                                Break
                                            </label>
                                        </td>
                                        <td>
                                            <div class="sm-actions">
                                                <button type="submit" form="update-{{ $slot->id }}" class="sm-btn sm-btn-sm">Save</button>
                                                <button type="submit" form="delete-{{ $slot->id }}" class="sm-btn sm-btn-sm sm-btn-outline"
                                                        onclick="return confirm('Delete {{ addslashes($slot->name) }}? Lessons scheduled in this period are removed too.')">Delete</button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Row forms live outside the table so they stay valid HTML --}}
                    @foreach ($slots as $slot)
                        <form id="update-{{ $slot->id }}" method="POST" action="{{ route('periods.update', $slot) }}">
                            @csrf
                            @method('PUT')
                        </form>
                        <form id="delete-{{ $slot->id }}" method="POST" action="{{ route('periods.destroy', $slot) }}">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endforeach
                </div>
            @endif

            {{-- Add a period --}}
            <form method="POST" action="{{ route('periods.store') }}" class="sm-panel">
                @csrf

                <div class="sm-panel-head">
                    <div>
                        <h2>Add a Period</h2>
                        <p>Periods may not overlap.</p>
                    </div>
                </div>

                <div class="sm-filters" style="grid-template-columns: 1.4fr 1fr 1fr auto auto;">
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Lesson 9"
                           maxlength="50" required class="sm-input">
                    <input type="time" name="start_time" value="{{ old('start_time') }}" required class="sm-input">
                    <input type="time" name="end_time" value="{{ old('end_time') }}" required class="sm-input">
                    <label class="sm-check">
                        <input type="checkbox" name="is_break" value="1" @checked(old('is_break'))>
                        Break
                    </label>
                    <button type="submit" class="sm-btn">Add Period</button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
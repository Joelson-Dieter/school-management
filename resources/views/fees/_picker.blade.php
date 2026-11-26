@php use App\Support\Money; @endphp

<form method="GET" action="{{ $action }}" class="sm-panel">
    @foreach ($keep as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    <div class="sm-filters" style="grid-template-columns: 1fr auto;">
        <input type="text" name="q" value="{{ $search }}" autofocus
               placeholder="Search learner by name or admission number..." class="sm-input">
        <button type="submit" class="sm-btn">Search</button>
    </div>
</form>

<div class="sm-panel">
    <div class="sm-panel-head">
        <div>
            <h2>{{ $search ? 'Search results' : 'Learners' }}</h2>
            <p>Select a learner to continue.</p>
        </div>
    </div>

    <div class="sm-table-wrap">
        <table class="sm-table" style="min-width: 640px;">
            <thead>
                <tr>
                    <th>Learner</th>
                    <th>Grade</th>
                    <th class="sm-num">Balance (KES)</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $s)
                    <tr>
                        <td>
                            <div class="sm-student">
                                <div class="sm-avatar">
                                    {{ strtoupper(substr($s->first_name, 0, 1) . substr($s->last_name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="sm-name">{{ $s->full_name }}</div>
                                    <div class="sm-meta">{{ $s->admission_no }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $s->section?->schoolClass?->name }} {{ $s->section?->name }}</td>
                        <td class="sm-num">{{ Money::format($balances[$s->id] ?? 0, false) }}</td>
                        <td>
                            <div class="sm-actions">
                                <a href="{{ $action }}?{{ http_build_query($keep + ['student_id' => $s->id]) }}"
                                   class="sm-btn sm-btn-sm">Select</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="sm-empty">
                                <h3>No learners found</h3>
                                <p>Try a different name or admission number.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
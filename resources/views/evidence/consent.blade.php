<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Photo Consent</h1>
                    <p class="sm-subtitle">Record whether each learner's family has agreed to photos in learning evidence.</p>
                </div>
            </div>

            @include('lessons._nav')
            @include('fees._alerts')

            <div class="sm-stats" style="grid-template-columns: repeat(3, 1fr);">
                <div class="sm-stat"><div><p class="sm-stat-label">Consent Given</p><p class="sm-stat-value">{{ $totals['yes'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Not Allowed</p><p class="sm-stat-value">{{ $totals['no'] }}</p></div></div>
                <div class="sm-stat"><div><p class="sm-stat-label">Not Recorded</p><p class="sm-stat-value">{{ $totals['unknown'] }}</p></div></div>
            </div>

            <div class="sm-note" style="margin: 0 0 22px;">
                Record the choice the family made on the admission or consent form. <strong>Not allowed</strong> blocks that learner from being tagged on an item with a photo.
                <strong>Not recorded</strong> does not block, but teachers see a reminder. Keep the signed forms on file.
            </div>

            <form method="GET" action="{{ route('evidence.consent') }}" class="sm-panel">
                <div class="sm-filters" style="grid-template-columns: 1fr auto;">
                    <select name="school_class_id" required class="sm-input">
                        <option value="">Select a grade</option>
                        @foreach ($classes as $c)<option value="{{ $c->id }}" @selected($class && $class->id === $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                    <button type="submit" class="sm-btn">Show Learners</button>
                </div>
            </form>

            @if ($class)
                <form method="POST" action="{{ route('evidence.consent.save') }}" class="sm-panel">
                    @csrf @method('PUT')
                    <input type="hidden" name="school_class_id" value="{{ $class->id }}">
                    <div class="sm-panel-head"><div><h2>{{ $class->name }}</h2><p>{{ $students->count() }} active learners</p></div></div>
                    <div class="sm-table-wrap">
                        <table class="sm-table" style="min-width: 620px;">
                            <thead><tr><th>Learner</th><th>Section</th><th>Photos allowed?</th></tr></thead>
                            <tbody>
                                @forelse ($students as $s)
                                    @php $now = $s->media_consent === true ? 'yes' : ($s->media_consent === false ? 'no' : 'unset'); @endphp
                                    <tr>
                                        <td><div class="sm-name">{{ $s->full_name }}</div><div class="sm-meta">{{ $s->admission_no }}</div></td>
                                        <td>{{ $s->section?->name }}</td>
                                        <td>
                                            <div class="sm-seg">
                                                <label><input type="radio" name="consent[{{ $s->id }}]" value="yes" @checked($now === 'yes')><span>Yes</span></label>
                                                <label><input type="radio" name="consent[{{ $s->id }}]" value="no" @checked($now === 'no')><span>No</span></label>
                                                <label><input type="radio" name="consent[{{ $s->id }}]" value="unset" @checked($now === 'unset')><span>Not recorded</span></label>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3"><div class="sm-empty" style="padding: 28px;"><p>No active learners in this grade.</p></div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($students->isNotEmpty())<div class="sm-form-footer"><button type="submit" class="sm-btn">Save Consent</button></div>@endif
                </form>
            @endif

        </div>
    </div>
</x-app-layout>
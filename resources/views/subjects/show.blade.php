<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">{{ $subject->name }}</h1>
                    <p class="sm-subtitle">{{ $subject->level_label }} &middot; {{ $subject->code }}</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('subjects.index', ['level' => $subject->level]) }}" class="sm-btn sm-btn-outline">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </a>
                    <a href="{{ route('assignments.create') }}" class="sm-btn sm-btn-outline">Assign Teacher</a>
                     <a href="{{ route('curriculum.import', $subject) }}" class="sm-btn sm-btn-outline">Import CSV</a>
                    <a href="{{ route('subjects.edit', $subject) }}" class="sm-btn">Edit</a>
                    <form method="POST" action="{{ route('subjects.destroy', $subject) }}"
                          onsubmit="return confirm('Delete {{ addslashes($subject->name) }} with all its strands and sub-strands? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sm-btn sm-btn-outline">Delete</button>
                    </form>
                </div>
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

            {{-- Overview --}}
            <div class="sm-panel">
                <div class="sm-profile">
                    <div>
                        <h2>{{ $subject->name }}</h2>
                        <p>{{ $subject->description ?: 'No description added yet.' }}</p>
                        <span class="sm-badge sm-badge-light">
                            @if ($subject->level === 'senior')
                                {{ $subject->pathway_label ?? 'All pathways' }}
                            @else
                                {{ $subject->is_core ? 'Core' : 'Optional' }}
                            @endif
                        </span>
                    </div>
                </div>
                <div class="sm-panel-body">
                    <div class="sm-detail-grid">
                        <div>
                            <p class="sm-detail-label">Level</p>
                            <p class="sm-detail-value">{{ $subject->level_short }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Lessons per week</p>
                            <p class="sm-detail-value">{{ $subject->lessons_per_week }}</p>
                        </div>
                        <div>
                            <p class="sm-detail-label">Strands / sub-strands</p>
                            <p class="sm-detail-value">
                                {{ $subject->strands->count() }} /
                                {{ $subject->strands->sum(fn ($s) => $s->subStrands->count()) }}
                            </p>
                        </div>
                        <div class="sm-detail-wide">
                            <p class="sm-detail-label">Teachers assigned</p>
                            @if ($subject->assignments->isEmpty())
                                <p class="sm-detail-value">No teacher assigned yet.
                                    <a href="{{ route('assignments.create') }}"
                                       style="color: var(--sm-primary); font-weight: 600;">Assign one</a>
                                </p>
                            @else
                                <div class="sm-chips" style="margin-top: 6px;">
                                    @foreach ($subject->assignments as $a)
                                        <span class="sm-chip">
                                            {{ $a->teacher?->user?->name }}
                                            <small>{{ $a->schoolClass?->name }}{{ $a->section ? ' ' . $a->section->name : '' }}</small>
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Add strand --}}
            <details class="sm-panel" {{ $subject->strands->isEmpty() ? 'open' : '' }}>
                <summary class="sm-panel-summary">+ Add a strand</summary>
                <div class="sm-inline-form">
                    <form method="POST" action="{{ route('strands.store', $subject) }}">
                        @csrf
                        <div class="sm-grid-2">
                            <div class="sm-field">
                                <label class="sm-label">Strand number</label>
                                <input type="text" name="number" placeholder="e.g. 1.0" class="sm-input">
                            </div>
                            <div class="sm-field">
                                <label class="sm-label">Applies to</label>
                                <select name="school_class_id" class="sm-input">
                                    <option value="">All grades in this level</option>
                                    @foreach ($classes as $class)
                                        <option value="{{ $class->id }}">{{ $class->name }} only</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm-field sm-field-full">
                                <label class="sm-label">Strand name <span>*</span></label>
                                <input type="text" name="name" required placeholder="e.g. Numbers" class="sm-input">
                            </div>
                        </div>
                        <div class="sm-inline-actions">
                            <button type="submit" class="sm-btn">Save Strand</button>
                        </div>
                    </form>
                </div>
            </details>

            {{-- Strands --}}
            @forelse ($subject->strands as $strand)
                <div class="sm-panel" id="strand-{{ $strand->id }}">

                    <div class="sm-strand-head">
                        <div>
                            <h3>{{ $strand->number ? $strand->number . ' ' : '' }}{{ $strand->name }}</h3>
                            <p class="sm-meta">
                                {{ $strand->schoolClass?->name ?? 'All grades in this level' }}
                                &middot; {{ $strand->subStrands->count() }}
                                {{ $strand->subStrands->count() === 1 ? 'sub-strand' : 'sub-strands' }}
                                &middot; {{ $strand->subStrands->sum('suggested_lessons') }} lessons
                            </p>
                        </div>
                        <form method="POST" action="{{ route('strands.destroy', $strand) }}"
                              onsubmit="return confirm('Delete this strand and all its sub-strands?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Delete Strand</button>
                        </form>
                    </div>

                    {{-- Edit strand --}}
                    <details>
                        <summary class="sm-panel-summary">Edit strand</summary>
                        <div class="sm-inline-form">
                            <form method="POST" action="{{ route('strands.update', $strand) }}">
                                @csrf
                                @method('PUT')
                                <div class="sm-grid-2">
                                    <div class="sm-field">
                                        <label class="sm-label">Strand number</label>
                                        <input type="text" name="number" value="{{ $strand->number }}" class="sm-input">
                                    </div>
                                    <div class="sm-field">
                                        <label class="sm-label">Applies to</label>
                                        <select name="school_class_id" class="sm-input">
                                            <option value="">All grades in this level</option>
                                            @foreach ($classes as $class)
                                                <option value="{{ $class->id }}"
                                                    @selected($strand->school_class_id === $class->id)>{{ $class->name }} only</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="sm-field sm-field-full">
                                        <label class="sm-label">Strand name <span>*</span></label>
                                        <input type="text" name="name" value="{{ $strand->name }}" required class="sm-input">
                                    </div>
                                </div>
                                <div class="sm-inline-actions">
                                    <button type="submit" class="sm-btn">Update Strand</button>
                                </div>
                            </form>
                        </div>
                    </details>

                    {{-- Sub-strands --}}
                    @forelse ($strand->subStrands as $sub)
                        <details class="sm-sub">
                            <summary>
                                <span class="sm-sub-code">{{ $sub->code ?: '•' }}</span>
                                <span class="sm-sub-name">{{ $sub->name }}</span>
                                <span class="sm-meta">{{ $sub->suggested_lessons }} lessons</span>
                            </summary>

                            <div class="sm-sub-body">
                                <form method="POST" action="{{ route('sub-strands.update', $sub) }}">
                                    @csrf
                                    @method('PUT')
                                    @include('subjects._substrand_fields', ['sub' => $sub])
                                    <div class="sm-inline-actions">
                                        <button type="submit" class="sm-btn">Update Sub-strand</button>
                                    </div>
                                </form>
                            </div>

                            <div class="sm-sub-delete">
                                <form method="POST" action="{{ route('sub-strands.destroy', $sub) }}"
                                      onsubmit="return confirm('Delete this sub-strand?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Delete Sub-strand</button>
                                </form>
                            </div>
                        </details>
                    @empty
                        <div class="sm-panel-body">
                            <p class="sm-meta" style="margin: 0;">No sub-strands yet. Add the first one below.</p>
                        </div>
                    @endforelse

                    {{-- Add sub-strand --}}
                    <details>
                        <summary class="sm-panel-summary">+ Add a sub-strand to {{ $strand->name }}</summary>
                        <div class="sm-inline-form" style="border-bottom: none;">
                            <form method="POST" action="{{ route('sub-strands.store', $strand) }}">
                                @csrf
                                @include('subjects._substrand_fields')
                                <div class="sm-inline-actions">
                                    <button type="submit" class="sm-btn">Save Sub-strand</button>
                                </div>
                            </form>
                        </div>
                    </details>

                </div>
            @empty
                <div class="sm-panel">
                    <div class="sm-empty">
                        <h3>No strands yet</h3>
                        <p>Open "Add a strand" above and enter the strands from the KICD curriculum design.</p>
                    </div>
                </div>
            @endforelse

        </div>
    </div>
</x-app-layout>
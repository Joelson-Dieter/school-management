<x-app-layout>
    @php
        $fromAssessment = ($ctx['return'] ?? null) === 'assessment' || ! $isAdmin;
        $back = $fromAssessment
            ? route('assessments.create', array_filter(['assignment' => $ctx['assignment'] ?? null]))
            : route('subjects.show', $subject);
        $backLabel = $fromAssessment ? 'Back to New Assessment' : 'Back to ' . $subject->name;
    @endphp

    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Import Curriculum</h1>
                    <p class="sm-subtitle">{{ $subject->name }} &middot; {{ $subject->level_label }}</p>
                </div>
                <a href="{{ $back }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    {{ $backLabel }}
                </a>
            </div>

            @include('fees._alerts')

            <div class="sm-steps">
                <div class="sm-step"><div class="sm-step-no">1</div><div><strong>Get the file ready</strong><span>Download the template, or export what is already there.</span></div></div>
                <div class="sm-step"><div class="sm-step-no">2</div><div><strong>Upload or paste it</strong><span>Check the preview. Nothing is saved yet.</span></div></div>
                <div class="sm-step"><div class="sm-step-no">3</div><div><strong>Confirm</strong><span>{{ $fromAssessment ? 'You return to New Assessment with the strands ready to pick.' : 'The strands and sub-strands are added to this learning area.' }}</span></div></div>
            </div>

            <div class="sm-dash-grid" style="margin-bottom: 24px;">

                <div class="sm-panel" style="margin-bottom: 0;">
                    <div class="sm-panel-head">
                        <div>
                            <h2>Upload Your File</h2>
                            <p>A CSV file, or rows copied straight from Excel or Google Sheets</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('curriculum.upload', ['subject' => $subject->id] + $ctx) }}"
                          enctype="multipart/form-data">
                        @csrf

                        <div class="sm-panel-body">

                            <div class="sm-field" style="margin-bottom: 18px;">
                                <label for="file" class="sm-label">CSV file</label>
                                <input type="file" id="file" name="file" accept=".csv,.txt,.tsv,text/csv"
                                       class="sm-input @error('file') sm-input-error @enderror"
                                       style="height: auto; padding: 9px 12px;">
                                @error('file')
                                    <p class="sm-error">{{ $message }}</p>
                                @else
                                    <p class="sm-hint">Up to 2 MB and {{ number_format(\App\Support\CurriculumCsv::MAX_ROWS) }} rows.</p>
                                @enderror
                            </div>

                            <div class="sm-field">
                                <label for="pasted" class="sm-label">...or paste your rows here</label>
                                <textarea id="pasted" name="pasted" rows="6"
                                          placeholder="Select the cells in Excel, copy them with the column headings on the first row, and paste here."
                                          class="sm-input sm-paste @error('pasted') sm-input-error @enderror">{{ old('pasted') }}</textarea>
                                @error('pasted') <p class="sm-error">{{ $message }}</p> @enderror
                            </div>

                        </div>

                        <div class="sm-form-footer">
                            <button type="submit" class="sm-btn">
                                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                </svg>
                                Check File
                            </button>
                        </div>
                    </form>
                </div>

                <div>
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Start With a File</h2>
                                <p>{{ $strandCount }} {{ $strandCount === 1 ? 'strand' : 'strands' }} and {{ $subCount }} {{ $subCount === 1 ? 'sub-strand' : 'sub-strands' }} so far</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            <div class="sm-stack">
                                <a href="{{ route('curriculum.template', $subject) }}" class="sm-btn">Download Template (CSV)</a>
                                @if ($strandCount > 0)
                                    <a href="{{ route('curriculum.export', $subject) }}" class="sm-btn sm-btn-outline">Export Current Curriculum</a>
                                @endif
                            </div>
                            <p class="sm-hint" style="margin-top: 12px;">
                                The template has three example rows. Delete them before you upload, or they will be imported too.
                            </p>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Grades for This Level</h2>
                                <p>Use these names in the Grade column</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            @if ($classes->isEmpty())
                                <p class="sm-meta" style="margin: 0;">No {{ $subject->level_short }} grades exist yet, so every strand will apply to the whole level.</p>
                            @else
                                <div class="sm-chips">
                                    @foreach ($classes as $c)
                                        <span class="sm-chip">{{ $c->name }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

            </div>

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>How the Columns Work</h2>
                        <p>Headings can be in any order. Only Strand is required.</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 760px;">
                        <thead>
                            <tr>
                                <th>Column</th>
                                <th>Required</th>
                                <th>What to put in it</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td><code class="sm-code">Grade</code></td><td>No</td><td>A grade such as <em>Grade 4</em>, <em>4</em> or <em>PP1</em>, if the strand belongs to one grade. Leave it empty or write <em>All</em> for every grade in this level. A blank cell repeats the grade above.</td></tr>
                            <tr><td><code class="sm-code">Strand No</code></td><td>No</td><td>For example 1.0. Up to 10 characters.</td></tr>
                            <tr><td><code class="sm-code">Strand</code></td><td><strong>Yes</strong></td><td>The strand name. Leave it blank on the next rows of the same strand and it repeats the one above.</td></tr>
                            <tr><td><code class="sm-code">Sub-strand Code</code></td><td>No</td><td>For example 1.1. Up to 10 characters.</td></tr>
                            <tr><td><code class="sm-code">Sub-strand</code></td><td>No</td><td>The sub-strand name. A row with a Strand and no Sub-strand just adds the strand.</td></tr>
                            <tr><td><code class="sm-code">Suggested Lessons</code></td><td>No</td><td>A whole number from 0 to 200.</td></tr>
                            <tr><td><code class="sm-code">Specific Learning Outcomes</code></td><td>No</td><td>One outcome per line. Lines inside a cell are kept.</td></tr>
                            <tr><td><code class="sm-code">Key Inquiry Questions</code></td><td>No</td><td>One question per line.</td></tr>
                            <tr><td><code class="sm-code">Learning Experiences</code></td><td>No</td><td>The suggested activities.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);">
                    <div class="sm-howto">
                        <strong>Good to know.</strong>
                        Strands and sub-strands that already exist are matched by name (or by code), never duplicated, and never deleted.
                        In Excel, format the Strand No and Sub-strand Code columns as <em>Text</em> first, or 1.10 is saved as 1.1.
                        @if ($isAdmin)
                            In the preview you can choose to update existing sub-strands from the file. Blank cells never erase what is already saved.
                        @else
                            You can add new strands and sub-strands. Existing ones are left as they are.
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
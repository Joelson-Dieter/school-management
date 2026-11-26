<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Import Learners</h1>
                    <p class="sm-subtitle">Admit a whole class from a spreadsheet. You check everything before anything is saved.</p>
                </div>
                <a href="{{ route('students.index') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Students
                </a>
            </div>

            @include('fees._alerts')

            <div class="sm-steps">
                <div class="sm-step"><div class="sm-step-no">1</div><div><strong>Get the file ready</strong><span>Download the template, or export a class that already exists.</span></div></div>
                <div class="sm-step"><div class="sm-step-no">2</div><div><strong>Upload or paste it</strong><span>Every row is checked and listed. Nothing is saved yet.</span></div></div>
                <div class="sm-step"><div class="sm-step-no">3</div><div><strong>Confirm</strong><span>The learners are admitted, with parent logins and invoices if you chose them.</span></div></div>
            </div>

            <div class="sm-dash-grid" style="margin-bottom: 24px;">

                <form method="POST" action="{{ route('learners.upload') }}" enctype="multipart/form-data" class="sm-panel" style="margin-bottom: 0;">
                    @csrf

                    <div class="sm-panel-head">
                        <div>
                            <h2>Upload Your File</h2>
                            <p>A CSV file, or rows copied straight from Excel or Google Sheets</p>
                        </div>
                    </div>

                    <div class="sm-panel-body">

                        <div class="sm-field" style="margin-bottom: 18px;">
                            <label for="file" class="sm-label">CSV file</label>
                            <input type="file" id="file" name="file" accept=".csv,.txt,.tsv,text/csv"
                                   class="sm-input @error('file') sm-input-error @enderror" style="height: auto; padding: 9px 12px;">
                            @error('file')
                                <p class="sm-error">{{ $message }}</p>
                            @else
                                <p class="sm-hint">Up to 2 MB and {{ number_format(\App\Support\LearnerCsv::MAX_ROWS) }} learners per file.</p>
                            @enderror
                        </div>

                        <div class="sm-field" style="margin-bottom: 22px;">
                            <label for="pasted" class="sm-label">...or paste your rows here</label>
                            <textarea id="pasted" name="pasted" rows="5" class="sm-input sm-paste @error('pasted') sm-input-error @enderror"
                                      placeholder="Select the cells in Excel, copy them with the column headings on the first row, and paste here.">{{ old('pasted') }}</textarea>
                            @error('pasted') <p class="sm-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm-field" style="margin-bottom: 18px;">
                            <label for="section_id" class="sm-label">Admit into this class (default)</label>
                            <select id="section_id" name="section_id" class="sm-input @error('section_id') sm-input-error @enderror">
                                <option value="">No default: the file has Grade and Section columns</option>
                                @foreach ($classes as $class)
                                    @if ($class->sections->isNotEmpty())
                                        <optgroup label="{{ $class->name }}">
                                            @foreach ($class->sections as $section)
                                                <option value="{{ $section->id }}" @selected((int) old('section_id') === $section->id)>
                                                    {{ $class->name }} {{ $section->name }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                @endforeach
                            </select>
                            <p class="sm-hint">A file with no Grade or Section columns admits everyone here. A Grade or Section in the file overrides it.</p>
                        </div>

                        <p class="sm-detail-label" style="margin: 0 0 8px;">Also do this when the learners are admitted</p>

                        <input type="hidden" name="gen" value="0">
                        <label class="sm-check" style="margin-bottom: 10px;">
                            <input type="checkbox" name="gen" value="1" checked>
                            Generate admission numbers where the cell is blank
                        </label>

                        <label class="sm-check" style="margin-bottom: 10px;">
                            <input type="checkbox" name="parents" value="1">
                            Create parent logins (for rows that have a guardian email)
                        </label>

                        <label class="sm-check">
                            <input type="checkbox" name="invoices" value="1">
                            Generate this term's fee invoice for each learner
                        </label>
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

                <div>
                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Start With a File</h2>
                                <p>The template has three example rows: delete them first</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            <div class="sm-stack">
                                <a href="{{ route('learners.template') }}" class="sm-btn">Download Template (CSV)</a>
                            </div>

                            <form method="GET" action="{{ route('learners.export') }}" style="margin-top: 16px;">
                                <label class="sm-label" for="exp">Export existing learners</label>
                                <div class="sm-url" style="margin-top: 6px;">
                                    <select id="exp" name="school_class_id" class="sm-input" style="height: 40px;">
                                        <option value="">All grades</option>
                                        @foreach ($classes as $c)
                                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Export</button>
                                </div>
                                <p class="sm-hint" style="margin-top: 6px;">Useful as a backup, or to see the layout filled in with real data.</p>
                            </form>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel-head">
                            <div>
                                <h2>Your Classes</h2>
                                <p>Use these names in the Grade and Section columns</p>
                            </div>
                        </div>
                        <div class="sm-panel-body">
                            @forelse ($classes as $class)
                                <div class="sm-kv">
                                    <span>{{ $class->name }}</span>
                                    <span>{{ $class->sections->pluck('name')->implode(', ') ?: 'no sections' }}</span>
                                </div>
                            @empty
                                <p class="sm-meta" style="margin: 0;">No classes exist yet. <a href="{{ route('classes.create') }}" style="color: var(--sm-primary); font-weight: 600;">Add a class</a> first.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>

            <div class="sm-panel">
                <div class="sm-panel-head">
                    <div>
                        <h2>How the Columns Work</h2>
                        <p>Headings can be in any order. Other columns are ignored.</p>
                    </div>
                </div>

                <div class="sm-table-wrap">
                    <table class="sm-table" style="min-width: 760px;">
                        <thead>
                            <tr><th>Column</th><th>Required</th><th>What to put in it</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><code class="sm-code">Admission No</code></td><td>Unless generated</td><td>The learner's admission number. Leave blank to have one generated, for example ADM-{{ now()->year }}-041.</td></tr>
                            <tr><td><code class="sm-code">First Name</code>, <code class="sm-code">Last Name</code></td><td><strong>Yes</strong></td><td>Or a single <code class="sm-code">Full Name</code> column (first word is the first name). A <code class="sm-code">Middle Name</code> column is added to the first name.</td></tr>
                            <tr><td><code class="sm-code">Date of Birth</code></td><td><strong>Yes</strong></td><td>Day/month/year, for example 03/02/2018 or 3 Feb 2018.</td></tr>
                            <tr><td><code class="sm-code">Gender</code></td><td><strong>Yes</strong></td><td>Male or Female (M or F also works).</td></tr>
                            <tr><td><code class="sm-code">Grade</code></td><td>Unless a default class is chosen</td><td>Grade 4, 4, G4, PP1, or combined such as 4A or Grade 4 East.</td></tr>
                            <tr><td><code class="sm-code">Section</code> (or <code class="sm-code">Stream</code>)</td><td>If the grade has several</td><td>A, B, East, and so on. Optional when the grade has one section.</td></tr>
                            <tr><td><code class="sm-code">Guardian Name</code></td><td><strong>Yes</strong></td><td>The parent or guardian's full name.</td></tr>
                            <tr><td><code class="sm-code">Guardian Phone</code></td><td><strong>Yes</strong></td><td>A Kenyan mobile number, with or without the leading 0. Used for SMS.</td></tr>
                            <tr><td><code class="sm-code">Guardian Email</code></td><td>No</td><td>Needed to create a parent login. Brothers and sisters sharing an email share one login.</td></tr>
                            <tr><td><code class="sm-code">Relationship</code></td><td>No</td><td>Mother, Father, Guardian or Other. Defaults to Guardian.</td></tr>
                            <tr><td><code class="sm-code">Address</code></td><td>No</td><td>Home address.</td></tr>
                            <tr><td><code class="sm-code">Status</code></td><td>No</td><td>active (default), graduated, transferred or suspended.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="sm-panel-body" style="border-top: 1px solid var(--sm-border);">
                    <div class="sm-howto">
                        <strong>Good to know.</strong>
                        Learners whose admission number already exists are <strong>skipped, never duplicated</strong>, so uploading a corrected file again is safe.
                        Names typed in capitals become Title Case.
                        In Excel, format the Admission No and Guardian Phone columns as <em>Text</em> first, or the leading zero in 0712... is lost.
                        If a date looks wrong after opening the CSV, enter it as text (03/02/2018).
                        Learners are admitted without a login of their own: learner logins are created separately under Accounts.
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
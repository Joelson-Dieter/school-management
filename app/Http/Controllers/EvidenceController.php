<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\EvidenceFile;
use App\Models\EvidenceItem;
use App\Models\LessonRecord;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Support\Cbc;
use App\Support\EvidenceImages;
use App\Support\LessonKit;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceController extends Controller
{
    public function index(Request $request): View
    {
        $leader  = LessonKit::isLeader();
        $teacher = $leader ? null : LessonKit::actingTeacher();

        $base = EvidenceItem::query()
            ->when($teacher, fn ($q) => $q->where('teacher_id', $teacher->id))
            ->when($leader && $request->teacher_id, fn ($q, $id) => $q->where('teacher_id', $id))
            ->when($request->school_class_id, fn ($q, $c) => $q->where('school_class_id', $c))
            ->when($request->subject_id, fn ($q, $s) => $q->where('subject_id', $s))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->term, fn ($q, $t) => $q->where('term', $t))
            ->when($request->year, fn ($q, $y) => $q->where('year', $y))
            ->when($request->filled('shared'), fn ($q) => $q->where('shared', $request->boolean('shared')))
            ->when($request->search, fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->when($request->student_id, fn ($q, $id) => $q->whereHas('students', fn ($s) => $s->where('students.id', $id)));

        $items = (clone $base)
            ->with(['files', 'subject', 'schoolClass', 'section', 'subStrand', 'students:id,first_name,last_name'])
            ->withCount('students')
            ->orderByDesc('evidence_date')->orderByDesc('id')
            ->paginate(24)->withQueryString();

        $student = null;
        $bands   = [];

        if ($request->filled('student_id')) {
            $student = Student::with('section.schoolClass')->find($request->input('student_id'));

            if ($student) {
                $levels = DB::table('evidence_student as es')
                    ->join('evidence_items as ei', 'ei.id', '=', 'es.evidence_item_id')
                    ->where('es.student_id', $student->id)
                    ->whereNotNull('es.level')
                    ->when($teacher, fn ($q) => $q->where('ei.teacher_id', $teacher->id))
                    ->selectRaw('es.level as level, count(*) as total')->groupBy('es.level')->pluck('total', 'level');

                $bands = ['EE' => 0, 'ME' => 0, 'AE' => 0, 'BE' => 0];

                foreach ($levels as $level => $total) {
                    $band = substr((string) $level, 0, 2);

                    if (isset($bands[$band])) {
                        $bands[$band] += (int) $total;
                    }
                }
            }
        }

        $mine = (clone $base);

        return view('evidence.index', [
            'items'     => $items,
            'student'   => $student,
            'bands'     => $bands,
            'leader'    => $leader,
            'canCreate' => LessonKit::teacher() !== null,
            'teachers'  => $leader ? Teacher::with('user')->get()->sortBy(fn ($t) => $t->user?->name)->values() : collect(),
            'classes'   => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'subjects'  => Subject::orderBy('name')->get(),
            'stats'     => [
                'total'  => (clone $mine)->count(),
                'shared' => (clone $mine)->where('shared', true)->count(),
                'rated'  => DB::table('evidence_student')->whereIn('evidence_item_id', (clone $mine)->select('id'))->whereNotNull('level')->count(),
                'files'  => DB::table('evidence_files')->whereIn('evidence_item_id', (clone $mine)->select('id'))->count(),
            ],
        ]);
    }

    /**
     * Step 1 chooses the class and learning area. Step 2 is the form.
     */
    public function create(Request $request): View
    {
        $teacher = LessonKit::actingTeacher();
        $form    = LessonKit::formData($teacher->id);

        $record = $request->filled('record')
            ? LessonRecord::where('teacher_id', $teacher->id)->find($request->input('record'))
            : null;

        $assignmentId = $request->filled('assignment')
            ? (int) $request->input('assignment')
            : ($record ? LessonKit::assignmentId($teacher->id, $record->subject_id, $record->school_class_id, $record->section_id) : null);

        $sectionId = $request->input('section_id', $record?->section_id);

        $chosen = $assignmentId ? $form['assignments']->firstWhere('id', $assignmentId) : null;

        $item = new EvidenceItem(['type' => 'work_sample', 'shared' => false]);
        $item->evidence_date = $record?->lesson_date ?? today();
        $item->fill([
            'strand_id'     => $record?->strand_id,
            'sub_strand_id' => $record?->sub_strand_id,
            'lesson_record_id' => $record?->id,
        ]);

        return view('evidence.form', $form + [
            'item'         => $item,
            'editing'      => false,
            'assignmentId' => $chosen?->id,
            'chosen'       => $chosen,
            'sectionId'    => $chosen ? ($chosen->section_id ?: $sectionId) : null,
            'learners'     => $chosen ? $this->learners($chosen->school_class_id, $chosen->section_id ?: $sectionId) : collect(),
            'assessments'  => $chosen ? $this->assessments($chosen->subject_id, $chosen->school_class_id) : collect(),
            'selected'     => [],
            'ratings'      => $chosen ? Cbc::ratings(Cbc::scaleForLevel($chosen->schoolClass?->level)) : [],
            'maxFiles'     => config('lessons.max_files'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function show(EvidenceItem $item): View
    {
        $this->authorizeView($item);

        $item->load(['files', 'subject', 'schoolClass', 'section', 'strand', 'subStrand', 'teacher.user', 'students', 'record', 'assessment']);

        return view('evidence.show', ['item' => $item, 'owner' => $this->owns($item)]);
    }

    public function edit(EvidenceItem $item): View
    {
        $this->authorizeOwner($item);

        $teacher = LessonKit::actingTeacher();
        $form    = LessonKit::formData($teacher->id);
        $item->load(['files', 'students', 'schoolClass']);

        $assignmentId = LessonKit::assignmentId($teacher->id, $item->subject_id, $item->school_class_id, $item->section_id);
        $chosen       = $form['assignments']->firstWhere('id', $assignmentId);

        $learners = $this->learners($item->school_class_id, $item->section_id)
            ->merge($item->students)->unique('id')->sortBy('first_name')->values();

        return view('evidence.form', $form + [
            'item'         => $item,
            'editing'      => true,
            'assignmentId' => $assignmentId,
            'chosen'       => $chosen,
            'sectionId'    => $item->section_id,
            'learners'     => $learners,
            'assessments'  => $this->assessments($item->subject_id, $item->school_class_id),
            'selected'     => $item->students->mapWithKeys(fn ($s) => [$s->id => ['level' => $s->pivot->level, 'comment' => $s->pivot->comment]])->all(),
            'ratings'      => Cbc::ratings(Cbc::scaleForLevel($item->schoolClass?->level)),
            'maxFiles'     => config('lessons.max_files'),
        ]);
    }

    public function update(Request $request, EvidenceItem $item): RedirectResponse
    {
        $this->authorizeOwner($item);

        return $this->save($request, $item);
    }

    public function destroy(EvidenceItem $item): RedirectResponse
    {
        $this->authorizeOwner($item);

        foreach ($item->files as $file) {
            EvidenceImages::delete($file->path, $file->thumb_path);
        }

        $item->delete();

        return redirect()->route('evidence.index')->with('success', 'Evidence deleted.');
    }

    public function share(EvidenceItem $item): RedirectResponse
    {
        $this->authorizeOwner($item);

        $item->update(['shared' => ! $item->shared]);

        return back()->with('success', $item->shared
            ? 'Shared. The parents of the tagged learners can now see it in the portal.'
            : 'No longer shared with parents.');
    }

    /**
     * Serve a file to staff. Photos and PDFs open in the browser.
     */
    public function file(Request $request, EvidenceFile $file): StreamedResponse
    {
        $item = $file->item;
        $this->authorizeView($item);

        return self::stream($file, $request->boolean('thumb'));
    }

    /**
     * Shared by the staff and portal controllers.
     */
    public static function stream(EvidenceFile $file, bool $thumb = false): StreamedResponse
    {
        $path = $thumb && $file->thumb_path ? $file->thumb_path : $file->path;
        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $file->original_name, [
            'Content-Type'           => $thumb && $file->thumb_path ? 'image/jpeg' : $file->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=3600',
        ]);
    }

    /* ---------------------------------------------------------------- */

    private function save(Request $request, ?EvidenceItem $item): RedirectResponse
    {
        $teacher = LessonKit::actingTeacher();
        $scope   = LessonKit::scope($request, $teacher);
        $class   = SchoolClass::findOrFail($scope['school_class_id']);
        $ratings = array_keys(Cbc::ratings(Cbc::scaleForLevel($class->level)));

        $existingFiles = $item ? $item->files()->count() : 0;
        $remove        = $item ? array_map('intval', (array) $request->input('remove_files', [])) : [];
        $kept          = $existingFiles - $item?->files()->whereIn('id', $remove)->count();
        $room          = max(0, (int) config('lessons.max_files') - (int) $kept);

        $data = $request->validate([
            'type'             => ['required', Rule::in(array_keys(config('lessons.evidence_types')))],
            'title'            => ['required', 'string', 'max:200'],
            'description'      => ['nullable', 'string', 'max:4000'],
            'evidence_date'    => ['required', 'date', 'before_or_equal:today'],
            'assessment_id'    => ['nullable', 'integer'],
            'lesson_record_id' => ['nullable', 'integer'],
            'students'         => ['required', 'array', 'min:1'],
            'students.*'       => ['integer'],
            'levels'           => ['nullable', 'array'],
            'levels.*'         => ['nullable', Rule::in($ratings)],
            'comments'         => ['nullable', 'array'],
            'comments.*'       => ['nullable', 'string', 'max:500'],
            'files'            => ['nullable', 'array', 'max:' . $room],
            'files.*'          => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:' . ((int) config('lessons.max_file_mb') * 1024)],
        ], [
            'students.required' => 'Tick at least one learner.',
            'students.min'      => 'Tick at least one learner.',
            'files.max'         => "An item can hold at most " . config('lessons.max_files') . " files.",
            'files.*.mimes'     => 'Files must be photos (JPG, PNG, WebP) or PDFs.',
            'files.*.max'       => 'Each file can be at most ' . config('lessons.max_file_mb') . ' MB.',
        ]);

        $uploads = array_values(array_filter((array) $request->file('files', [])));

        if ($kept + count($uploads) === 0 && blank($data['description'] ?? null)) {
            throw ValidationException::withMessages(['description' => 'Add a photo, a file or a written description of what the learner did.']);
        }

        // Learners must be in this grade (and section, if one is set)
        $allowed = $this->learners($scope['school_class_id'], $scope['section_id'])->pluck('id')
            ->merge($item ? $item->students()->pluck('students.id') : collect())->map(fn ($i) => (int) $i)->all();

        $ids = array_values(array_unique(array_map('intval', $data['students'])));

        if (array_diff($ids, $allowed) !== []) {
            throw ValidationException::withMessages(['students' => 'Some of the chosen learners are not in this class.']);
        }

        // Photos can only show learners whose family has agreed
        $hasPhoto = collect($uploads)->contains(fn ($f) => str_starts_with((string) $f->getMimeType(), 'image/'))
            || ($item && $item->files()->where('mime', 'like', 'image/%')->whereNotIn('id', $remove)->exists());

        if ($hasPhoto) {
            $blocked = Student::whereIn('id', $ids)->where('media_consent', false)->get();

            if ($blocked->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'students' => 'No photo consent is on record for: ' . $blocked->pluck('full_name')->implode(', ')
                        . '. Untick them, or use a written observation without a photo.',
                ]);
            }
        }

        $assessmentId = null;

        if (! empty($data['assessment_id'])) {
            $assessmentId = Assessment::where('id', $data['assessment_id'])
                ->where('subject_id', $scope['subject_id'])->where('school_class_id', $scope['school_class_id'])->value('id');
        }

        $recordId = null;

        if (! empty($data['lesson_record_id'])) {
            $recordId = LessonRecord::where('teacher_id', $teacher->id)->where('id', $data['lesson_record_id'])->value('id');
        }

        $date   = Carbon::parse($data['evidence_date']);
        $fields = $scope + [
            'type'             => $data['type'],
            'title'            => trim($data['title']),
            'description'      => $data['description'] ?? null,
            'evidence_date'    => $date,
            'term'             => LessonKit::term($date),
            'year'             => $date->year,
            'assessment_id'    => $assessmentId,
            'lesson_record_id' => $recordId,
            'shared'           => $request->boolean('shared'),
        ];

        $saved = [];

        try {
            DB::transaction(function () use (&$item, $fields, $teacher, $ids, $data, $uploads, $remove, &$saved) {
                if ($item) {
                    $item->update($fields);

                    foreach ($item->files()->whereIn('id', $remove)->get() as $old) {
                        EvidenceImages::delete($old->path, $old->thumb_path);
                        $old->delete();
                    }
                } else {
                    $item = EvidenceItem::create($fields + ['teacher_id' => $teacher->id]);
                }

                $sync = [];

                foreach ($ids as $id) {
                    $sync[$id] = [
                        'level'   => ($data['levels'][$id] ?? null) ?: null,
                        'comment' => trim((string) ($data['comments'][$id] ?? '')) ?: null,
                    ];
                }

                $item->students()->sync($sync);

                foreach ($uploads as $upload) {
                    $meta    = EvidenceImages::store($upload, 'evidence/' . $fields['year'] . '/' . $item->id);
                    $saved[] = $meta;
                    $item->files()->create($meta);
                }
            });
        } catch (\Throwable $e) {
            foreach ($saved as $meta) {
                EvidenceImages::delete($meta['path'], $meta['thumb_path']);
            }

            throw $e;
        }

        return redirect()->route('evidence.show', $item)->with('success', 'Evidence saved.');
    }

    private function learners(int $classId, $sectionId = null)
    {
        return Student::whereHas('section', fn ($q) => $q->where('school_class_id', $classId))
            ->when($sectionId, fn ($q, $s) => $q->where('section_id', $s))
            ->where('status', 'active')
            ->orderBy('first_name')->orderBy('last_name')
            ->get();
    }

    private function assessments(int $subjectId, int $classId)
    {
        return Assessment::where('subject_id', $subjectId)->where('school_class_id', $classId)
            ->orderByDesc('assessed_on')->limit(40)->get(['id', 'title', 'assessed_on']);
    }

    private function owns(EvidenceItem $item): bool
    {
        $teacher = LessonKit::teacher();

        return $teacher !== null && (int) $teacher->id === (int) $item->teacher_id;
    }

    private function authorizeOwner(EvidenceItem $item): void
    {
        abort_unless($this->owns($item), 403, 'Only the teacher who added this evidence can change it.');
    }

    private function authorizeView(EvidenceItem $item): void
    {
        abort_unless(LessonKit::isLeader() || $this->owns($item), 403);
    }
}
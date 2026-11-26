<?php

namespace App\Http\Controllers;

use App\Models\EvidenceFile;
use App\Models\EvidenceItem;
use App\Models\Student;
use App\Support\LessonKit;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What parents and learners see: only items the teacher has shared, and only their own child's rating.
 */
class PortalEvidenceController extends Controller
{
    public function index(Request $request, Student $student): View
    {
        $this->authorizeChild($student);
        $student->loadMissing('section.schoolClass');

        $items = EvidenceItem::with(['files', 'subject', 'subStrand'])
            ->where('shared', true)
            ->whereHas('students', fn ($q) => $q->where('students.id', $student->id))
            ->when($request->subject_id, fn ($q, $s) => $q->where('subject_id', $s))
            ->when($request->year, fn ($q, $y) => $q->where('year', $y))
            ->when($request->term, fn ($q, $t) => $q->where('term', $t))
            ->orderByDesc('evidence_date')->orderByDesc('id')
            ->paginate(12)->withQueryString();

        // This child's own level and comment for each item
        $mine = \Illuminate\Support\Facades\DB::table('evidence_student')
            ->where('student_id', $student->id)
            ->whereIn('evidence_item_id', $items->pluck('id'))
            ->get()->keyBy('evidence_item_id');

        $subjects = EvidenceItem::where('shared', true)
            ->whereHas('students', fn ($q) => $q->where('students.id', $student->id))
            ->with('subject:id,name')->get()->pluck('subject')->filter()->unique('id')->sortBy('name')->values();

        return view('portal.evidence', [
            'student'  => $student,
            'items'    => $items,
            'mine'     => $mine,
            'subjects' => $subjects,
            'children' => $this->children(),
        ]);
    }

    public function file(Request $request, Student $student, EvidenceFile $file): StreamedResponse
    {
        $this->authorizeChild($student);

        $allowed = EvidenceItem::where('id', $file->evidence_item_id)
            ->where('shared', true)
            ->whereHas('students', fn ($q) => $q->where('students.id', $student->id))
            ->exists();

        abort_unless($allowed, 404);

        return EvidenceController::stream($file, $request->boolean('thumb'));
    }

    /* ---------------------------------------------------------------- */

    private function children()
    {
        $user  = auth()->user();
        $query = Student::with('section.schoolClass');

        if ($user->hasRole('parent')) {
            $query->whereHas('guardians', fn ($q) => $q->where('users.id', $user->id));
        } else {
            $query->where('user_id', $user->id);
        }

        return $query->orderBy('first_name')->get();
    }

    private function authorizeChild(Student $student): void
    {
        abort_unless($this->children()->contains('id', $student->id), 403);
    }
}
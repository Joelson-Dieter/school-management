<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Support\SupportCard;
use Illuminate\View\View;

/**
 * A parent's view of their child's support groups. Parents only: the route is
 * inside the parent-only portal group.
 */
class PortalSupportController extends Controller
{
    public function index(Student $student): View
    {
        $children = $this->children();

        abort_unless($children->contains('id', $student->id), 403);

        $student->loadMissing('section.schoolClass');

        return view('portal.support', [
            'student'  => $student,
            'children' => $children,
            'enabled'  => SupportCard::enabled(),
            'items'    => SupportCard::forStudent($student, true),
        ]);
    }

    private function children()
    {
        return Student::with('section.schoolClass')
            ->whereHas('guardians', fn ($q) => $q->where('users.id', auth()->id()))
            ->orderBy('first_name')
            ->get();
    }
}
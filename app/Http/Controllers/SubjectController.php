<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\Subject;
use App\Support\Cbc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(Request $request): View
    {
        $order = array_keys(Cbc::LEVELS);

        $subjects = Subject::withCount(['strands', 'assignments'])
            ->when($request->level, fn ($q, $level) => $q->where('level', $level))
            ->when($request->search, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get()
            ->sortBy(fn ($s) => array_search($s->level, $order))
            ->values();

        return view('subjects.index', [
            'subjects'    => $subjects,
            'levelCounts' => Subject::selectRaw('level, count(*) as total')->groupBy('level')->pluck('total', 'level'),
            'stats' => [
                'subjects'    => Subject::count(),
                'strands'     => Strand::count(),
                'sub_strands' => SubStrand::count(),
                'unstaffed'   => Subject::doesntHave('assignments')->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $level = array_key_exists($request->query('level'), Cbc::LEVELS)
            ? $request->query('level')
            : 'upper_primary';

        return view('subjects.create', [
            'subject' => new Subject([
                'level'            => $level,
                'is_core'          => true,
                'lessons_per_week' => 3,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $subject = Subject::create($data);

        return redirect()
            ->route('subjects.show', $subject)
            ->with('success', 'Learning area added. Now add its strands and sub-strands.');
    }

    public function show(Subject $subject): View
    {
        $subject->load([
            'strands.subStrands',
            'strands.schoolClass',
            'assignments.teacher.user',
            'assignments.schoolClass',
            'assignments.section',
        ]);

        $classes = SchoolClass::orderBy('name')->get()
            ->sortBy('name', SORT_NATURAL)
            ->filter(fn ($c) => $c->level === $subject->level)
            ->values();

        return view('subjects.show', compact('subject', 'classes'));
    }

    public function edit(Subject $subject): View
    {
        return view('subjects.edit', compact('subject'));
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $subject->update($this->validated($request, $subject));

        return redirect()
            ->route('subjects.show', $subject)
            ->with('success', 'Learning area updated successfully.');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        if ($subject->assignments()->exists()) {
            return redirect()
                ->route('subjects.show', $subject)
                ->with('error', 'Teachers are still assigned to this learning area. Remove those assignments first.');
        }

        $subject->delete();

        return redirect()
            ->route('subjects.index')
            ->with('success', 'Learning area deleted, together with its strands and sub-strands.');
    }

    private function validated(Request $request, ?Subject $subject = null): array
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('subjects', 'name')
                    ->where('level', $request->input('level'))
                    ->ignore($subject?->id),
            ],
            'code' => [
                'required', 'string', 'max:20',
                Rule::unique('subjects', 'code')->ignore($subject?->id),
            ],
            'level'            => ['required', Rule::in(array_keys(Cbc::LEVELS))],
            'pathway'          => ['nullable', Rule::in(array_keys(Cbc::PATHWAYS))],
            'lessons_per_week' => ['required', 'integer', 'min:1', 'max:15'],
            'description'      => ['nullable', 'string', 'max:1000'],
        ], [
            'name.unique' => 'This level already has a learning area with that name.',
        ]);

        $data['is_core'] = $request->boolean('is_core');

        // Pathways only exist in Senior School
        if ($data['level'] !== 'senior') {
            $data['pathway'] = null;
        }

        return $data;
    }
}
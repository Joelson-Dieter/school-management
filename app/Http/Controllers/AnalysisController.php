<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Subject;
use App\Models\Teacher;
use App\Support\Analysis;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalysisController extends Controller
{
    public function index(Request $request): View
    {
        $scope   = Analysis::scopeFor($request->user());
        $classes = Analysis::classesFor($scope);
        $f       = Analysis::filters($request, $classes);
        $lookups = Analysis::lookups();

        $compare = $f['class_id']
            ? Analysis::aggregate($f, $scope, ['section' => 's.section_id'])
                ->sortBy(fn ($g) => ($lookups['sections']->get($g['section'])?->name ?? ''), SORT_NATURAL)->values()
            : Analysis::aggregate($f, $scope, ['class' => 'a.school_class_id'])
                ->sortBy(fn ($g) => ($lookups['classes']->get($g['class'])?->name ?? ''), SORT_NATURAL)->values();

        return view('analysis.index', [
            'f'                 => $f,
            'qs'                => Analysis::query($f),
            'classes'           => $classes,
            'years'             => Analysis::years(),
            'lookups'           => $lookups,
            'overall'           => Analysis::aggregate($f, $scope)->first(),
            'areas'             => Analysis::aggregate($f, $scope, ['subject' => 'a.subject_id'])->sortBy('meeting')->values(),
            'topics'            => Analysis::topics($f, $scope),
            'compare'           => $compare,
            'comparingSections' => (bool) $f['class_id'],
            'support'           => Analysis::learnersNeedingSupport($f, $scope),
        ]);
    }

    public function subject(Request $request, Subject $subject): View
    {
        $user    = $request->user();
        $scope   = Analysis::scopeFor($user);
        $classes = Analysis::classesFor($scope)->filter(fn ($c) => $c->level === $subject->level)->values();

        $f               = Analysis::filters($request, $classes);
        $f['subject_id'] = $subject->id;

        $subs         = Analysis::aggregate($f, $scope, ['strand' => 'a.strand_id', 'sub' => 'a.sub_strand_id'])->keyBy('key');
        $strandTotals = Analysis::aggregate($f, $scope, ['strand' => 'a.strand_id'])->keyBy('key');

        // The curriculum outline, with performance beside each sub-strand
        $outline = $subject->strands()->with('subStrands')->get()
            ->filter(fn ($s) => ! $f['class_id'] || ! $s->school_class_id || $s->school_class_id === $f['class_id'])
            ->values()
            ->map(fn ($strand) => [
                'strand'     => $strand,
                'total'      => $strandTotals->get((string) $strand->id),
                'strandOnly' => $subs->get($strand->id . '|'),
                'subs'       => $strand->subStrands->map(fn ($sub) => [
                    'sub' => $sub,
                    'g'   => $subs->get($strand->id . '|' . $sub->id),
                ]),
            ]);

        $lookups = Analysis::lookups();

        $compare = $f['class_id']
            ? Analysis::aggregate($f, $scope, ['section' => 's.section_id'])
                ->sortBy(fn ($g) => ($lookups['sections']->get($g['section'])?->name ?? ''), SORT_NATURAL)->values()
            : Analysis::aggregate($f, $scope, ['class' => 'a.school_class_id'])
                ->sortBy(fn ($g) => ($lookups['classes']->get($g['class'])?->name ?? ''), SORT_NATURAL)->values();

        $assessments = Assessment::with(['schoolClass', 'section', 'subStrand'])
            ->withCount('results')
            ->where('subject_id', $subject->id)
            ->where('year', $f['year'])
            ->when($f['term'], fn ($q, $t) => $q->where('term', $t))
            ->when($f['class_id'], fn ($q, $c) => $q->where('school_class_id', $c))
            ->latest('assessed_on')->latest('id')
            ->limit(60)
            ->get()
            ->filter(fn ($a) => Analysis::allows($scope, (int) $a->school_class_id, (int) $a->subject_id))
            ->take(25)
            ->values();

        return view('analysis.subject', [
            'subject'       => $subject,
            'f'             => $f,
            'qs'            => Analysis::query($f),
            'classes'       => $classes,
            'years'         => Analysis::years(),
            'lookups'       => $lookups,
            'overall'       => Analysis::aggregate($f, $scope)->first(),
            'outline'       => $outline,
            'unlinked'      => $subs->get('|'),
            'compare'       => $compare,
            'comparingSections' => (bool) $f['class_id'],
            'trend'         => Analysis::termTrend($f, $scope),
            'assessments'   => $assessments,
            'byAssessment'  => Analysis::aggregate($f, $scope, ['assessment' => 'r.assessment_id'])->keyBy('assessment'),
            'support'       => Analysis::learnersNeedingSupport($f, $scope),
            'isAdmin'       => $user->hasRole('admin'),
            'myTeacherId'   => $user->hasRole('teacher') ? Teacher::where('user_id', $user->id)->value('id') : null,
        ]);
    }
}
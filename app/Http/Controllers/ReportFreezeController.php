<?php

namespace App\Http\Controllers;

use App\Models\ReportFreeze;
use App\Models\ReportFreezeChange;
use App\Models\ReportFreezeStudent;
use App\Models\ReportOverride;
use App\Models\ReportPublication;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Support\FeeBilling;
use App\Support\Freeze\Freeze;
use App\Support\Freeze\Overrides;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class ReportFreezeController extends Controller
{
    private function isApprover(Request $r): bool { return $r->user()->hasAnyRole(['admin', 'headteacher']); }

    public function index(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $term = max(1, min(3, (int) $request->input('term', $term)));
        $year = max(2020, min(2100, (int) $request->input('year', $year)));
        $user = $request->user();

        $freezes = ReportFreeze::whereNull('lifted_at')->where('term', $term)->where('year', $year)->get()->keyBy('school_class_id');
        $pubs    = ReportPublication::where('status', 'published')->where('term', $term)->where('year', $year)->get()->keyBy('school_class_id');
        $open    = ReportOverride::whereIn('report_freeze_id', $freezes->pluck('id'))->whereIn('status', ['requested', 'approved'])->get()->keyBy('report_freeze_id');

        $rows = SchoolClass::all()->sortBy('name', SORT_NATURAL)->values()->map(function ($c) use ($freezes, $pubs, $open, $user) {
            $f = $freezes->get($c->id);

            return ['class' => $c, 'freeze' => $f, 'pub' => $pubs->get($c->id), 'open' => $f ? $open->get($f->id) : null, 'canRequest' => $f ? Overrides::canRequest($user, $f) : false];
        });

        return view('reports.freeze.index', [
            'term' => $term, 'year' => $year, 'rows' => $rows, 'isApprover' => $this->isApprover($request),
            'unfrozen' => $rows->filter(fn ($r) => $r['pub'] && ! $r['freeze'])->count(),
            'waiting' => $this->isApprover($request) ? ReportOverride::with(['freeze.schoolClass', 'requester'])->where('status', 'requested')->orderBy('requested_at')->get() : collect(),
            'mine' => ReportOverride::with('freeze.schoolClass')->where('requested_by', $user->id)->orderByDesc('id')->limit(8)->get(),
            'broken' => ReportFreeze::with('schoolClass')->whereNull('lifted_at')->where('integrity_ok', false)->get(),
        ]);
    }

    /* ================================================================
     |  Freezing, checking, lifting
     * ================================================================ */

    public function freezeNow(Request $request): RedirectResponse
    {
        $d = $request->validate(['term' => ['required', 'integer', 'between:1,3'], 'year' => ['required', 'integer', 'between:2020,2100'], 'classes' => ['required', 'array', 'min:1'], 'classes.*' => ['integer', 'exists:school_classes,id']],
            ['classes.required' => 'Tick at least one grade.']);

        foreach ($d['classes'] as $id) {
            Freeze::freeze((int) $id, (int) $d['term'], (int) $d['year'], $request->user()->id, 'manual');
        }

        return back()->with('success', count($d['classes']) . ' ' . (count($d['classes']) === 1 ? 'grade was' : 'grades were') . ' frozen.');
    }

    public function freezePublished(Request $request): RedirectResponse
    {
        $n = 0;

        foreach (ReportPublication::where('status', 'published')->get() as $p) {
            if (! Freeze::forClass($p->school_class_id, $p->term, $p->year)) {
                Freeze::freeze($p->school_class_id, $p->term, $p->year, $request->user()->id, 'publish');
                $n++;
            }
        }

        return back()->with('success', $n ? "{$n} published report card " . ($n === 1 ? 'set was' : 'sets were') . ' frozen.' : 'Every published report card is already frozen.');
    }

    public function show(Request $request, ReportFreeze $freeze): View
    {
        $freeze->load(['schoolClass', 'freezer']);

        return view('reports.freeze.show', [
            'f' => $freeze, 'overrides' => $freeze->overrides()->with(['requester', 'decider', 'student'])->limit(20)->get(),
            'changes' => $freeze->changes()->with(['student', 'user'])->paginate(15),
            'students' => Student::whereIn('id', ReportFreezeStudent::where('report_freeze_id', $freeze->id)->select('student_id'))->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'admission_no']),
            'canRequest' => $freeze->isActive() && Overrides::canRequest($request->user(), $freeze),
            'hasOpen' => $freeze->overrides()->whereIn('status', ['requested', 'approved'])->exists(),
            'published' => ReportPublication::where('school_class_id', $freeze->school_class_id)->where('term', $freeze->term)->where('year', $freeze->year)->where('status', 'published')->exists(),
            'isApprover' => $this->isApprover($request), 'isAdmin' => $request->user()->hasRole('admin'),
        ]);
    }

    public function verify(ReportFreeze $freeze): RedirectResponse
    {
        $ok = Freeze::verify($freeze, true);

        return back()->with($ok ? 'success' : 'error', $ok ? 'The data matches the seal. Nothing has changed since it was frozen or last corrected.'
            : 'The marks, comments or attendance no longer match the seal. Something changed outside an approved correction.');
    }

    public function rebaseline(Request $request, ReportFreeze $freeze): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:300']], ['reason.min' => 'Say what you found and why the current data is right.']);

        Freeze::rebaseline($freeze, $d['reason'], $request->user());

        return back()->with('success', 'Accepted. The data is sealed again as it is now, and the revision moved on.');
    }

    public function lift(Request $request, ReportFreeze $freeze): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:300']]);

        if (ReportPublication::where('school_class_id', $freeze->school_class_id)->where('term', $freeze->term)->where('year', $freeze->year)->where('status', 'published')->exists()) {
            return back()->with('error', 'These report cards are published, so the freeze cannot be lifted. Ask for an approved correction instead.');
        }

        Freeze::lift($freeze, $d['reason'], $request->user());

        return redirect()->route('freeze.index', ['term' => $freeze->term, 'year' => $freeze->year])->with('success', 'The freeze was lifted.');
    }

    /* ================================================================
     |  Corrections
     * ================================================================ */

    public function requestOverride(Request $request, ReportFreeze $freeze): RedirectResponse
    {
        $d = $request->validate([
            'reason' => ['required', 'string', 'min:15', 'max:1500'], 'marks' => ['nullable', 'boolean'], 'comments' => ['nullable', 'boolean'], 'attendance' => ['nullable', 'boolean'],
            'student_id' => ['nullable', 'integer'], 'days' => ['required', 'integer', 'min:1', 'max:' . (int) config('freeze.max_days', 14)],
        ], ['reason.min' => 'Explain what is wrong and what will be corrected, in at least a sentence.']);

        if (! $request->boolean('marks') && ! $request->boolean('comments') && ! $request->boolean('attendance')) {
            throw ValidationException::withMessages(['marks' => 'Choose what needs correcting: marks, comments or attendance.']);
        }

        if (! empty($d['student_id']) && ! ReportFreezeStudent::where('report_freeze_id', $freeze->id)->where('student_id', $d['student_id'])->exists()) {
            throw ValidationException::withMessages(['student_id' => 'That learner is not in this grade\'s report cards.']);
        }

        try {
            $o = Overrides::request($freeze, $d + ['marks' => $request->boolean('marks'), 'comments' => $request->boolean('comments'), 'attendance' => $request->boolean('attendance')], $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('freeze.override', $o)->with('success', 'Requested. The headteacher has been asked to approve it.');
    }

    public function override(Request $request, ReportOverride $override): View
    {
        $this->authorizeView($request, $override);

        $override->load(['freeze.schoolClass', 'student', 'requester', 'decider', 'closer']);

        return view('reports.freeze.override', [
            'o' => $override, 'changes' => ReportFreezeChange::with(['student', 'user'])->where('report_override_id', $override->id)->orderBy('id')->paginate(40),
            'isApprover' => $this->isApprover($request) && ((int) $override->requested_by !== (int) $request->user()->id || $request->user()->hasRole('admin')),
            'mine' => (int) $override->requested_by === (int) $request->user()->id,
        ]);
    }

    public function approve(Request $request, ReportOverride $override): RedirectResponse
    {
        $d = $request->validate(['note' => ['nullable', 'string', 'max:300']]);

        try {
            Overrides::approve($override, $request->user(), $d['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Approved. The requester can now make the changes until ' . $override->fresh()->expires_at->format('d M Y, H:i') . '.' . ($override->fresh()->integrity_ok === false ? ' Warning: the data had already changed outside a correction before this window opened.' : ''));
    }

    public function reject(Request $request, ReportOverride $override): RedirectResponse
    {
        $d = $request->validate(['note' => ['required', 'string', 'max:300']], ['note.required' => 'Say why it is not approved.']);

        try {
            Overrides::reject($override, $request->user(), $d['note']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Not approved. The requester has been told.');
    }

    public function cancel(Request $request, ReportOverride $override): RedirectResponse
    {
        abort_unless((int) $override->requested_by === (int) $request->user()->id || $this->isApprover($request), 403);

        try {
            Overrides::cancel($override);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('freeze.index', ['term' => $override->freeze->term, 'year' => $override->freeze->year])->with('success', 'Cancelled.');
    }

    public function close(Request $request, ReportOverride $override): RedirectResponse
    {
        abort_unless((int) $override->requested_by === (int) $request->user()->id || $this->isApprover($request), 403);

        $d = $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        try {
            $o = Overrides::close($override, $request->user(), $d['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $o->changes_count > 0
            ? "Finished. {$o->changes_count} " . ($o->changes_count === 1 ? 'change' : 'changes') . " to {$o->learners_count} " . ($o->learners_count === 1 ? 'learner' : 'learners') . ' were recorded, and the report cards are frozen again at revision ' . $o->freeze->revision . '.'
            : 'Finished. Nothing was changed, so the report cards stay at the same revision.');
    }

    public function export(Request $request, ReportOverride $override)
    {
        $this->authorizeView($request, $override);

        $override->load('freeze.schoolClass');

        return response()->streamDownload(function () use ($override) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['When', 'Who', 'Type', 'Learner', 'Action', 'What', 'Was', 'Now']);

            foreach (ReportFreezeChange::with(['student', 'user'])->where('report_override_id', $override->id)->orderBy('id')->cursor() as $c) {
                $fmt = fn ($a) => collect($a ?? [])->map(fn ($v, $k) => "{$k}: " . ($v ?? '-'))->implode('; ');

                fputcsv($out, [$c->created_at->format('Y-m-d H:i'), $c->user?->name, $c->kind, $c->student?->full_name, $c->action, $c->summary, $fmt($c->old_values), $fmt($c->new_values)]);
            }

            fclose($out);
        }, 'Report-correction-' . $override->id . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function authorizeView(Request $request, ReportOverride $o): void
    {
        abort_unless($this->isApprover($request) || (int) $o->requested_by === (int) $request->user()->id, 404);
    }
}
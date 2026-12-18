<?php

namespace App\Http\Controllers;

use App\Models\ReportPublication;
use App\Models\Student;
use App\Support\FeeBilling;
use App\Support\Notify\Notifier;
use App\Support\ReportRelease;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportReleaseController extends Controller
{
    public function index(Request $request): View
    {
        [$term, $year] = $this->period($request);

        $rows   = ReportRelease::overview($term, $year);
        $active = $rows->filter(fn ($r) => $r['learners'] > 0);

        $prev = $term > 1 ? [$term - 1, $year] : [3, $year - 1];
        $next = $term < 3 ? [$term + 1, $year] : [1, $year + 1];

        return view('reports.release.index', [
            'rows'      => $rows,
            'term'      => $term,
            'year'      => $year,
            'prev'      => $prev,
            'next'      => $next,
            'enabled'   => ReportRelease::enabled(),
            'stats'     => [
                'grades'    => $active->count(),
                'published' => $active->where('published', true)->count(),
                'ready'     => $active->filter(fn ($r) => ! $r['published'] && in_array($r['state'], ['ready', 'warn'], true))->count(),
                'blocked'   => $active->filter(fn ($r) => ! $r['published'] && $r['state'] === 'blocked')->count(),
            ],
        ]);
    }

    /**
     * Step 1 of publishing: show exactly what would happen.
     */
    public function preview(Request $request): View|RedirectResponse
    {
        [$term, $year] = $this->period($request);

        $ids = collect((array) $request->input('classes', []))->map(fn ($i) => (int) $i)->filter()->values()->all();

        if (! $ids) {
            return redirect()->route('reports.release', compact('term', 'year'))->with('error', 'Tick at least one grade.');
        }

        $rows       = ReportRelease::overview($term, $year)->filter(fn ($r) => in_array($r['class']->id, $ids, true));
        $selectable = $rows->filter(fn ($r) => ! $r['published'] && in_array($r['state'], ['ready', 'warn'], true))->values();

        if ($selectable->isEmpty()) {
            return redirect()->route('reports.release', compact('term', 'year'))
                ->with('error', 'None of those grades can be published. They are already published, or have no results yet.');
        }

        $classIds = $selectable->pluck('class.id')->all();

        $students = Student::with(['section.schoolClass', 'guardians'])
            ->where('status', 'active')
            ->whereHas('section', fn ($q) => $q->whereIn('school_class_id', $classIds))
            ->orderBy('first_name')->orderBy('last_name')
            ->get();

        $plan = ReportRelease::plan($students);

        $sample = function (string $channel) use ($plan, $term, $year) {
            $target = $plan[$channel]->first() ?? [
                'to' => '', 'name' => 'Mrs. Wanjiku', 'user_id' => null, 'students' => [0], 'learners' => ['Amina'],
            ];

            return ReportRelease::compose($target, $channel, $term, $year);
        };

        return view('reports.release.preview', [
            'rows'        => $selectable,
            'skipped'     => $rows->reject(fn ($r) => $selectable->contains(fn ($s) => $s['class']->id === $r['class']->id))->values(),
            'term'        => $term,
            'year'        => $year,
            'learners'    => $students->count(),
            'plan'        => $plan,
            'sampleSms'   => $sample('sms'),
            'sampleEmail' => $sample('email'),
            'hasWarnings' => $selectable->contains(fn ($r) => $r['state'] === 'warn'),
        ]);
    }

    public function publish(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'term'      => ['required', 'integer', 'between:1,3'],
            'year'      => ['required', 'integer', 'between:2020,2100'],
            'classes'   => ['required', 'array', 'min:1'],
            'classes.*' => ['integer'],
        ], ['classes.required' => 'Tick at least one grade.']);

        $term = (int) $data['term'];
        $year = (int) $data['year'];
        $ids  = array_map('intval', $data['classes']);

        // Worked out again here, so a stale preview is never trusted
        $selectable = ReportRelease::overview($term, $year)
            ->filter(fn ($r) => in_array($r['class']->id, $ids, true) && ! $r['published'] && in_array($r['state'], ['ready', 'warn'], true))
            ->values();

        if ($selectable->isEmpty()) {
            return redirect()->route('reports.release', compact('term', 'year'))
                ->with('error', 'Nothing could be published. The grades were already published or have no results.');
        }

        if ($selectable->contains(fn ($r) => $r['state'] === 'warn') && ! $request->boolean('confirm')) {
            return redirect()->route('reports.release.preview', ['term' => $term, 'year' => $year, 'classes' => $ids])
                ->with('error', 'Tick the box to publish the grades that still have gaps.');
        }

        $result = ReportRelease::publish($selectable->pluck('class.id')->all(), $term, $year, $request->user()->id, $request->boolean('notify'));

        // A few go out straight away. The scheduler sends the rest.
        Notifier::flushLater(
            $result['messages']->filter(fn ($m) => ! $m->send_after || $m->send_after->lte(now()))->take(60)
        );

        $message = "Published Term {$term} {$year} report cards for {$result['published']} "
            . ($result['published'] === 1 ? 'grade' : 'grades') . '.';

        if ($request->boolean('notify')) {
            $message .= $result['messages']->isEmpty()
                ? ' No new messages were queued. Parents may already have been told.'
                : " Parents are being told: {$result['sms']} by SMS, {$result['email']} by email"
                    . ($result['no_contact'] ? ", and {$result['no_contact']} learners have no parent contact." : '.');
        } else {
            $message .= ' Parents were not messaged. They can open the report cards in the portal.';
        }

        return redirect()->route('reports.release', compact('term', 'year'))->with('success', $message);
    }

    public function withdraw(Request $request, ReportPublication $publication): RedirectResponse
    {
        if (! $publication->isPublished()) {
            return back()->with('error', 'This report card is not published.');
        }

        ReportRelease::withdraw($publication, $request->user()->id);

        return redirect()->route('reports.release', ['term' => $publication->term, 'year' => $publication->year])
            ->with('success', 'Withdrawn. Parents can no longer open these report cards, and any messages still waiting are cancelled. You can publish again at any time.');
    }

    public function resend(Request $request, ReportPublication $publication): RedirectResponse
    {
        if (! $publication->isPublished()) {
            return back()->with('error', 'Publish the report cards first.');
        }

        $result = ReportRelease::notify([$publication->school_class_id], $publication->term, $publication->year, $request->user()->id, true);

        Notifier::flushLater($result['messages']->filter(fn ($m) => ! $m->send_after || $m->send_after->lte(now()))->take(60));

        $publication->update(['notified_at' => now(), 'notified_sms' => $result['sms'], 'notified_email' => $result['email']]);

        return back()->with('success', $result['messages']->isEmpty()
            ? 'Nobody could be reached. Check the parents\' phone numbers, emails and notification choices.'
            : "Parents are being told again: {$result['sms']} by SMS, {$result['email']} by email.");
    }

    /* ---------------------------------------------------------------- */

    /**
     * @return array{0: int, 1: int} [term, year]
     */
    private function period(Request $request): array
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        return [
            max(1, min(3, (int) $request->input('term', $term))),
            max(2020, min(2100, (int) $request->input('year', $year))),
        ];
    }
}
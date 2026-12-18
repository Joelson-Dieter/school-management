<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Models\TimeSlot;
use App\Models\TimetableEntry;
use App\Support\FeeBilling;
use App\Support\ReportCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Support\Placement;
use App\Support\ReportRelease;

/**
 * Read-only pages for parents (their children) and learners (themselves).
 */
class PortalController extends Controller
{
    /**
     * Sidebar shortcut: open a page for the first linked child.
     */
    public function go(string $page): RedirectResponse
    {
        abort_unless(in_array($page, ['report', 'timetable', 'fees', 'evidence'], true), 404);

        $child = $this->children()->first();

        if (! $child) {
            return redirect()->route('dashboard')
                ->with('error', 'No learner is linked to your account yet. Please contact the school office.');
        }

        if ($page === 'fees' && ! auth()->user()->hasRole('parent')) {
            return redirect()->route('dashboard');
        }

        return redirect()->route("portal.{$page}", $child);
    }

    public function report(Request $request, Student $student): View
    {
        $this->authorizeChild($student);
        $student->loadMissing('section.schoolClass', 'section.classTeacher.user');

        $class = $student->section?->schoolClass;
        abort_unless($class, 404, 'This learner has not been placed in a class yet.');

        [$term, $year] = $this->period($request);
        $class = Placement::apply($student, $year) ?? $class;
        $report = ReportCard::build($class, collect([$student]), $term, $year);
        // Parents see a term's report card only once it has been published
        if (! ReportRelease::isOpen($class->id, $term, $year)) {
            return view('portal.report-pending', [
                'student'   => $student,
                'class'     => $class,
                'term'      => $term,
                'year'      => $year,
                'available' => ReportRelease::availableFor($class->id),
                'children'  => $this->children(),
            ]);
        }

        return view('portal.report', [
            'student'  => $student,
            'class'    => $class,
            'card'     => $report['cards'][$student->id],
            'ratings'  => $report['ratings'],
            'term'     => $term,
            'year'     => $year,
            'children' => $this->children(),
        ]);
    }

    public function timetable(Student $student): View
    {
        $this->authorizeChild($student);
        $student->loadMissing('section.schoolClass', 'section.classTeacher.user');

        return view('portal.timetable', [
            'student'  => $student,
            'slots'    => TimeSlot::orderBy('start_time')->get(),
            'days'     => TimetableEntry::DAYS,
            'entries'  => $student->section_id
                ? TimetableEntry::with(['subject', 'teacher.user'])
                    ->where('section_id', $student->section_id)->get()
                    ->keyBy(fn ($e) => $e->day . '-' . $e->time_slot_id)
                : collect(),
            'children' => $this->children(),
        ]);
    }

    public function fees(Student $student): View
    {
        abort_unless(auth()->user()->hasRole('parent'), 403);
        $this->authorizeChild($student);
        $student->loadMissing('section.schoolClass');

        $invoices = Invoice::where('student_id', $student->id)->where('status', 'open')
            ->orderBy('year')->orderBy('term')->orderBy('id')->get();
        $payments = Payment::where('student_id', $student->id)->where('status', 'valid')->get();

        $rows = collect();

        foreach ($invoices as $invoice) {
            $rows->push([
                'ts' => $invoice->issue_date->timestamp, 'order' => 0, 'date' => $invoice->issue_date,
                'reference' => $invoice->number, 'description' => "Term {$invoice->term}, {$invoice->year} fees",
                'debit' => (float) $invoice->total, 'credit' => 0.0,
            ]);
        }

        foreach ($payments as $payment) {
            $rows->push([
                'ts' => $payment->paid_on->timestamp, 'order' => 1, 'date' => $payment->paid_on,
                'reference' => $payment->receipt_number,
                'description' => $payment->method_label . ($payment->reference ? " ({$payment->reference})" : ''),
                'debit' => 0.0, 'credit' => (float) $payment->amount,
            ]);
        }

        $running = 0.0;

        $rows = $rows->sortBy([['ts', 'asc'], ['order', 'asc']])->values()->map(function ($row) use (&$running) {
            $running = round($running + $row['debit'] - $row['credit'], 2);
            $row['balance'] = $running;

            return $row;
        });

        return view('portal.fees', [
            'student'     => $student,
            'rows'        => $rows,
            'outstanding' => $invoices->filter(fn ($i) => $i->balance > 0)->values(),
            'balance'     => $running,
            'billed'      => round($rows->sum('debit'), 2),
            'paid'        => round($rows->sum('credit'), 2),
            'children'    => $this->children(),
        ]);
    }

    /* ---------------------------------------------------------------- */

    /**
     * Learners this user may see: linked children for parents, themselves for learners.
     */
    private function children()
    {
        $user  = auth()->user();
        $query = Student::with('section.schoolClass', 'section.classTeacher.user');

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

    /**
     * @return array{0:int, 1:int} [term, year]
     */
    private function period(Request $request): array
    {
        [$defaultTerm, $defaultYear] = FeeBilling::defaultPeriod();

        return [
            max(1, min(3, (int) $request->input('term', $defaultTerm))),
            max(2020, min(2100, (int) $request->input('year', $defaultYear))),
        ];
    }
}
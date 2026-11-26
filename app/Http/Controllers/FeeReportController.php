<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeReportController extends Controller
{
    public function overview(Request $request): View
    {
        $year = (int) $request->input('year', now()->year);
        $term = $request->filled('term') ? (int) $request->input('term') : null;

        $invoices = Invoice::with('student.section.schoolClass')
            ->where('status', 'open')
            ->where('year', $year)
            ->when($term, fn ($q, $t) => $q->where('term', $t))
            ->get();

        $billed      = round($invoices->sum(fn ($i) => (float) $i->total), 2);
        $collected   = round($invoices->sum(fn ($i) => (float) $i->paid), 2);
        $outstanding = round(max(0, $billed - $collected), 2);
        $overdue     = round($invoices->filter(fn ($i) => $i->display_status === 'overdue')->sum('balance'), 2);

        $byClass = $invoices
            ->groupBy(fn ($i) => $i->student?->section?->schoolClass?->name ?? 'Unassigned')
            ->map(function ($group) {
                $b = round($group->sum(fn ($i) => (float) $i->total), 2);
                $c = round($group->sum(fn ($i) => (float) $i->paid), 2);

                return [
                    'learners'    => $group->pluck('student_id')->unique()->count(),
                    'billed'      => $b,
                    'collected'   => $c,
                    'outstanding' => round(max(0, $b - $c), 2),
                    'rate'        => $b > 0 ? (int) round($c / $b * 100) : 0,
                ];
            })
            ->sortKeys(SORT_NATURAL);

        $methods = Payment::where('status', 'valid')
            ->whereYear('paid_on', $year)
            ->selectRaw('method, count(*) as receipts, sum(amount) as total')
            ->groupBy('method')
            ->orderByDesc('total')
            ->get();

        return view('fees.overview', [
            'year'    => $year,
            'term'    => $term,
            'years'   => Invoice::select('year')->distinct()->orderByDesc('year')->pluck('year')
                ->whenEmpty(fn ($c) => collect([now()->year])),
            'stats'   => [
                'billed'      => $billed,
                'collected'   => $collected,
                'outstanding' => $outstanding,
                'overdue'     => $overdue,
                'rate'        => $billed > 0 ? (int) round($collected / $billed * 100) : 0,
                'invoices'    => $invoices->count(),
            ],
            'byClass' => $byClass,
            'methods' => $methods,
            'recent'  => Payment::with('student')->orderByDesc('id')->limit(8)->get(),
        ]);
    }

    public function defaulters(Request $request): View
    {
        $classId     = $request->filled('school_class_id') ? (int) $request->input('school_class_id') : null;
        $term        = $request->filled('term') ? (int) $request->input('term') : null;
        $year        = $request->filled('year') ? (int) $request->input('year') : null;
        $minBalance  = max(0, (float) $request->input('min_balance', 0));
        $overdueOnly = $request->boolean('overdue');

        $rows = Invoice::with('student.section.schoolClass')
            ->where('status', 'open')
            ->when($term, fn ($q, $t) => $q->where('term', $t))
            ->when($year, fn ($q, $y) => $q->where('year', $y))
            ->get()
            ->filter(fn ($i) => $i->balance > 0)
            ->filter(fn ($i) => ! $classId || $i->student?->section?->school_class_id === $classId)
            ->filter(fn ($i) => ! $overdueOnly || $i->display_status === 'overdue')
            ->groupBy('student_id')
            ->map(function ($group) {
                $student = $group->first()->student;

                return [
                    'student'    => $student,
                    'invoices'   => $group->count(),
                    'invoiced'   => round($group->sum(fn ($i) => (float) $i->total), 2),
                    'paid'       => round($group->sum(fn ($i) => (float) $i->paid), 2),
                    'balance'    => round($group->sum('balance'), 2),
                    'oldest_due' => $group->pluck('due_date')->filter()->min(),
                ];
            })
            ->filter(fn ($row) => $row['student'] && $row['balance'] >= max($minBalance, 0.01))
            ->sortByDesc('balance')
            ->values();

        return view('fees.defaulters', [
            'rows'    => $rows,
            'classes' => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'years'   => Invoice::select('year')->distinct()->orderByDesc('year')->pluck('year'),
            'stats'   => [
                'learners' => $rows->count(),
                'owed'     => round($rows->sum('balance'), 2),
                'largest'  => $rows->max('balance') ?? 0,
            ],
        ]);
    }

    /**
     * A learner's invoices and payments in date order, with a running balance.
     */
    public function statement(Student $student): View
    {
        $student->load('section.schoolClass');

        $invoices = Invoice::where('student_id', $student->id)->where('status', 'open')->get();
        $payments = Payment::where('student_id', $student->id)->where('status', 'valid')->get();

        $rows = collect();

        foreach ($invoices as $invoice) {
            $rows->push([
                'ts'          => $invoice->issue_date->timestamp,
                'order'       => 0,
                'date'        => $invoice->issue_date,
                'reference'   => $invoice->number,
                'description' => "Term {$invoice->term}, {$invoice->year} fees",
                'debit'       => (float) $invoice->total,
                'credit'      => 0.0,
                'url'         => route('invoices.show', $invoice),
            ]);
        }

        foreach ($payments as $payment) {
            $rows->push([
                'ts'          => $payment->paid_on->timestamp,
                'order'       => 1,
                'date'        => $payment->paid_on,
                'reference'   => $payment->receipt_number,
                'description' => $payment->method_label . ($payment->reference ? " ({$payment->reference})" : ''),
                'debit'       => 0.0,
                'credit'      => (float) $payment->amount,
                'url'         => route('payments.show', $payment),
            ]);
        }

        $running = 0.0;

        $rows = $rows->sortBy([['ts', 'asc'], ['order', 'asc']])->values()->map(function ($row) use (&$running) {
            $running = round($running + $row['debit'] - $row['credit'], 2);
            $row['balance'] = $running;

            return $row;
        });

        return view('fees.statement', [
            'student'  => $student,
            'rows'     => $rows,
            'billed'   => round($rows->sum('debit'), 2),
            'paid'     => round($rows->sum('credit'), 2),
            'balance'  => $running,
            'voided'   => Payment::where('student_id', $student->id)->where('status', 'void')->count(),
        ]);
    }
}
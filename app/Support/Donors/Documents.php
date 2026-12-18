<?php

namespace App\Support\Donors;

use App\Models\Expense;
use App\Models\Income;
use App\Models\IncomePayer;
use App\Models\SponsorshipProgramme;
use App\Models\SponsorshipTerm;
use App\Models\Sponsorship;
use App\Support\OtherIncome;
use App\Support\Statement\PdfRenderer;
use App\Support\Statement\Statements;
use Illuminate\Support\Facades\DB;

class Documents
{
    /**
     * A donor's giving statement for a year, or a thank-you letter for chosen receipts.
     */
    public static function statement(IncomePayer $donor, int $year, ?string $letter = null, ?array $receiptIds = null): string
    {
        $gifts = DB::table('income_receipts as r')->join('incomes as i', 'i.id', '=', 'r.income_id')
            ->where('i.income_payer_id', $donor->id)->where('r.status', 'valid')
            ->when($receiptIds, fn ($q) => $q->whereIn('r.id', $receiptIds), fn ($q) => $q->whereYear('r.received_on', $year))
            ->orderBy('r.received_on')->get(['r.number', 'r.amount', 'r.received_on', 'r.method', 'i.title', 'i.purpose', 'i.restricted'])
            ->map(fn ($g) => (array) $g)->all();

        $funds = [];

        if (! $receiptIds) {
            foreach (Income::where('income_payer_id', $donor->id)->where('restricted', true)->where('in_kind', false)->where('status', '!=', 'cancelled')->get() as $inc) {
                $spent = Expense::with('category')->where('income_id', $inc->id)->whereIn('status', ['approved', 'paid'])->orderBy('expense_date')->get();

                $funds[] = [
                    'title' => $inc->title, 'purpose' => $inc->purpose, 'received' => $inc->receivedTotal(),
                    'spent' => round((float) $spent->sum('amount'), 2), 'left' => OtherIncome::fundBalance($inc),
                    'uses' => $spent->take(12)->map(fn ($e) => ['date' => $e->expense_date->format('j M Y'), 'text' => $e->description, 'amount' => (float) $e->amount])->all(),
                ];
            }
        }

        $sponsored = SponsorshipTerm::whereHas('sponsorship.programme', fn ($q) => $q->where('income_payer_id', $donor->id))->where('year', $year)->get();

        $html = view('donors.pdf.statement', [
            'brand' => Statements::brand(), 'donor' => $donor, 'year' => $year, 'gifts' => $gifts, 'funds' => $funds, 'letter' => $letter,
            'total' => round(collect($gifts)->sum('amount'), 2),
            'sponsored' => ['learners' => $sponsored->pluck('sponsorship_id')->unique()->count(), 'paid' => round((float) $sponsored->sum('applied'), 2)],
            'single' => (bool) $receiptIds,
        ])->render();

        return PdfRenderer::render($html);
    }

    /**
     * A progress report for a sponsor's programme: amounts for everyone, progress only where the family agreed.
     */
    public static function sponsorReport(SponsorshipProgramme $programme, int $year, int $term): string
    {
        $rows = Sponsorship::with(['student.section.schoolClass', 'updates'])->where('programme_id', $programme->id)->whereIn('status', ['active', 'ended', 'suspended'])->get()
            ->map(function ($s) use ($year, $term) {
                $paid = (float) SponsorshipTerm::where('sponsorship_id', $s->id)->where('year', $year)->where('term', $term)->sum('applied');
                $due  = (float) SponsorshipTerm::where('sponsorship_id', $s->id)->where('year', $year)->where('term', $term)->sum('due');

                if ($due <= 0 && $paid <= 0) {
                    return null;
                }

                $progress = $s->share_progress ? Sponsors::progress($s, $year, $term) : null;

                return [
                    'alias' => $s->alias(), 'class' => $s->share_progress || $s->identity !== 'code' ? $s->student->section?->schoolClass?->name : null,
                    'due' => $due, 'paid' => $paid, 'progress' => $progress, 'shared' => $s->share_progress,
                    'note' => $s->share_progress ? $s->updates->where('year', $year)->where('term', $term)->first()?->note : null,
                ];
            })->filter()->values()->all();

        $html = view('donors.pdf.sponsor_report', [
            'brand' => Statements::brand(), 'programme' => $programme->load('sponsor'), 'year' => $year, 'term' => $term, 'rows' => $rows,
            'totals' => ['due' => round(collect($rows)->sum('due'), 2), 'paid' => round(collect($rows)->sum('paid'), 2)],
        ])->render();

        return PdfRenderer::render($html);
    }
}
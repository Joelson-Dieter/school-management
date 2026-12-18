<?php

namespace App\Http\Controllers;

use App\Models\FinancialStatement;
use App\Support\ExpenseNotices;
use App\Support\FeeBilling;
use App\Support\Finance;
use App\Support\ReportCard;
use App\Support\Statement\StatementData;
use App\Support\Statement\Statements;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class StatementController extends Controller
{
    public function index(): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $rows = [];

        for ($i = 0; $i < 7; $i++) {
            [$from, $to] = ReportCard::termDates($term, $year);

            $all = FinancialStatement::where('year', $year)->where('term', $term)->orderByDesc('version')->get();

            $rows[] = [
                'term' => $term, 'year' => $year, 'from' => $from, 'to' => $to, 'interim' => $to->isFuture(),
                'draft' => $all->firstWhere('version', 0), 'finals' => $all->where('status', 'final')->values(),
            ];

            if ($term === 1) {
                $term = 3;
                $year--;
            } else {
                $term--;
            }
        }

        return view('statements.index', ['rows' => $rows]);
    }

    public function show(Request $request, int $year, int $term): View
    {
        $this->validPeriod($year, $term);

        $user  = $request->user();
        $draft = Statements::draft($year, $term, $user);
        $data  = StatementData::build($term, $year);

        return view('statements.show', [
            'draft'      => $draft->load(['preparer', 'requester']),
            'finals'     => FinancialStatement::with('approver')->where('year', $year)->where('term', $term)->where('status', 'final')->orderByDesc('version')->get(),
            'd'          => $data,
            'year'       => $year,
            'term'       => $term,
            'canApprove' => $user->hasAnyRole(['admin', 'headteacher']) && ((int) $draft->prepared_by !== (int) $user->id || $user->hasRole('admin')),
            'canRequest' => $user->hasAnyRole(['admin', 'bursar']),
            'library'    => class_exists(\Dompdf\Dompdf::class),
        ]);
    }

    public function update(Request $request, int $year, int $term): RedirectResponse
    {
        $this->validPeriod($year, $term);

        $data = $request->validate([
            'commentary' => ['nullable', 'string', 'max:3000'],
            'notes'      => ['nullable', 'string', 'max:1500'],
        ]);

        Statements::draft($year, $term, $request->user())->update([
            'commentary' => filled($data['commentary'] ?? null) ? trim($data['commentary']) : null,
            'notes'      => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            'prepared_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Saved. Download a draft PDF to see how it looks.');
    }

    public function draftPdf(Request $request, int $year, int $term)
    {
        $this->validPeriod($year, $term);

        try {
            $pdf = Statements::draftPdf(Statements::draft($year, $term, $request->user()));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Financial-Statement-Term-' . $term . '-' . $year . '-DRAFT.pdf"',
        ]);
    }

    /** Ask the headteacher to approve it */
    public function requestApproval(Request $request, int $year, int $term): RedirectResponse
    {
        $this->validPeriod($year, $term);

        $draft = Statements::draft($year, $term, $request->user());
        $draft->update(['requested_at' => now(), 'requested_by' => $request->user()->id]);

        ExpenseNotices::email(Finance::approvers(), "Financial statement ready for approval: Term {$term}, {$year}",
            "{$request->user()->name} has prepared the Term {$term}, {$year} financial statement and asks you to review and approve it.\n\n"
            . 'Review it here:' . "\n" . route('statements.show', [$year, $term]));

        return back()->with('success', 'The headteacher has been asked to approve it.');
    }

    /** Approve: freeze the figures and issue the next numbered version */
    public function finalise(Request $request, int $year, int $term): RedirectResponse
    {
        $this->validPeriod($year, $term);

        $user  = $request->user();
        $draft = Statements::draft($year, $term, $user);

        if ((int) $draft->prepared_by === (int) $user->id && ! $user->hasRole('admin')) {
            return back()->with('error', 'Someone else must approve a statement you prepared.');
        }

        try {
            $final = Statements::finalise($draft, $user);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Approved and issued as Version {$final->version}. The figures are frozen, and the PDF is stored with a fingerprint.");
    }

    public function download(Request $request, FinancialStatement $statement)
    {
        abort_unless($statement->isFinal() && $statement->pdf_path && Storage::disk('local')->exists($statement->pdf_path), 404);

        $name = "Financial-Statement-Term-{$statement->term}-{$statement->year}-v{$statement->version}.pdf";

        return $request->boolean('inline')
            ? response(Storage::disk('local')->get($statement->pdf_path), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"{$name}\""])
            : Storage::disk('local')->download($statement->pdf_path, $name, ['Content-Type' => 'application/pdf']);
    }

    private function validPeriod(int $year, int $term): void
    {
        abort_unless($term >= 1 && $term <= 3 && $year >= 2020 && $year <= 2100, 404);
    }
}
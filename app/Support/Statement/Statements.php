<?php

namespace App\Support\Statement;

use App\Models\FinancialStatement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Statements
{
    public static function draft(int $year, int $term, ?User $user = null): FinancialStatement
    {
        return FinancialStatement::firstOrCreate(
            ['year' => $year, 'term' => $term, 'version' => 0],
            ['status' => 'draft', 'prepared_by' => $user?->id]
        );
    }

    /** The school's name, colours, logo and details as they appear on the PDF */
    public static function brand(): array
    {
        $colour = (string) config('statement.colour');
        $colour = preg_match('/^#[0-9a-fA-F]{6}$/', $colour) ? $colour : '#043f77';

        return [
            'name'     => (string) (config('payroll.employer_name') ?: config('app.name')),
            'colour'   => $colour,
            'logo'     => self::logo(),
            'tagline'  => config('statement.tagline'),
            'address'  => config('statement.address'),
            'contacts' => config('statement.contacts'),
            'audience' => config('statement.audience'),
            'footer'   => config('statement.footer'),
            'signatories' => (array) config('statement.signatories', ['Bursar', 'Headteacher', 'Chairperson']),
        ];
    }

    /** The logo as an embedded image, so the PDF never has to fetch anything */
    private static function logo(): ?string
    {
        $path = trim((string) config('statement.logo'));

        if ($path === '') {
            return null;
        }

        $full = (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) ? $path : public_path($path);
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif'][strtolower(pathinfo($full, PATHINFO_EXTENSION))] ?? null;

        return $mime && is_file($full) ? 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($full)) : null;
    }

    public static function html(array $data, FinancialStatement $st, bool $draft, ?User $approvedBy = null, $approvedAt = null): string
    {
        return view('statements.pdf', [
            'd' => $data, 'st' => $st, 'draft' => $draft, 'brand' => self::brand(),
            'preparedBy' => $st->preparer, 'approvedBy' => $approvedBy, 'approvedAt' => $approvedAt ? Carbon::parse($approvedAt) : null,
        ])->render();
    }

    /** A preview PDF from today's figures, marked as a draft */
    public static function draftPdf(FinancialStatement $draft): string
    {
        return PdfRenderer::render(self::html(StatementData::build($draft->term, $draft->year), $draft, true));
    }

    /**
     * Freeze the figures, make the approved PDF and keep it as the next version.
     */
    public static function finalise(FinancialStatement $draft, User $by): FinancialStatement
    {
        $data    = StatementData::build($draft->term, $draft->year);
        $version = (int) FinancialStatement::where('year', $draft->year)->where('term', $draft->term)->max('version') + 1;
        $path    = "statements/{$draft->year}/term-{$draft->term}-v{$version}.pdf";

        $final = new FinancialStatement([
            'year' => $draft->year, 'term' => $draft->term, 'version' => $version, 'status' => 'final',
            'commentary' => $draft->commentary, 'notes' => $draft->notes, 'as_at' => $data['meta']['as_at'], 'data' => $data,
            'prepared_by' => $draft->prepared_by, 'finalised_by' => $by->id, 'finalised_at' => now(),
        ]);

        $pdf = PdfRenderer::render(self::html($data, $final->setRelation('preparer', $draft->preparer), false, $by, now()));

        return DB::transaction(function () use ($final, $draft, $pdf, $path) {
            Storage::disk('local')->put($path, $pdf);

            $final->fill(['pdf_path' => $path, 'pdf_hash' => hash('sha256', $pdf), 'pdf_bytes' => strlen($pdf)])->save();
            $draft->update(['requested_at' => null, 'requested_by' => null]);

            return $final;
        });
    }
}
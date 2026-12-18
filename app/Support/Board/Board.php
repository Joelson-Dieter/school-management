<?php

namespace App\Support\Board;

use App\Models\BoardDocument;
use App\Models\BoardDownload;
use App\Models\BoardMember;
use App\Models\FinancialStatement;
use App\Models\User;
use App\Support\Audit;
use App\Support\ExpenseNotices;
use App\Support\Statement\PdfRenderer;
use App\Support\Statement\Statements;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class Board
{
    /* ================================================================
     |  Who is on the board, and who may come in
     * ================================================================ */

    public static function currentMembers(): Collection
    {
        return BoardMember::with('user')->where('active', true)->whereDate('term_start', '<=', today())
            ->where(fn ($q) => $q->whereNull('term_end')->orWhereDate('term_end', '>=', today()))->get();
    }

    public static function isCurrent(User $u): bool
    {
        return BoardMember::where('user_id', $u->id)->get()->contains(fn ($m) => $m->isCurrent());
    }

    /** A current board member, or staff who publish to the board and preview it */
    public static function mayEnter(User $u): bool
    {
        return $u->hasAnyRole(['admin', 'headteacher']) || ($u->hasRole('board') && self::isCurrent($u));
    }

    /**
     * Add a board member: a new account with an invitation, or board access for someone who already has one.
     *
     * @return array{member: BoardMember, new: bool, emailed: bool}
     */
    public static function addMember(array $d, User $by): array
    {
        $email = strtolower(trim($d['email']));
        $user  = User::where('email', $email)->first();

        if ($user && BoardMember::where('user_id', $user->id)->exists()) {
            throw new RuntimeException('That person is already on the board list. Edit their entry instead.');
        }

        if ($user && $user->disabled_at) {
            throw new RuntimeException('That account is disabled. Enable it first, then add them.');
        }

        return DB::transaction(function () use ($d, $by, $email, $user) {
            $new = ! $user;

            $user ??= (new User())->forceFill(['name' => trim($d['name']), 'email' => $email, 'password' => Hash::make(Str::random(40)), 'email_verified_at' => now()]);

            if ($new) {
                $user->save();
            }

            $user->assignRole('board');

            $member = BoardMember::create([
                'user_id' => $user->id, 'position' => $d['position'], 'represents' => $d['represents'] ?? null, 'term_start' => $d['term_start'], 'term_end' => $d['term_end'] ?? null,
                'notes' => $d['notes'] ?? null, 'active' => true, 'created_by' => $by->id,
            ]);

            $emailed = self::invite($member, $new);

            Audit::note('board', "Added {$user->name} to the board ({$member->position})");

            return ['member' => $member, 'new' => $new, 'emailed' => $emailed];
        });
    }

    /** A new person gets a link to set their own password; an existing one is just told */
    public static function invite(BoardMember $m, ?bool $new = null): bool
    {
        $user = $m->user;
        $new ??= $user->last_login_at === null;

        try {
            if ($new) {
                $sent = Password::sendResetLink(['email' => $user->email]) === Password::RESET_LINK_SENT;
            } else {
                ExpenseNotices::email(collect([$user]), 'You now have access to the board portal', "You have been added to the school's board portal. Sign in with your usual details:\n" . route('board.index'));
                $sent = true;
            }
        } catch (\Throwable) {
            $sent = false;
        }

        if ($sent) {
            $m->update(['invited_at' => now()]);
        }

        return $sent;
    }

    public static function endMember(BoardMember $m, string $reason, ?User $by = null): void
    {
        $m->update(['active' => false, 'ended_at' => now(), 'end_reason' => $reason]);

        $user = $m->user;
        $user->removeRole('board');

        // Someone who is only a board member has no other reason to sign in
        if ($user->roles()->count() === 0 && ! $user->disabled_at) {
            $user->forceFill(['disabled_at' => now()])->save();
        }

        Audit::note('board', "Ended board access for {$user->name}: {$reason}");
    }

    public static function reactivate(BoardMember $m): void
    {
        $m->update(['active' => true, 'ended_at' => null, 'end_reason' => null]);

        $user = $m->user;
        $user->assignRole('board');

        if ($user->disabled_at) {
            $user->forceFill(['disabled_at' => null])->save();
        }

        Audit::note('board', "Restored board access for {$user->name}");
    }

    /* ================================================================
     |  Publishing to the board
     * ================================================================ */

    /** Share an approved statement. Its stored PDF is what the board downloads. */
    public static function shareStatement(FinancialStatement $st, User $by): BoardDocument
    {
        if (! $st->isFinal() || ! $st->pdf_path || ! Storage::disk('local')->exists($st->pdf_path)) {
            throw new RuntimeException('Only an approved statement with its PDF can be shared.');
        }

        if (BoardDocument::where('financial_statement_id', $st->id)->whereIn('status', ['published', 'withdrawn'])->exists()) {
            throw new RuntimeException("Term {$st->term}, {$st->year} version {$st->version} has already been shared.");
        }

        return DB::transaction(function () use ($st, $by) {
            BoardDocument::where('source', 'statement')->where('term', $st->term)->where('year', $st->year)->where('status', 'published')->update(['status' => 'superseded']);

            $doc = BoardDocument::create([
                'category' => 'statement', 'title' => "Financial statement, Term {$st->term}, {$st->year}", 'summary' => "Approved version {$st->version}",
                'source' => 'statement', 'financial_statement_id' => $st->id, 'term' => $st->term, 'year' => $st->year, 'version' => $st->version,
                'mime' => 'application/pdf', 'size' => (int) $st->pdf_bytes, 'hash' => $st->pdf_hash, 'status' => 'published', 'published_at' => now(), 'published_by' => $by->id,
            ]);

            Audit::note('board', "Shared the approved Term {$st->term}, {$st->year} statement (version {$st->version}) with the board");

            return $doc;
        });
    }

    public static function renderReport(string $type, int $term, int $year): string
    {
        $d = BoardReports::build($type, $term, $year);

        return PdfRenderer::render(view('board.pdf.report', ['d' => $d, 'brand' => Statements::brand(), 'prepared' => now()])->render());
    }

    public static function publishReport(string $type, int $term, int $year, User $by): BoardDocument
    {
        if (! isset(BoardReports::TYPES[$type])) {
            throw new RuntimeException('Unknown report.');
        }

        $pdf     = self::renderReport($type, $term, $year);
        $version = (int) BoardDocument::where(['source' => 'generated', 'report_type' => $type, 'term' => $term, 'year' => $year])->max('version') + 1;
        $path    = "board/{$year}/term-{$term}-{$type}-v{$version}.pdf";

        return DB::transaction(function () use ($type, $term, $year, $by, $pdf, $version, $path) {
            Storage::disk('local')->put($path, $pdf);

            BoardDocument::where(['source' => 'generated', 'report_type' => $type, 'term' => $term, 'year' => $year])->where('status', 'published')->update(['status' => 'superseded']);

            $doc = BoardDocument::create([
                'category' => 'report', 'title' => BoardReports::TYPES[$type] . ", Term {$term}, {$year}", 'summary' => 'Prepared ' . now()->format('j F Y') . ($version > 1 ? ", version {$version}" : ''),
                'source' => 'generated', 'report_type' => $type, 'term' => $term, 'year' => $year, 'version' => $version, 'path' => $path, 'original_name' => basename($path),
                'mime' => 'application/pdf', 'size' => strlen($pdf), 'hash' => hash('sha256', $pdf), 'status' => 'published', 'published_at' => now(), 'published_by' => $by->id,
            ]);

            Audit::note('board', "Published the {$doc->title} report to the board (version {$version})");

            return $doc;
        });
    }

    public static function publishUpload(array $d, UploadedFile $file, User $by): BoardDocument
    {
        $ext  = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs('board/uploads/' . now()->year, Str::uuid() . '.' . $ext, 'local');

        $doc = BoardDocument::create([
            'category' => $d['category'], 'title' => trim($d['title']), 'summary' => $d['summary'] ?? null, 'source' => 'upload', 'meeting_date' => $d['meeting_date'] ?? null,
            'year' => ! empty($d['meeting_date']) ? (int) substr($d['meeting_date'], 0, 4) : now()->year, 'path' => $path, 'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(), 'size' => (int) $file->getSize(), 'hash' => hash_file('sha256', Storage::disk('local')->path($path)),
            'status' => 'published', 'published_at' => now(), 'published_by' => $by->id,
        ]);

        Audit::note('board', "Uploaded \"{$doc->title}\" for the board");

        return $doc;
    }

    /** One call for a whole term: chosen reports, and the latest approved statement */
    public static function publishPack(array $types, int $term, int $year, bool $includeStatement, User $by): array
    {
        $docs   = collect();
        $errors = [];

        foreach ($types as $type) {
            try {
                $docs->push(self::publishReport($type, $term, $year, $by));
            } catch (\Throwable $e) {
                $errors[] = (BoardReports::TYPES[$type] ?? $type) . ': ' . $e->getMessage();
            }
        }

        if ($includeStatement) {
            $st = FinancialStatement::where('year', $year)->where('term', $term)->where('status', 'final')->orderByDesc('version')->first();

            try {
                $st ? $docs->push(self::shareStatement($st, $by)) : $errors[] = "There is no approved financial statement for Term {$term}, {$year}.";
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        return ['docs' => $docs, 'errors' => $errors];
    }

    public static function withdraw(BoardDocument $d, string $reason, User $by): void
    {
        $d->update(['status' => 'withdrawn', 'withdrawn_at' => now(), 'withdrawn_by' => $by->id, 'withdraw_reason' => $reason]);

        Audit::note('board', "Withdrew \"{$d->title}\" from the board: {$reason}");
    }

    public static function restore(BoardDocument $d): void
    {
        if ($d->status === 'superseded') {
            throw new RuntimeException('A newer version replaced this one, so it cannot be restored.');
        }

        $d->update(['status' => 'published', 'withdrawn_at' => null, 'withdrawn_by' => null, 'withdraw_reason' => null]);

        Audit::note('board', "Restored \"{$d->title}\" to the board");
    }

    /** Tell the board something is waiting. A link only, never the file. */
    public static function notify(Collection $docs): int
    {
        $users = self::currentMembers()->pluck('user')->filter(fn ($u) => $u && ! $u->disabled_at);

        if ($users->isEmpty() || $docs->isEmpty()) {
            return 0;
        }

        ExpenseNotices::email($users, $docs->count() === 1 ? 'New board document: ' . $docs->first()->title : $docs->count() . ' new board documents',
            "New for the board:\n- " . $docs->pluck('title')->implode("\n- ") . "\n\nSign in to the board portal to download:\n" . route('board.documents'));

        return $users->count();
    }

    /* ================================================================
     |  Giving the file out
     * ================================================================ */

    /** @return array{0: string, 1: ?string} the stored path and the fingerprint it must match */
    public static function location(BoardDocument $d): array
    {
        if ($d->source === 'statement') {
            $st = $d->statement;

            return [(string) $st?->pdf_path, $st?->pdf_hash ?? $d->hash];
        }

        return [(string) $d->path, $d->hash];
    }

    public static function filename(BoardDocument $d): string
    {
        [$path] = self::location($d);

        return Str::slug($d->title . ($d->version > 1 ? ' v' . $d->version : '')) . '.' . (pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf');
    }

    public static function stream(BoardDocument $d, User $user, ?string $ip)
    {
        [$path, $expected] = self::location($d);

        $disk = Storage::disk('local');

        abort_unless($path !== '' && $disk->exists($path), 404);

        if ($expected && ! hash_equals($expected, hash_file('sha256', $disk->path($path)))) {
            Audit::note('board', "A board document failed its integrity check: \"{$d->title}\"");

            ExpenseNotices::email(User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'headteacher']))->get(), 'A board document failed its integrity check',
                "\"{$d->title}\" no longer matches the file that was published, so it was not sent:\n" . route('board.admin.show', $d));

            abort(500, 'This document did not pass its integrity check, so it was not sent. The school has been told.');
        }

        BoardDownload::create(['board_document_id' => $d->id, 'user_id' => $user->id, 'ip' => $ip, 'downloaded_at' => now()]);

        return $disk->download($path, self::filename($d), [
            'Content-Type' => $d->mime ?: 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
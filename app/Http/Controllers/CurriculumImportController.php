<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Support\CurriculumCsv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CurriculumImportController extends Controller
{
    private const DIRECTORY = 'curriculum-imports';

    public function create(Request $request, Subject $subject): View
    {
        $isAdmin = $this->authorizeSubject($subject);

        return view('curriculum.import', [
            'subject'     => $subject,
            'ctx'         => $this->context($request),
            'isAdmin'     => $isAdmin,
            'classes'     => SchoolClass::get()->filter(fn ($c) => $c->level === $subject->level)
                ->sortBy('name', SORT_NATURAL)->values(),
            'strandCount' => $subject->strands()->count(),
            'subCount'    => $subject->subStrands()->count(),
        ]);
    }

    /**
     * Keep the uploaded text and show the preview.
     */
    public function upload(Request $request, Subject $subject): RedirectResponse
    {
        $this->authorizeSubject($subject);
        $ctx = $this->context($request);

        $request->validate([
            'file'   => ['nullable', 'file', 'max:2048', 'extensions:csv,txt,tsv'],
            'pasted' => ['nullable', 'string', 'max:400000'],
        ], [
            'file.max'        => 'That file is larger than 2 MB. Split it into smaller files.',
            'file.extensions' => 'Please choose a .csv file. In Excel use File, Save As, CSV.',
        ]);

        $content = null;

        if ($request->hasFile('file')) {
            $content = file_get_contents($request->file('file')->getRealPath());
        } elseif (filled($request->input('pasted'))) {
            $content = (string) $request->input('pasted');
        }

        if ($content === null || trim($content) === '') {
            return back()->withInput()->withErrors([
                'file' => 'Choose a CSV file, or paste your rows into the box.',
            ]);
        }

        $this->prune();

        $token = auth()->id() . '-' . $subject->id . '-' . Str::uuid();
        Storage::disk('local')->put($this->path($token), $content);

        return redirect()->route('curriculum.preview', ['subject' => $subject->id, 'token' => $token] + $ctx);
    }

    public function preview(Request $request, Subject $subject, string $token): View|RedirectResponse
    {
        $isAdmin = $this->authorizeSubject($subject);
        $ctx     = $this->context($request);
        $text    = $this->read($subject, $token);

        if ($text === null) {
            return $this->expired($subject, $ctx);
        }

        $mode   = $isAdmin && $request->input('mode') === 'update' ? 'update' : 'skip';
        $parsed = CurriculumCsv::parse($subject, $text);
        $plan   = $parsed['ok'] ? CurriculumCsv::plan($subject, $parsed['strands'], $mode) : null;

        return view('curriculum.preview', [
            'subject' => $subject,
            'token'   => $token,
            'ctx'     => $ctx,
            'isAdmin' => $isAdmin,
            'mode'    => $mode,
            'parsed'  => $parsed,
            'plan'    => $plan,
        ]);
    }

    public function commit(Request $request, Subject $subject, string $token): RedirectResponse
    {
        $isAdmin = $this->authorizeSubject($subject);
        $ctx     = $this->context($request);
        $text    = $this->read($subject, $token);

        if ($text === null) {
            return $this->expired($subject, $ctx);
        }

        // The file is checked again, so nothing is saved from a stale preview
        $parsed = CurriculumCsv::parse($subject, $text);

        if (! $parsed['ok']) {
            return redirect()
                ->route('curriculum.preview', ['subject' => $subject->id, 'token' => $token] + $ctx)
                ->with('error', 'The file still has problems. Nothing was imported.');
        }

        $mode   = $isAdmin && $request->input('mode') === 'update' ? 'update' : 'skip';
        $totals = CurriculumCsv::apply($subject, CurriculumCsv::plan($subject, $parsed['strands'], $mode));

        Storage::disk('local')->delete($this->path($token));

        $parts = [];
        if ($totals['strands_new'])  { $parts[] = $totals['strands_new'] . ' new ' . ($totals['strands_new'] === 1 ? 'strand' : 'strands'); }
        if ($totals['subs_new'])     { $parts[] = $totals['subs_new'] . ' new ' . ($totals['subs_new'] === 1 ? 'sub-strand' : 'sub-strands'); }
        if ($totals['subs_updated']) { $parts[] = $totals['subs_updated'] . ' updated'; }
        if ($totals['subs_skipped']) { $parts[] = $totals['subs_skipped'] . ' already there and kept'; }

        $message = 'Curriculum imported for ' . $subject->name . ': ' . ($parts ? implode(', ', $parts) : 'nothing needed changing') . '.';

        if (($ctx['return'] ?? null) === 'assessment' || ! $isAdmin) {
            return redirect()
                ->route('assessments.create', array_filter(['assignment' => $ctx['assignment'] ?? null]))
                ->with('success', $message);
        }

        return redirect()->route('subjects.show', $subject)->with('success', $message);
    }

    public function template(Subject $subject): StreamedResponse
    {
        $this->authorizeSubject($subject);

        return $this->download(
            $subject,
            '-curriculum-template.csv',
            CurriculumCsv::templateRows()
        );
    }

    public function export(Subject $subject): StreamedResponse
    {
        $this->authorizeSubject($subject);

        return $this->download(
            $subject,
            '-curriculum.csv',
            CurriculumCsv::exportRows($subject)
        );
    }

    /* ---------------------------------------------------------------- */

    /**
     * Administrators may use any learning area. A teacher only the ones they teach.
     *
     * @return bool true when the user is an administrator
     */
    private function authorizeSubject(Subject $subject): bool
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return true;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();

        abort_unless(
            $teacher && TeacherAssignment::where('teacher_id', $teacher->id)
                ->where('subject_id', $subject->id)->exists(),
            403,
            'You can only import curriculum for learning areas you teach.'
        );

        return false;
    }

    /**
     * Where the user came from, carried through every step of the import.
     */
    private function context(Request $request): array
    {
        if ($request->input('return') !== 'assessment') {
            return [];
        }

        return array_filter([
            'return'     => 'assessment',
            'assignment' => (int) $request->input('assignment') ?: null,
        ]);
    }

    private function expired(Subject $subject, array $ctx): RedirectResponse
    {
        return redirect()
            ->route('curriculum.import', ['subject' => $subject->id] + $ctx)
            ->with('error', 'That upload has expired. Please upload the file again.');
    }

    private function download(Subject $subject, string $suffix, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            CurriculumCsv::write($handle, $rows);
            fclose($handle);
        }, Str::slug($subject->name . ' ' . $subject->level_short) . $suffix, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function path(string $token): string
    {
        return self::DIRECTORY . "/{$token}.csv";
    }

    /**
     * Only the person who uploaded a file, for this learning area, can open it.
     */
    private function read(Subject $subject, string $token): ?string
    {
        $pattern = '/^' . preg_quote((string) auth()->id(), '/') . '-' . $subject->id
            . '-[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/';

        if (! preg_match($pattern, $token)) {
            return null;
        }

        $disk = Storage::disk('local');

        return $disk->exists($this->path($token)) ? $disk->get($this->path($token)) : null;
    }

    /**
     * Remove uploads older than a day.
     */
    private function prune(): void
    {
        $disk = Storage::disk('local');

        foreach ($disk->files(self::DIRECTORY) as $file) {
            if ($disk->lastModified($file) < now()->subDay()->getTimestamp()) {
                $disk->delete($file);
            }
        }
    }
}
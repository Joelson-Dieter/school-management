<?php

namespace App\Http\Controllers;
        \App\Support\Audit::note('export', 'Exported the learner list');

use App\Models\SchoolClass;
use App\Support\LearnerCsv;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearnerImportController extends Controller
{
    private const DIRECTORY = 'learner-imports';

    public function create(): View
    {
        return view('learner-import.index', [
            'classes' => $this->classes(),
        ]);
    }

    /**
     * Keep the uploaded text and show the preview.
     */
    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'file'       => ['nullable', 'file', 'max:2048', 'extensions:csv,txt,tsv'],
            'pasted'     => ['nullable', 'string', 'max:600000'],
            'section_id' => ['nullable', 'exists:sections,id'],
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
            return back()->withInput()->withErrors(['file' => 'Choose a CSV file, or paste your rows into the box.']);
        }

        $this->prune();

        $token = auth()->id() . '-' . Str::uuid();
        Storage::disk('local')->put($this->path($token), $content);

        $opts = LearnerCsv::options($request->only(['section_id', 'gen', 'parents', 'invoices']));

        return redirect()->route('learners.preview', ['token' => $token] + LearnerCsv::query($opts));
    }

    public function preview(Request $request, string $token): View|RedirectResponse
    {
        $text = $this->read($token);

        if ($text === null) {
            return $this->expired();
        }

        $opts   = LearnerCsv::options($request->query());
        $parsed = LearnerCsv::parse($text, $opts);
        $plan   = $parsed['ok'] ? LearnerCsv::plan($parsed, $opts) : null;

        return view('learner-import.preview', [
            'token'   => $token,
            'opts'    => $opts,
            'query'   => LearnerCsv::query($opts),
            'parsed'  => $parsed,
            'plan'    => $plan,
            'classes' => $this->classes(),
            'default' => $opts['section_id']
                ? $this->classes()->flatMap->sections->firstWhere('id', $opts['section_id'])
                : null,
        ]);
    }

    public function commit(Request $request, string $token): RedirectResponse
    {
        $text = $this->read($token);

        if ($text === null) {
            return $this->expired();
        }

        $opts   = LearnerCsv::options($request->all());
        $query  = LearnerCsv::query($opts);
        $parsed = LearnerCsv::parse($text, $opts);

        if (! $parsed['ok']) {
            return redirect()->route('learners.preview', ['token' => $token] + $query)
                ->with('error', 'The file has problems. Nothing was imported.');
        }

        // The file is checked again, so nothing is saved from a stale preview
        $plan = LearnerCsv::plan($parsed, $opts);

        if ($plan['blocking'] > 0) {
            return redirect()->route('learners.preview', ['token' => $token] + $query)
                ->with('error', $plan['blocking'] . ' ' . ($plan['blocking'] === 1 ? 'row still has a problem' : 'rows still have problems') . '. Nothing was imported.');
        }

        if ($plan['totals']['create'] === 0) {
            return redirect()->route('learners.preview', ['token' => $token] + $query)
                ->with('error', 'There is nobody new to admit in this file.');
        }

        try {
            $summary = LearnerCsv::apply($plan, $opts);
        } catch (QueryException $e) {
            report($e);

            return redirect()->route('learners.preview', ['token' => $token] + $query)
                ->with('error', 'Someone admitted a learner with one of these admission numbers while you were checking. Nothing was imported. The preview below is up to date.');
        }

        // Passwords are handed over once, as a download, and are not kept
        $credentialsToken = null;

        if ($summary['credentials']) {
            $credentialsToken = auth()->id() . '-' . Str::uuid();

            $stream = fopen('php://temp', 'r+');
            LearnerCsv::write($stream, ['Parent', 'Login email', 'Password', 'Children'], $summary['credentials']);
            rewind($stream);
            Storage::disk('local')->put($this->credentialsPath($credentialsToken), stream_get_contents($stream));
            fclose($stream);
        }

        unset($summary['credentials']);
        $summary['credentials_token'] = $credentialsToken;
        $summary['credentials_count'] = $credentialsToken ? $summary['parents_new'] : 0;

        Storage::disk('local')->delete($this->path($token));

        session()->put('learner_import', $summary);

        return redirect()->route('learners.done');
    }

    public function done(): View|RedirectResponse
    {
        $summary = session('learner_import');

        if (! $summary) {
            return redirect()->route('learners.import');
        }

        return view('learner-import.done', ['s' => $summary]);
    }

    public function template(): StreamedResponse
    {
        return $this->download('learner-import-template.csv', LearnerCsv::HEADINGS, LearnerCsv::templateRows());
    }

    public function export(Request $request): StreamedResponse
    {
        $classId = $request->filled('school_class_id') ? (int) $request->input('school_class_id') : null;
        $class   = $classId ? SchoolClass::find($classId) : null;

        return $this->download(
            Str::slug('learners ' . ($class?->name ?? 'all grades')) . '.csv',
            LearnerCsv::HEADINGS,
            LearnerCsv::exportRows($classId)
        );
    }

    /**
     * The rows that could not be imported, with the reason, to fix and upload again.
     */
    public function rejects(Request $request, string $token): StreamedResponse|RedirectResponse
    {
        $text = $this->read($token);

        if ($text === null) {
            return $this->expired();
        }

        $opts   = LearnerCsv::options($request->query());
        $parsed = LearnerCsv::parse($text, $opts);

        abort_unless($parsed['ok'], 404);

        return $this->download(
            'learners-to-fix.csv',
            array_merge($parsed['header'], ['Problem']),
            LearnerCsv::rejectRows($parsed)
        );
    }

    /**
     * The new parent logins, downloaded once and then deleted.
     */
    public function credentials(string $token): StreamedResponse|RedirectResponse
    {
        abort_unless(preg_match('/^' . preg_quote((string) auth()->id(), '/') . '-[0-9a-f-]{36}$/', $token) === 1, 404);

        $disk = Storage::disk('local');
        $path = $this->credentialsPath($token);

        if (! $disk->exists($path)) {
            return redirect()->route('learners.done')->with('error', 'The login details have already been downloaded or have expired.');
        }

        $content = $disk->get($path);
        $disk->delete($path);

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, 'parent-logins.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ---------------------------------------------------------------- */

    private function classes()
    {
        return SchoolClass::with('sections')->get()->sortBy('name', SORT_NATURAL)->values();
    }

    private function expired(): RedirectResponse
    {
        return redirect()->route('learners.import')
            ->with('error', 'That upload has expired. Please upload the file again.');
    }

    private function download(string $name, array $header, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $handle = fopen('php://output', 'w');
            LearnerCsv::write($handle, $header, $rows);
            fclose($handle);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function path(string $token): string
    {
        return self::DIRECTORY . "/{$token}.csv";
    }

    private function credentialsPath(string $token): string
    {
        return self::DIRECTORY . "/credentials-{$token}.csv";
    }

    /**
     * Only the person who uploaded a file can open it.
     */
    private function read(string $token): ?string
    {
        if (preg_match('/^' . preg_quote((string) auth()->id(), '/') . '-[0-9a-f-]{36}$/', $token) !== 1) {
            return null;
        }

        $disk = Storage::disk('local');

        return $disk->exists($this->path($token)) ? $disk->get($this->path($token)) : null;
    }

    /**
     * Remove old uploads (a day) and any login-detail files left behind (a few hours).
     */
    private function prune(): void
    {
        $disk = Storage::disk('local');

        foreach ($disk->files(self::DIRECTORY) as $file) {
            $limit = str_contains($file, 'credentials-') ? now()->subHours(3) : now()->subDay();

            if ($disk->lastModified($file) < $limit->getTimestamp()) {
                $disk->delete($file);
            }
        }
    }
}
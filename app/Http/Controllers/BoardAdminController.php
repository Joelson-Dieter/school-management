<?php

namespace App\Http\Controllers;

use App\Models\BoardDocument;
use App\Models\BoardDownload;
use App\Models\FinancialStatement;
use App\Support\Board\Board;
use App\Support\Board\BoardReports;
use App\Support\FeeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class BoardAdminController extends Controller
{
    public function index(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $members = Board::currentMembers()->count();

        $docs = BoardDocument::with('publisher')->withCount('downloads')
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('category'), fn ($q, $c) => $q->where('category', $c))
            ->orderByDesc('published_at')->orderByDesc('id')->paginate(20)->withQueryString();

        $readers = BoardDownload::whereIn('board_document_id', $docs->pluck('id'))->selectRaw('board_document_id, count(distinct user_id) as n')->groupBy('board_document_id')->pluck('n', 'board_document_id');

        return view('board.admin.index', [
            'docs' => $docs, 'readers' => $readers, 'members' => $members, 'term' => $term, 'year' => $year, 'types' => BoardReports::TYPES,
            'statements' => FinancialStatement::where('status', 'final')->orderByDesc('year')->orderByDesc('term')->orderByDesc('version')->limit(10)->get()
                ->map(fn ($s) => ['st' => $s, 'shared' => BoardDocument::where('financial_statement_id', $s->id)->whereIn('status', ['published', 'withdrawn'])->exists()]),
        ]);
    }

    public function show(BoardDocument $document): View
    {
        $document->load(['publisher', 'statement']);

        $members = Board::currentMembers();
        $log     = BoardDownload::with('user')->where('board_document_id', $document->id)->orderByDesc('downloaded_at')->limit(50)->get();
        $got     = $log->pluck('user_id')->unique();

        return view('board.admin.show', ['d' => $document, 'log' => $log, 'waiting' => $members->reject(fn ($m) => $got->contains($m->user_id)), 'members' => $members->count(), 'readers' => $got->count()]);
    }

    public function preview(Request $request)
    {
        $d = $request->validate(['type' => ['required', Rule::in(array_keys(BoardReports::TYPES))], 'term' => ['required', 'integer', 'between:1,3'], 'year' => ['required', 'integer', 'between:2020,2100']]);

        try {
            $pdf = Board::renderReport($d['type'], (int) $d['term'], (int) $d['year']);
        } catch (\Throwable $e) {
            return back()->with('error', 'The preview could not be made: ' . $e->getMessage());
        }

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="Preview-' . $d['type'] . '.pdf"']);
    }

    public function pack(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'term' => ['required', 'integer', 'between:1,3'], 'year' => ['required', 'integer', 'between:2020,2100'],
            'types' => ['nullable', 'array'], 'types.*' => [Rule::in(array_keys(BoardReports::TYPES))],
        ]);

        if (empty($d['types']) && ! $request->boolean('statement')) {
            return back()->withInput()->with('error', 'Tick at least one report, or the financial statement.');
        }

        $r = Board::publishPack($d['types'] ?? [], (int) $d['term'], (int) $d['year'], $request->boolean('statement'), $request->user());

        $told = $request->boolean('notify') ? Board::notify($r['docs']) : 0;

        return back()->with($r['docs']->isEmpty() ? 'error' : 'success', ($r['docs']->isNotEmpty() ? $r['docs']->count() . ' ' . ($r['docs']->count() === 1 ? 'document was' : 'documents were') . ' published' . ($told ? " and {$told} board " . ($told === 1 ? 'member was' : 'members were') . ' told' : '') . '.' : 'Nothing was published.')
            . ($r['errors'] ? ' ' . implode(' ', $r['errors']) : ''));
    }

    public function share(Request $request, FinancialStatement $statement): RedirectResponse
    {
        try {
            $doc = Board::shareStatement($statement, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $told = $request->boolean('notify') ? Board::notify(collect([$doc])) : 0;

        return back()->with('success', "Shared with the board.{$this->told($told)}");
    }

    public function upload(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'category' => ['required', Rule::in(['meeting', 'policy', 'other', 'report'])], 'title' => ['required', 'string', 'max:200'], 'summary' => ['nullable', 'string', 'max:300'],
            'meeting_date' => ['nullable', 'date'], 'file' => ['required', 'file', 'mimes:' . config('board.upload_types'), 'max:' . ((int) config('board.upload_max_mb') * 1024)],
        ], ['file.mimes' => 'Upload a PDF, Word, Excel or PowerPoint file.', 'file.max' => 'The file is too large.']);

        $doc  = Board::publishUpload($d, $request->file('file'), $request->user());
        $told = $request->boolean('notify') ? Board::notify(collect([$doc])) : 0;

        return back()->with('success', "Published.{$this->told($told)}");
    }

    public function withdraw(Request $request, BoardDocument $document): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:300']], ['reason.required' => 'Say why it is being withdrawn.']);

        Board::withdraw($document, $d['reason'], $request->user());

        return back()->with('success', 'Withdrawn. Board members can no longer see or download it.');
    }

    public function restore(BoardDocument $document): RedirectResponse
    {
        try {
            Board::restore($document);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Restored to the board.');
    }

    private function told(int $n): string
    {
        return $n ? " {$n} board " . ($n === 1 ? 'member was' : 'members were') . ' told.' : '';
    }
}
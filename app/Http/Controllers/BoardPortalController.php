<?php

namespace App\Http\Controllers;

use App\Models\BoardDocument;
use App\Models\BoardDownload;
use App\Models\BoardMember;
use App\Support\Board\Board;
use Illuminate\Http\Request;

class BoardPortalController extends Controller
{
    private function blocked()
    {
        return response()->view('board.blocked', [], 403);
    }

    private function unread(Request $request)
    {
        return BoardDocument::where('status', 'published')->whereNotIn('id', BoardDownload::where('user_id', $request->user()->id)->select('board_document_id'));
    }

    public function index(Request $request)
    {
        $user = $request->user();

        if (! Board::mayEnter($user)) {
            return $this->blocked();
        }

        $latest = BoardDocument::with('statement')->where('status', 'published')->where('source', 'statement')->orderByDesc('year')->orderByDesc('term')->orderByDesc('version')->first();

        return view('board.index', [
            'statement' => $latest?->statement, 'statementDoc' => $latest,
            'unread' => $this->unread($request)->orderByDesc('published_at')->limit(6)->get(),
            'recent' => BoardDocument::where('status', 'published')->orderByDesc('published_at')->limit(10)->get(),
            'downloaded' => BoardDownload::where('user_id', $user->id)->pluck('board_document_id')->all(),
            'member' => BoardMember::where('user_id', $user->id)->first(),
            'preview' => ! $user->hasRole('board'),
        ]);
    }

    public function documents(Request $request)
    {
        $user = $request->user();

        if (! Board::mayEnter($user)) {
            return $this->blocked();
        }

        $docs = BoardDocument::where('status', 'published')
            ->when($request->input('category'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->input('year'), fn ($q, $y) => $q->where('year', $y))
            ->when($request->input('term'), fn ($q, $t) => $q->where('term', $t))
            ->when($request->input('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%{$s}%")->orWhere('summary', 'like', "%{$s}%")))
            ->orderByDesc('published_at')->paginate(20)->withQueryString();

        return view('board.documents', [
            'docs' => $docs, 'downloaded' => BoardDownload::where('user_id', $user->id)->pluck('board_document_id')->all(),
            'years' => BoardDocument::where('status', 'published')->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year'),
            'preview' => ! $user->hasRole('board'),
        ]);
    }

    public function download(Request $request, BoardDocument $document)
    {
        if (! Board::mayEnter($request->user())) {
            return $this->blocked();
        }

        abort_unless($document->status === 'published', 404);

        return Board::stream($document, $request->user(), $request->ip());
    }
}
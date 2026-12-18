<?php

namespace App\Http\Controllers;

use App\Models\BoardDownload;
use App\Models\BoardMember;
use App\Support\Board\Board;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class BoardMemberController extends Controller
{
    public function index(): View
    {
        $members = BoardMember::with('user')->orderByDesc('active')->orderBy('term_start')->get();

        return view('board.admin.members', ['members' => $members, 'downloads' => BoardDownload::selectRaw('user_id, count(*) as n')->groupBy('user_id')->pluck('n', 'user_id')]);
    }

    public function create(): View
    {
        return view('board.admin.member_form', ['member' => new BoardMember(['position' => 'Member', 'term_start' => today()]), 'editing' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:150'], 'position' => ['required', Rule::in(config('board.positions'))],
            'represents' => ['nullable', Rule::in(config('board.represents'))], 'term_start' => ['required', 'date'], 'term_end' => ['nullable', 'date', 'after:term_start'], 'notes' => ['nullable', 'string', 'max:300'],
        ], ['term_end.after' => 'The term must end after it starts.']);

        try {
            $r = Board::addMember($d, $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('board.members')->with($r['emailed'] ? 'success' : 'error', $r['emailed']
            ? ($r['new'] ? "Added. An email with a link to set their password has been sent to {$r['member']->user->email}." : 'Added. They already had an account, so they were told they can now use the board portal.')
            : 'Added, but the email could not be sent. Check the mail settings, then use "Send invitation again".');
    }

    public function edit(BoardMember $member): View
    {
        return view('board.admin.member_form', ['member' => $member->load('user'), 'editing' => true]);
    }

    public function update(Request $request, BoardMember $member): RedirectResponse
    {
        $d = $request->validate([
            'position' => ['required', Rule::in(config('board.positions'))], 'represents' => ['nullable', Rule::in(config('board.represents'))],
            'term_start' => ['required', 'date'], 'term_end' => ['nullable', 'date', 'after:term_start'], 'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $member->update($d);

        return redirect()->route('board.members')->with('success', 'Updated.');
    }

    public function end(Request $request, BoardMember $member): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Say why access is ending.']);

        Board::endMember($member, $d['reason'], $request->user());

        return back()->with('success', 'Board access ended.');
    }

    public function reactivate(BoardMember $member): RedirectResponse
    {
        Board::reactivate($member);

        return back()->with('success', 'Board access restored.' . ($member->term_end && $member->term_end->lt(today()) ? ' Their term has already finished, so extend it, or they still cannot enter.' : ''));
    }

    public function invite(BoardMember $member): RedirectResponse
    {
        $sent = Board::invite($member);

        return back()->with($sent ? 'success' : 'error', $sent ? 'Invitation sent.' : 'The email could not be sent. Check the mail settings.');
    }
}
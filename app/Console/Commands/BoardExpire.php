<?php

namespace App\Console\Commands;

use App\Models\BoardMember;
use App\Models\User;
use App\Support\Board\Board;
use App\Support\ExpenseNotices;
use Illuminate\Console\Command;

class BoardExpire extends Command
{
    protected $signature = 'board:expire';

    protected $description = 'End board access for members whose term has finished';

    public function handle(): int
    {
        $ended = collect();

        foreach (BoardMember::with('user')->where('active', true)->whereNotNull('term_end')->whereDate('term_end', '<', today())->get() as $m) {
            Board::endMember($m, 'Their term ended on ' . $m->term_end->format('j M Y') . '.');
            $ended->push($m->user->name . ' (' . $m->position . ')');
        }

        if ($ended->isNotEmpty()) {
            ExpenseNotices::email(User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'headteacher']))->get(), 'Board access ended',
                "Board access ended for:\n- " . $ended->implode("\n- ") . "\n\n" . route('board.members'));
        }

        $this->info($ended->isEmpty() ? 'No board terms have ended.' : $ended->count() . ' board member(s) ended.');

        return self::SUCCESS;
    }
}
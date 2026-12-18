<?php

namespace App\Console\Commands;

use App\Models\ReportFreeze;
use App\Models\ReportPublication;
use App\Support\Freeze\Freeze;
use App\Support\Freeze\Overrides;
use Illuminate\Console\Command;

class ReportsFreeze extends Command
{
    protected $signature = 'reports:freeze {--published : Freeze every published report card that is not yet frozen} {--verify : Check every frozen term against its seal}';

    protected $description = 'Close finished corrections, and optionally freeze published report cards or verify the seals';

    public function handle(): int
    {
        if ($this->option('published')) {
            $n = 0;

            foreach (ReportPublication::where('status', 'published')->get() as $p) {
                if (! Freeze::forClass($p->school_class_id, $p->term, $p->year)) {
                    Freeze::freeze($p->school_class_id, $p->term, $p->year, $p->published_by, 'publish');
                    $n++;
                }
            }

            $this->info("{$n} published report card sets were frozen.");
        }

        $closed = Overrides::expireDue();
        $this->info("{$closed} correction windows were closed.");

        if ($this->option('verify')) {
            $bad = 0;

            foreach (ReportFreeze::whereNull('lifted_at')->whereDoesntHave('overrides', fn ($q) => $q->where('status', 'approved'))->get() as $f) {
                if (! Freeze::verify($f, true)) {
                    $bad++;
                }
            }

            $this->line($bad ? "{$bad} frozen terms no longer match their seal. The headteacher was told." : 'Every frozen term matches its seal.');
        }

        return self::SUCCESS;
    }
}
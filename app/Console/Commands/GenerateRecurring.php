<?php

namespace App\Console\Commands;

use App\Support\Recurring;
use Illuminate\Console\Command;

class GenerateRecurring extends Command
{
    protected $signature = 'recurring:generate {--quiet-mail : Create the items without emailing the bursar}';

    protected $description = 'Create the recurring bills and income that are due soon, for the bursar to confirm';

    public function handle(): int
    {
        $created = Recurring::generate(null, ! $this->option('quiet-mail'));

        $this->info($created->isEmpty() ? 'Nothing new is due.' : $created->count() . ' recurring items created for confirming.');

        return self::SUCCESS;
    }
}
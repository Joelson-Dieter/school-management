<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\ExpenseNotices;
use App\Support\Transport\Compliance;
use App\Support\Transport\Transport;
use Illuminate\Console\Command;

class TransportDaily extends Command
{
    protected $signature = 'transport:daily {--alerts : Email the weekly list of documents that are expired or about to expire}';

    protected $description = 'Create the day\'s bus trips, or send the weekly compliance alerts';

    public function handle(): int
    {
        if ($this->option('alerts')) {
            $o = Compliance::overview();

            if ($o['items']->isEmpty()) {
                $this->info('Every transport document is in order.');

                return self::SUCCESS;
            }

            $lines = $o['items']->take(25)->map(fn ($i) => '- ' . $i['who'] . ': ' . $i['label'] . ' ' . ['expired' => 'has expired', 'missing' => 'is not recorded', 'expiring' => 'expires in ' . $i['days'] . ' days'][$i['state']]);

            ExpenseNotices::email(User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'transport', 'headteacher']))->get(), 'School bus documents need attention',
                $lines->implode("\n") . "\n\n" . route('transport.index'));

            $this->info($o['items']->count() . ' items reported.');

            return self::SUCCESS;
        }

        $r = Transport::createTrips(today());

        $this->info(! empty($r['closed']) ? "No school today ({$r['closed']}), so no trips were created." : "{$r['made']} trips created for today, {$r['existing']} already existed.");

        return self::SUCCESS;
    }
}
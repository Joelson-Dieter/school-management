<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\ExpenseNotices;
use App\Support\Stores\Stock;
use Illuminate\Console\Command;

class StoresAlerts extends Command
{
    protected $signature = 'stores:alerts';

    protected $description = 'Email the bursar and storekeepers about low and expiring stock';

    public function handle(): int
    {
        $low      = Stock::low();
        $expiring = Stock::expiring();

        if ($low->isEmpty() && $expiring->isEmpty()) {
            $this->info('Stock is fine.');

            return self::SUCCESS;
        }

        $lines = collect();

        foreach ($low->take(15) as $i) {
            $lines->push("- Low: {$i->name}, {$i->fmt($i->qty)} left (reorder at {$i->fmt($i->reorder_level)})");
        }

        foreach ($expiring->take(15) as $b) {
            $lines->push('- ' . ($b->expiry_date->isPast() ? 'EXPIRED' : 'Expires ' . $b->expiry_date->format('j M')) . ": {$b->item->name}, {$b->item->fmt($b->qty_left)}");
        }

        $to = User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', ['storekeeper', 'bursar']))->get();

        ExpenseNotices::email($to->isNotEmpty() ? $to : User::role('admin')->whereNull('disabled_at')->get(),
            'Stock needs attention: ' . $low->count() . ' low, ' . $expiring->count() . ' expiring',
            $lines->implode("\n") . "\n\nSee all stock:\n" . route('stores.index'));

        $this->info('Alert sent.');

        return self::SUCCESS;
    }
}
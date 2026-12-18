<?php

namespace App\Console\Commands;

use App\Models\MaintenanceJob;
use App\Models\User;
use App\Support\Assets\Assets;
use App\Support\Assets\Maintenance;
use App\Support\ExpenseNotices;
use Illuminate\Console\Command;

class AssetsMaintenance extends Command
{
    protected $signature = 'assets:maintenance';

    protected $description = 'Create jobs from service plans that are coming due, and send a daily maintenance digest';

    public function handle(): int
    {
        $made = Maintenance::planJobs();
        $s    = Assets::snapshot();

        $overdue = MaintenanceJob::whereNotIn('status', ['done', 'cancelled'])->whereNotNull('due_on')->whereDate('due_on', '<', today())->count();
        $lines   = collect();

        if ($made) { $lines->push("- {$made} service " . ($made === 1 ? 'job was' : 'jobs were') . ' created from plans'); }
        if ($s['jobs_new']) { $lines->push("- {$s['jobs_new']} reported " . ($s['jobs_new'] === 1 ? 'problem has' : 'problems have') . ' not been assigned'); }
        if ($overdue) { $lines->push("- {$overdue} " . ($overdue === 1 ? 'job is' : 'jobs are') . ' past its due date'); }
        if ($s['warranty']) { $lines->push("- {$s['warranty']} " . ($s['warranty'] === 1 ? 'warranty ends' : 'warranties end') . ' within ' . config('assets.warranty_warn_days') . ' days'); }

        if ($lines->isNotEmpty()) {
            $to = User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', ['maintenance', 'storekeeper', 'bursar']))->get();

            ExpenseNotices::email($to->isNotEmpty() ? $to : User::role('admin')->whereNull('disabled_at')->get(), 'Maintenance: what needs attention', $lines->implode("\n") . "\n\n" . route('maintenance.index'));
        }

        $this->info($lines->isEmpty() ? 'Nothing needs attention.' : $lines->implode(' | '));

        return self::SUCCESS;
    }
}
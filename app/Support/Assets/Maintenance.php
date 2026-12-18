<?php

namespace App\Support\Assets;

use App\Models\Asset;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\MaintenanceJob;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Support\EvidenceImages;
use App\Support\ExpenseNotices;
use App\Support\Finance;
use App\Support\LessonKit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Maintenance
{
    public static function number(MaintenanceJob $j): string
    {
        return 'MNT-' . $j->created_at->year . '-' . str_pad((string) $j->id, 5, '0', STR_PAD_LEFT);
    }

    private static function managers()
    {
        return User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', ['maintenance', 'storekeeper', 'bursar']))->get();
    }

    /** Anyone on staff reports a problem */
    public static function report(array $d, User $by, array $files = []): MaintenanceJob
    {
        $tag   = strtoupper(trim((string) ($d['asset_tag'] ?? '')));
        $asset = $tag !== '' ? Asset::where('tag', $tag)->first() : null;

        if ($tag !== '' && ! $asset) {
            throw new RuntimeException("No asset has the tag {$tag}. Check the label, or leave it empty and choose the place.");
        }

        $job = DB::transaction(function () use ($d, $by, $files, $asset) {
            $job = MaintenanceJob::create([
                'asset_id' => $asset?->id, 'location_id' => $d['location_id'] ?? $asset?->location_id, 'title' => trim($d['title']), 'description' => $d['description'] ?? null,
                'priority' => $d['priority'], 'status' => 'reported', 'reported_by' => $by->id, 'reported_on' => today(),
            ]);

            $job->update(['number' => self::number($job)]);

            foreach ($files as $upload) {
                $job->files()->create(EvidenceImages::store($upload, 'maintenance/' . $job->id) + ['kind' => 'photo', 'uploaded_by' => $by->id]);
            }

            if ($asset) {
                Assets::event($asset, 'maintenance', "Problem reported: {$job->title} ({$job->number})", $by);
            }

            return $job;
        });

        $to = self::managers();

        if ($job->priority === 'urgent') {
            $to = $to->merge(User::whereNull('disabled_at')->role('headteacher')->get())->unique('id');
        }

        ExpenseNotices::email($to, ($job->priority === 'urgent' ? 'URGENT: ' : '') . 'A maintenance problem was reported', "A problem was reported:\n" . route('maintenance.show', $job));

        return $job;
    }

    public static function update(MaintenanceJob $job, array $d, User $by): void
    {
        if (! $job->isOpen()) {
            throw new RuntimeException('This job is closed.');
        }

        $assigned = ! empty($d['assigned_to']) || ! empty($d['vendor_id']);
        $status   = $d['status'];

        if ($status === 'reported' && $assigned) {
            $status = 'assigned';
        }

        $job->update([
            'assigned_to' => $d['assigned_to'] ?? null, 'vendor_id' => $d['vendor_id'] ?? null, 'due_on' => $d['due_on'] ?? null, 'est_cost' => $d['est_cost'] ?? null,
            'priority' => $d['priority'], 'status' => $status, 'started_on' => in_array($status, ['in_progress', 'waiting'], true) ? ($job->started_on ?? today()) : $job->started_on,
        ]);

        if ($job->asset) {
            if (in_array($status, ['in_progress', 'waiting'], true) && in_array($job->asset->status, ['in_use', 'in_store'], true)) {
                $job->asset->update(['status_before' => $job->asset->status, 'status' => 'under_repair']);
                Assets::event($job->asset, 'maintenance', "Under repair ({$job->number})", $by);
            }
        }

        if ($job->assignee && (int) $job->assigned_to !== (int) $by->id) {
            ExpenseNotices::email(collect([$job->assignee]), 'A maintenance job was assigned to you', "Please open it:\n" . route('maintenance.show', $job));
        }
    }

    private static function restore(Asset $asset): void
    {
        $busy = MaintenanceJob::where('asset_id', $asset->id)->whereIn('status', ['in_progress', 'waiting'])->exists();

        if ($asset->status === 'under_repair' && ! $busy) {
            $asset->update(['status' => $asset->status_before ?: 'in_use', 'status_before' => null]);
        }
    }

    public static function complete(MaintenanceJob $job, array $d, User $by): MaintenanceJob
    {
        if (! $job->isOpen()) {
            throw new RuntimeException('This job is already closed.');
        }

        return DB::transaction(function () use ($job, $d, $by) {
            $done = Carbon::parse($d['completed_on']);
            $cost = round((float) ($d['actual_cost'] ?? 0), 2);

            $job->update(['status' => 'done', 'completed_on' => $done, 'actual_cost' => $cost > 0 ? $cost : null, 'resolution' => trim($d['resolution']),
                'condition_after' => $d['condition_after'] ?? null, 'started_on' => $job->started_on ?? $done]);

            if ($asset = $job->asset) {
                if (! empty($d['condition_after'])) {
                    Assets::setCondition($asset, $d['condition_after'], "After {$job->number}", $by);
                }

                Assets::event($asset, 'maintenance', "Completed: {$job->title} ({$job->number})", $by, $job->resolution);
                self::restore($asset->refresh());
            }

            if ($plan = $job->plan) {
                $plan->update(['last_done_on' => $done, 'next_due_on' => $done->copy()->addMonthsNoOverflow($plan->interval_months)]);
            }

            if (! empty($d['create_expense']) && $cost > 0) {
                $job->update(['expense_id' => self::makeExpense($job, $cost, $by)->id]);
            }

            return $job->refresh();
        });
    }

    public static function cancel(MaintenanceJob $job, string $reason, User $by): void
    {
        if (! $job->isOpen()) {
            throw new RuntimeException('This job is already closed.');
        }

        $job->update(['status' => 'cancelled', 'resolution' => $reason]);

        if ($job->asset) {
            self::restore($job->asset);
        }
    }

    private static function makeExpense(MaintenanceJob $job, float $cost, User $by): Expense
    {
        $date  = today();
        $needs = Finance::needsApproval($cost, $by);

        $expense = Expense::create([
            'expense_date' => $date, 'term' => LessonKit::term($date), 'year' => $date->year,
            'expense_category_id' => ExpenseCategory::where('name', 'Repairs and maintenance')->value('id') ?: ExpenseCategory::where('name', 'Miscellaneous')->value('id'),
            'vendor_id' => $job->vendor_id, 'payee' => $job->vendor_id ? null : 'Repairs (no supplier named)',
            'description' => "Repair: {$job->title} ({$job->number})", 'notes' => $job->asset ? "Asset {$job->asset->tag}" : null,
            'amount' => $cost, 'status' => $needs ? 'pending' : 'approved', 'created_by' => $by->id,
            'approved_by' => $needs ? null : ($by->hasAnyRole(['admin', 'headteacher']) ? $by->id : null), 'approved_at' => $needs ? null : now(),
            'review_note' => $needs ? null : "Maintenance job {$job->number}", 'source' => 'maintenance', 'source_key' => 'job' . $job->id,
        ]);

        $expense->update(['number' => Finance::number($expense)]);

        if ($needs) {
            ExpenseNotices::email(Finance::approvers(), "Expense awaiting your approval: {$expense->number}", "A repair cost is above the approval limit:\n" . route('expenses.show', $expense));
        }

        return $expense;
    }

    /** Create a job for every service plan that is coming due */
    public static function planJobs(): int
    {
        $made = 0;

        foreach (MaintenancePlan::with('asset')->where('active', true)->whereDate('next_due_on', '<=', today()->addDays(30))->get() as $plan) {
            if ($plan->next_due_on->gt(today()->addDays($plan->lead_days))) {
                continue;
            }

            if (MaintenanceJob::where('plan_id', $plan->id)->whereNotIn('status', ['done', 'cancelled'])->exists()) {
                continue;
            }

            $job = MaintenanceJob::create([
                'asset_id' => $plan->asset_id, 'location_id' => $plan->location_id ?? $plan->asset?->location_id, 'plan_id' => $plan->id, 'title' => $plan->title,
                'description' => $plan->notes, 'priority' => 'normal', 'status' => ($plan->assigned_to || $plan->vendor_id) ? 'assigned' : 'reported', 'reported_on' => today(),
                'assigned_to' => $plan->assigned_to, 'vendor_id' => $plan->vendor_id, 'due_on' => $plan->next_due_on, 'est_cost' => $plan->est_cost,
            ]);

            $job->update(['number' => self::number($job)]);
            $made++;
        }

        return $made;
    }
}
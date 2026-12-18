<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringOccurrence extends Model
{
    /** status => [label, badge class] */
    public const STATUSES = [
        'pending'   => ['To confirm', 'sm-badge-transferred'],
        'confirmed' => ['Confirmed', 'sm-badge-graduated'],
        'skipped'   => ['Skipped', 'sm-badge-suspended'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'confirmed_at' => 'datetime', 'notified_at' => 'datetime', 'amount' => 'float'];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function template(): BelongsTo { return $this->belongsTo(RecurringTemplate::class, 'recurring_template_id'); }
    public function expense(): BelongsTo { return $this->belongsTo(Expense::class); }
    public function income(): BelongsTo { return $this->belongsTo(Income::class); }
    public function confirmer(): BelongsTo { return $this->belongsTo(User::class, 'confirmed_by'); }
}
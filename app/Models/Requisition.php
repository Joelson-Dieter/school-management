<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Requisition extends Model
{
    /** status => [label, badge class] */
    public const STATUSES = [
        'pending'   => ['Awaiting approval', 'sm-badge-transferred'],
        'approved'  => ['Approved, to buy', 'sm-badge-active'],
        'rejected'  => ['Returned', 'sm-badge-suspended'],
        'purchased' => ['Purchased', 'sm-badge-graduated'],
        'cancelled' => ['Cancelled', 'sm-badge-suspended'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'needed_by'       => 'date',
            'reviewed_at'     => 'datetime',
            'estimated_total' => 'decimal:2',
        ];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function lessonPlan(): BelongsTo { return $this->belongsTo(LessonPlan::class); }
    public function remedialGroup(): BelongsTo { return $this->belongsTo(RemedialGroup::class); }
    public function items(): HasMany { return $this->hasMany(RequisitionItem::class); }
    public function expenses(): HasMany { return $this->hasMany(Expense::class); }
}
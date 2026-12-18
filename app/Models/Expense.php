<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    /** status => [label, badge class] */
    public const STATUSES = [
        'pending'  => ['Awaiting approval', 'sm-badge-transferred'],
        'approved' => ['Approved, to pay', 'sm-badge-active'],
        'paid'     => ['Paid', 'sm-badge-graduated'],
        'rejected' => ['Rejected', 'sm-badge-suspended'],
        'void'     => ['Void', 'sm-badge-suspended'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'paid_on'      => 'date',
            'approved_at'  => 'datetime',
            'voided_at'    => 'datetime',
            'amount'       => 'decimal:2',
        ];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function payeeName(): string
    {
        return $this->vendor?->name ?: ($this->payee ?: '-');
    }

    public function category(): BelongsTo { return $this->belongsTo(ExpenseCategory::class, 'expense_category_id'); }
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function feeItem(): BelongsTo { return $this->belongsTo(FeeItem::class); }
    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
    public function remedialGroup(): BelongsTo { return $this->belongsTo(RemedialGroup::class); }
    public function lessonPlan(): BelongsTo { return $this->belongsTo(LessonPlan::class); }
    public function requisition(): BelongsTo { return $this->belongsTo(Requisition::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function payer(): BelongsTo { return $this->belongsTo(User::class, 'paid_by'); }
    public function voider(): BelongsTo { return $this->belongsTo(User::class, 'voided_by'); }
    public function items(): HasMany { return $this->hasMany(ExpenseItem::class); }
    public function files(): HasMany { return $this->hasMany(ExpenseFile::class); }
}
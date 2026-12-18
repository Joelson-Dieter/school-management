<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    /** status => [label, badge class] */
    public const STATUSES = [
        'draft'     => ['Draft', 'sm-badge-suspended'],
        'submitted' => ['Awaiting approval', 'sm-badge-transferred'],
        'approved'  => ['Approved, to pay', 'sm-badge-active'],
        'paid'      => ['Paid', 'sm-badge-graduated'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'approved_at' => 'datetime', 'paid_on' => 'date'];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function label(): string
    {
        return Carbon::create($this->year, $this->month, 1)->format('F Y');
    }

    public function rateSet(): BelongsTo { return $this->belongsTo(PayrollRateSet::class, 'rate_set_id'); }
    public function preparer(): BelongsTo { return $this->belongsTo(User::class, 'prepared_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function payer(): BelongsTo { return $this->belongsTo(User::class, 'paid_by'); }
    public function payslips(): HasMany { return $this->hasMany(Payslip::class); }
}
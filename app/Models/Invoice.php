<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    /** display status => [label, badge class] */
    public const STATUSES = [
        'paid'    => ['Paid', 'sm-badge-graduated'],
        'partial' => ['Part paid', 'sm-badge-transferred'],
        'unpaid'  => ['Unpaid', 'sm-badge-suspended'],
        'overdue' => ['Overdue', 'sm-badge-active'],
        'void'    => ['Void', 'sm-badge-suspended'],
    ];

    protected $fillable = [
        'number', 'student_id', 'fee_structure_id', 'term', 'year',
        'issue_date', 'due_date', 'total', 'paid', 'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date'   => 'date',
            'total'      => 'decimal:2',
            'paid'       => 'decimal:2',
            'term'       => 'integer',
            'year'       => 'integer',
        ];
    }

    protected function balance(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->total - (float) $this->paid, 2));
    }

    /**
     * paid | partial | unpaid | overdue | void
     */
    protected function displayStatus(): Attribute
    {
        return Attribute::get(function () {
            if ($this->status === 'void') {
                return 'void';
            }
            if ($this->balance <= 0) {
                return 'paid';
            }
            if ($this->due_date && $this->due_date->lt(today())) {
                return 'overdue';
            }

            return (float) $this->paid > 0 ? 'partial' : 'unpaid';
        });
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->display_status];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /**
     * Refresh total and paid from the invoice lines and the valid payments.
     */
    public function recalculate(): void
    {
        $total = Money::cents($this->items()->sum('amount'));

        $paid = Money::cents(
            PaymentAllocation::where('invoice_id', $this->id)
                ->whereHas('payment', fn ($q) => $q->where('status', 'valid'))
                ->sum('amount')
        );

        $this->total = Money::fromCents($total);
        $this->paid  = Money::fromCents($paid);
        $this->save();
    }

    public static function prefix(int $year, int $term): string
    {
        return "INV-{$year}-T{$term}-";
    }

    public static function nextSequence(int $year, int $term): int
    {
        $prefix = self::prefix($year, $term);

        $last = static::where('number', 'like', $prefix . '%')
            ->orderByDesc('number')
            ->value('number');

        return $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
    }
}
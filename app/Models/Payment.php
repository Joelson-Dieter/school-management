<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    public const METHODS = [
        'mpesa'  => 'M-Pesa',
        'cash'   => 'Cash',
        'bank'   => 'Bank deposit',
        'cheque' => 'Cheque',
        'other'  => 'Other',
    ];

    /** Methods that must carry a reference such as a transaction code */
    public const NEEDS_REFERENCE = ['mpesa', 'bank', 'cheque'];

    protected $fillable = [
        'receipt_number', 'student_id', 'amount', 'method', 'reference',
        'payer_name', 'payer_phone', 'paid_on', 'notes', 'status',
        'void_reason', 'voided_at', 'voided_by', 'received_by',
    ];

    protected function casts(): array
    {
        return [
            'amount'    => 'decimal:2',
            'paid_on'   => 'date',
            'voided_at' => 'datetime',
        ];
    }

    protected function methodLabel(): Attribute
    {
        return Attribute::get(fn () => self::METHODS[$this->method] ?? ucfirst($this->method));
    }

    /**
     * Money received but not yet applied to an invoice (an overpayment or advance).
     */
    protected function unallocated(): Attribute
    {
        return Attribute::get(function () {
            $allocated = array_key_exists('allocated', $this->attributes)
                ? $this->attributes['allocated']
                : $this->allocations()->sum('amount');

            return max(0, round((float) $this->amount - (float) $allocated, 2));
        });
    }

    public function isVoid(): bool
    {
        return $this->status === 'void';
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
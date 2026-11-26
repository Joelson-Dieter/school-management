<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StkRequest extends Model
{
    /** status => [label, badge class] */
    public const STATUSES = [
        'pending'    => ['Waiting for PIN', 'sm-badge-transferred'],
        'confirming' => ['Confirming', 'sm-badge-transferred'],
        'paid'       => ['Paid', 'sm-badge-graduated'],
        'cancelled'  => ['Cancelled', 'sm-badge-suspended'],
        'failed'     => ['Failed', 'sm-badge-suspended'],
        'timeout'    => ['No response', 'sm-badge-suspended'],
    ];

    protected $table = 'mpesa_stk_requests';

    protected $fillable = [
        'student_id', 'user_id', 'phone', 'amount', 'account_ref', 'merchant_request_id',
        'checkout_request_id', 'status', 'result_code', 'result_desc', 'mpesa_receipt',
        'mpesa_transaction_id', 'payment_id', 'last_queried_at', 'callback_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'          => 'integer',
            'result_code'     => 'integer',
            'last_queried_at' => 'datetime',
            'callback_at'     => 'datetime',
        ];
    }

    public function isFinal(): bool
    {
        return in_array($this->status, ['paid', 'cancelled', 'failed', 'timeout'], true);
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(MpesaTransaction::class, 'mpesa_transaction_id');
    }

    /**
     * A payment was recorded for this learner (for example by the Paybill confirmation).
     * Close the matching waiting prompt so the parent's screen finishes.
     */
    public static function settle(int $studentId, int $cents, int $paymentId, string $receipt): void
    {
        if ($cents % 100 !== 0) {
            return;
        }

        $request = static::where('student_id', $studentId)
            ->whereIn('status', ['pending', 'confirming', 'timeout'])
            ->where('amount', intdiv($cents, 100))
            ->where('created_at', '>=', now()->subMinutes(60))
            ->latest('id')
            ->first();

        $request?->update([
            'status'        => 'paid',
            'payment_id'    => $paymentId,
            'mpesa_receipt' => $receipt,
            'result_code'   => 0,
            'result_desc'   => 'Payment recorded.',
        ]);
    }
}
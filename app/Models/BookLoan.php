<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookLoan extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_copy_id',
        'student_id',
        'teacher_id',
        'issued_by',
        'received_by',
        'issued_at',
        'due_date',
        'returned_at',
        'status',
        'fine_amount',
        'fine_paid',
        'issue_notes',
        'return_notes',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'due_date' => 'date',
            'returned_at' => 'date',
            'fine_amount' => 'decimal:2',
            'fine_paid' => 'decimal:2',
        ];
    }

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Determine whether this loan is overdue.
     */
    public function isOverdue(): bool
    {
        return $this->status === 'overdue'
            || (
                $this->status === 'borrowed'
                && $this->due_date->isPast()
                && !$this->due_date->isToday()
            );
    }

    /**
     * Get the borrower type.
     */
    public function getBorrowerTypeAttribute(): ?string
    {
        if ($this->student_id) {
            return 'Student';
        }

        if ($this->teacher_id) {
            return 'Teacher';
        }

        return null;
    }
}

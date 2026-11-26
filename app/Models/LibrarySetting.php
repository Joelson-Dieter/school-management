<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LibrarySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_max_books',
        'student_loan_days',
        'teacher_max_books',
        'teacher_loan_days',
        'fine_per_day',
        'fines_enabled',
        'barcode_enabled',
        'allow_renewals',
        'max_renewals',
        'renewal_days',
    ];

    protected function casts(): array
    {
        return [
            'student_max_books' => 'integer',
            'student_loan_days' => 'integer',
            'teacher_max_books' => 'integer',
            'teacher_loan_days' => 'integer',
            'fine_per_day' => 'decimal:2',
            'fines_enabled' => 'boolean',
            'barcode_enabled' => 'boolean',
            'allow_renewals' => 'boolean',
            'max_renewals' => 'integer',
            'renewal_days' => 'integer',
        ];
    }

    /**
     * Retrieve the school library settings,
     * creating default settings if none exist.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            []
        );
    }
}

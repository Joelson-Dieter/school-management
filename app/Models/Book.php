<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_category_id',
        'title',
        'isbn',
        'author',
        'publisher',
        'edition',
        'publication_year',
        'language',
        'description',
        'cover_image',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'publication_year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Book category.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(
            BookCategory::class,
            'book_category_id'
        );
    }

    /**
     * Physical copies belonging to this book.
     */
    public function copies(): HasMany
    {
        return $this->hasMany(
            BookCopy::class,
            'book_id'
        );
    }

    /**
     * All loans belonging to this book through its copies.
     */
    public function loans(): HasManyThrough
    {
        return $this->hasManyThrough(
            BookLoan::class,
            BookCopy::class,
            'book_id',
            'book_copy_id',
            'id',
            'id'
        );
    }
}

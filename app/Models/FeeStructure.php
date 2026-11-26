<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeStructure extends Model
{
    protected $fillable = ['school_class_id', 'term', 'year', 'due_date', 'notes'];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'term'     => 'integer',
            'year'     => 'integer',
        ];
    }

    protected function label(): Attribute
    {
        return Attribute::get(fn () => "Term {$this->term}, {$this->year}");
    }

    protected function compulsoryTotal(): Attribute
    {
        return Attribute::get(fn () => round(
            $this->items->where('is_optional', false)->sum(fn ($i) => (float) $i->amount), 2
        ));
    }

    protected function optionalTotal(): Attribute
    {
        return Attribute::get(fn () => round(
            $this->items->where('is_optional', true)->sum(fn ($i) => (float) $i->amount), 2
        ));
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeeStructureItem::class)->orderBy('is_optional')->orderBy('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
<?php

namespace App\Models;

use App\Support\Cbc;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Subject extends Model
{
    protected $fillable = [
        'name', 'code', 'level', 'pathway', 'is_core', 'lessons_per_week', 'description',
    ];

    protected function casts(): array
    {
        return [
            'is_core' => 'boolean',
        ];
    }

    protected function levelLabel(): Attribute
    {
        return Attribute::get(fn () => Cbc::LEVELS[$this->level] ?? $this->level);
    }

    protected function levelShort(): Attribute
    {
        return Attribute::get(fn () => Cbc::SHORT_LEVELS[$this->level] ?? $this->level);
    }

    protected function pathwayLabel(): Attribute
    {
        return Attribute::get(fn () => $this->pathway
            ? (Cbc::PATHWAYS[$this->pathway] ?? $this->pathway)
            : null);
    }

    public function strands(): HasMany
    {
        return $this->hasMany(Strand::class)->orderBy('sort_order')->orderBy('id');
    }

    public function subStrands(): HasManyThrough
    {
        return $this->hasManyThrough(SubStrand::class, Strand::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TeacherAssignment::class);
    }
}
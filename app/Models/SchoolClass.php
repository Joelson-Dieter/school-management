<?php

namespace App\Models;

use App\Support\Cbc;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class SchoolClass extends Model
{
    protected $fillable = ['name'];

    /**
     * CBC level, worked out from the class name (PP1, Grade 4, Grade 7 Blue...).
     */
    protected function level(): Attribute
    {
        return Attribute::get(fn () => Cbc::levelFromGradeName($this->name));
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(Student::class, Section::class);
    }
}
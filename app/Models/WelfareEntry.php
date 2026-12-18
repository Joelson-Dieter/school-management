<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Case notes are never edited or deleted. A correction is a new note. */
class WelfareEntry extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['body' => 'encrypted', 'occurred_on' => 'date', 'created_at' => 'datetime'];
    }

    public function typeLabel(): string { return config('welfare.entry_types.' . $this->type, ucfirst($this->type)); }

    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
    public function case(): BelongsTo { return $this->belongsTo(WelfareCase::class, 'case_id'); }
    public function files(): HasMany { return $this->hasMany(WelfareFile::class, 'entry_id'); }
}
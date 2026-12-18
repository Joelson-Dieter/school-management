<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WelfareCase extends Model
{
    public const LEVELS = [
        'standard'     => ['Standard', 'sm-badge-suspended'],
        'restricted'   => ['Restricted', 'sm-badge-transferred'],
        'safeguarding' => ['Safeguarding', 'sm-badge-active'],
    ];

    public const STATUSES = [
        'open'       => ['Open', 'sm-badge-active'],
        'monitoring' => ['Monitoring', 'sm-badge-transferred'],
        'closed'     => ['Closed', 'sm-badge-graduated'],
    ];

    public const PRIORITIES = [
        'low'      => ['Low', 'sm-badge-suspended'],
        'medium'   => ['Medium', 'sm-badge-transferred'],
        'high'     => ['High', 'sm-badge-active'],
        'critical' => ['Critical', 'sm-badge-active'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'summary' => 'encrypted', 'teacher_guidance' => 'encrypted', 'outcome_note' => 'encrypted',
            'opened_on' => 'date', 'review_on' => 'date', 'closed_on' => 'date', 'guidance_until' => 'date',
        ];
    }

    public function levelMeta(): array { return self::LEVELS[$this->level] ?? [ucfirst($this->level), 'sm-badge-suspended']; }
    public function statusMeta(): array { return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended']; }
    public function priorityMeta(): array { return self::PRIORITIES[$this->priority] ?? [ucfirst($this->priority), 'sm-badge-suspended']; }
    public function categoryLabel(): string { return config('welfare.categories.' . $this->category, ucfirst($this->category)); }
    public function isOpen(): bool { return $this->status !== 'closed'; }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function closer(): BelongsTo { return $this->belongsTo(User::class, 'closed_by'); }
    public function concern(): BelongsTo { return $this->belongsTo(WelfareConcern::class, 'concern_id'); }
    public function team(): BelongsToMany { return $this->belongsToMany(User::class, 'welfare_case_team', 'case_id', 'user_id')->withTimestamps(); }
    public function entries(): HasMany { return $this->hasMany(WelfareEntry::class, 'case_id'); }
    public function actions(): HasMany { return $this->hasMany(WelfareAction::class, 'case_id'); }
    public function referrals(): HasMany { return $this->hasMany(WelfareReferral::class, 'case_id'); }
    public function files(): HasMany { return $this->hasMany(WelfareFile::class, 'case_id'); }
}
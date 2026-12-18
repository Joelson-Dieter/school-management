<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelfareConcern extends Model
{
    public const STATUSES = [
        'new'         => ['New', 'sm-badge-active'],
        'reviewing'   => ['Being reviewed', 'sm-badge-transferred'],
        'case_opened' => ['Case opened', 'sm-badge-graduated'],
        'closed'      => ['Closed', 'sm-badge-suspended'],
    ];

    public const URGENCY = ['routine' => 'Routine', 'soon' => 'Soon', 'urgent' => 'Urgent'];

    public const CLOSE_REASONS = [
        'advice_given'   => 'Advice given to the teacher',
        'teacher_handles' => 'The teacher will continue to support the learner',
        'no_action'      => 'No further action needed',
        'duplicate'      => 'Already being dealt with',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['description' => 'encrypted', 'observed_on' => 'date', 'triaged_at' => 'datetime', 'immediate_danger' => 'boolean', 'self_referral' => 'boolean'];
    }

    public function statusMeta(): array { return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended']; }
    public function categoryLabel(): string { return config('welfare.categories.' . $this->category, ucfirst($this->category)); }

    /** Safeguarding or immediate danger: seen only by the headteacher and the safeguarding lead */
    public function isVerySensitive(): bool { return $this->immediate_danger || $this->category === 'safeguarding'; }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function raiser(): BelongsTo { return $this->belongsTo(User::class, 'raised_by'); }
    public function triager(): BelongsTo { return $this->belongsTo(User::class, 'triaged_by'); }
    public function case(): BelongsTo { return $this->belongsTo(WelfareCase::class, 'case_id'); }
}
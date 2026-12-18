<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEntry extends Model
{
    /** What the person picks: [label, category, effect] */
    public const PRESETS = [
        'event'     => ['Event', 'event', 'none'],
        'sports'    => ['Sports or games', 'sports', 'none'],
        'exam'      => ['Exam or assessment', 'exam', 'none'],
        'meeting'   => ['Meeting (parents or staff)', 'meeting', 'none'],
        'trip'      => ['School trip', 'trip', 'none'],
        'holiday'   => ['Holiday or break (no school)', 'holiday', 'closed'],
        'closure'   => ['Closure, unplanned (no school)', 'closure', 'closed'],
        'training'  => ['Staff day (learners stay home)', 'training', 'staff_only'],
        'half_day'  => ['Half day (early dismissal)', 'half_day', 'half_day'],
        'extra_day' => ['Extra school day (make-up or Saturday)', 'extra_day', 'open'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function categoryLabel(): string { return config('calendar.categories.' . $this->category . '.0', ucfirst($this->category)); }
    public function colour(): string { return config('calendar.categories.' . $this->category . '.1', '#2f6f9f'); }
    public function isMultiDay(): bool { return ! $this->starts_on->isSameDay($this->ends_on); }
    public function changesDay(): bool { return $this->effect !== 'none'; }

    public function whenLabel(): string
    {
        $d = $this->isMultiDay() ? $this->starts_on->format('D j M') . ' to ' . $this->ends_on->format('D j M Y') : $this->starts_on->format('D j M Y');

        return $d . ($this->start_time ? ', ' . $this->start_time . ($this->end_time ? ' to ' . $this->end_time : '') : '');
    }

    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
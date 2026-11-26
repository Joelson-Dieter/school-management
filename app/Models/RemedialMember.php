<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RemedialMember extends Model
{
    public const STATUSES = [
        'supported'  => ['In support', 'sm-badge-transferred'],
        'improved'   => ['Improved', 'sm-badge-graduated'],
        'same'       => ['No change', 'sm-badge-suspended'],
        'needs_more' => ['Needs more help', 'sm-badge-active'],
        'dropped'    => ['Left the group', 'sm-badge-suspended'],
    ];

    public const PRIORITIES = [
        'high'   => ['High', 'sm-badge-active'],
        'medium' => ['Medium', 'sm-badge-transferred'],
        'low'    => ['Low', 'sm-badge-suspended'],
    ];

    protected $guarded = ['id'];

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function priorityMeta(): array
    {
        return self::PRIORITIES[$this->priority] ?? self::PRIORITIES['medium'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(RemedialGroup::class, 'remedial_group_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
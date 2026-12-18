<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackupRun extends Model
{
    public const STATUSES = [
        'running' => ['Running', 'sm-badge-transferred'],
        'success' => ['Successful', 'sm-badge-graduated'],
        'partial' => ['Partly successful', 'sm-badge-transferred'],
        'failed'  => ['Failed', 'sm-badge-active'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'started_at'   => 'datetime',
            'finished_at'  => 'datetime',
            'db_encrypted' => 'boolean',
            'verified'     => 'boolean',
            'db_bytes'     => 'integer',
            'files_bytes'  => 'integer',
        ];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function isOk(): bool
    {
        return in_array($this->status, ['success', 'partial'], true);
    }
}
<?php

namespace App\Models;

use App\Enums\BackupOperation;
use App\Enums\BackupScope;
use App\Enums\BackupStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class BackupRun extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $guarded = [];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'operation' => BackupOperation::class,
            'scope' => BackupScope::class,
            'status' => BackupStatus::class,
            'file_size_bytes' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}

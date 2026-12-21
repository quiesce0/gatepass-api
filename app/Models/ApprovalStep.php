<?php

namespace App\Models;

use App\Enums\ApprovalStage;
use App\Enums\ApprovalStatus;
use Database\Factories\ApprovalStepFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'permit_id',
    'step_no',
    'stage',
    'status',
    'decided_by',
    'decided_at',
    'note',
    'is_override',
])]
class ApprovalStep extends Model
{
    /** @use HasFactory<ApprovalStepFactory> */
    use HasFactory;

    use HasUuids;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'step_no' => 'integer',
            'stage' => ApprovalStage::class,
            'status' => ApprovalStatus::class,
            'decided_at' => 'datetime',
            'is_override' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Employee, ApprovalStep> */
    public function approvers(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'approval_step_approvers', 'step_id', 'employee_id')
            ->withTrashed();
    }

    /** @return BelongsTo<Permit, ApprovalStep> */
    public function permit(): BelongsTo
    {
        return $this->belongsTo(Permit::class);
    }

    /** @return BelongsTo<User, ApprovalStep> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by')
            ->withTrashed();
    }

    /** @return HasMany<ApprovalToken, ApprovalStep> */
    public function tokens(): HasMany
    {
        return $this->hasMany(ApprovalToken::class, 'step_id');
    }
}

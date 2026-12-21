<?php

namespace App\Models;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use Database\Factories\PermitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'permit_no',
    'permit_type',
    'requester_id',
    'department_id',
    'created_by',
    'purpose',
    'planned_out_at',
    'planned_return_at',
    'status',
    'verify_token',
])]
class Permit extends Model
{
    /** @use HasFactory<PermitFactory> */
    use HasFactory;

    use HasUuids;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'permit_type' => PermitType::class,
            'status' => PermitStatus::class,
            'planned_out_at' => 'datetime',
            'planned_return_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Employee, Permit> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'requester_id')
            ->withTrashed();
    }

    /** @return BelongsTo<Department, Permit> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)
            ->withTrashed();
    }

    /** @return BelongsTo<User, Permit> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')
            ->withTrashed();
    }

    /** @return HasOne<GoodsPermit, Permit> */
    public function goodsPermit(): HasOne
    {
        return $this->hasOne(GoodsPermit::class);
    }

    /** @return HasOne<EmployeePermit, Permit> */
    public function employeePermit(): HasOne
    {
        return $this->hasOne(EmployeePermit::class);
    }

    /** @return HasMany<GoodsItem, Permit> */
    public function items(): HasMany
    {
        return $this->hasMany(GoodsItem::class);
    }

    /** @return HasMany<PermitAttachment, Permit> */
    public function attachments(): HasMany
    {
        return $this->hasMany(PermitAttachment::class);
    }

    /** @return HasMany<ApprovalStep, Permit> */
    public function approvalSteps(): HasMany
    {
        return $this->hasMany(ApprovalStep::class);
    }

    /** @return HasMany<GateLog, Permit> */
    public function gateLogs(): HasMany
    {
        return $this->hasMany(GateLog::class);
    }
}

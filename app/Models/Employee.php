<?php

namespace App\Models;

use App\Enums\EmployeeLevel;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'employee_number',
    'full_name',
    'department_id',
    'level',
    'self_approve',
    'is_active',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    use HasUuids;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'level' => EmployeeLevel::class,
            'self_approve' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Department, Employee> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return HasOne<User, Employee> */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /** @return BelongsToMany<Employee, Employee> */
    public function approvers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'employee_approvers', 'employee_id', 'approver_id');
    }

    /** @return BelongsToMany<Employee, Employee> */
    public function subordinates(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'employee_approvers', 'approver_id', 'employee_id');
    }

    /** @return BelongsToMany<Employee, Employee> */
    public function activeSubordinates(): BelongsToMany
    {
        return $this->subordinates()->where('employees.is_active', true);
    }
}

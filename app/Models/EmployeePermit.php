<?php

namespace App\Models;

use App\Enums\ExitCategory;
use App\Enums\ExitType;
use App\Enums\PermitType;
use Database\Factories\EmployeePermitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'permit_id',
    'permit_type',
    'exit_type',
    'category',
])]
class EmployeePermit extends Model
{
    /** @use HasFactory<EmployeePermitFactory> */
    use HasFactory;

    protected $primaryKey = 'permit_id';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'permit_type' => PermitType::class,
            'exit_type' => ExitType::class,
            'category' => ExitCategory::class,
        ];
    }

    /** @return BelongsTo<Permit, EmployeePermit> */
    public function permit(): BelongsTo
    {
        return $this->belongsTo(Permit::class);
    }

    /** @return BelongsToMany<Employee, EmployeePermit> */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'permit_participants', 'permit_id', 'employee_id');
    }
}

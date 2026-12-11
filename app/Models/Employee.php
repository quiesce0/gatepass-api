<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = ["nik", "full_name", "department_id", "level", "is_active"];

    protected $casts = ["is_active" => "boolean"];

    /** @return HasOne<User, Employee> */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }
}

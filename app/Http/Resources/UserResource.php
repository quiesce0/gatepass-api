<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id" => $this->id,
            "full_name" => $this->full_name,
            "email" => $this->email,
            "role" => $this->whenLoaded("role", fn() => $this->role->only(["code", "name"])),
            "department" => $this->whenLoaded(
                "department",
                fn() => $this->department?->only(["name"]),
            ),
            "is_active" => $this->is_active,
            "last_login_at" => $this->last_login_at,
        ];
    }
}

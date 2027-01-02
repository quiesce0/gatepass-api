<?php

namespace App\Http\Resources;

use App\Models\LoginAttempt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LoginAttempt */
class LoginAttemptResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user_name' => $this->whenLoaded('user', fn () => $this->user?->employee?->full_name),
            'identifier' => $this->identifier,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'is_success' => $this->is_success,
            'failure_reason' => $this->failure_reason,
            'attempted_at' => $this->attempted_at,
        ];
    }
}

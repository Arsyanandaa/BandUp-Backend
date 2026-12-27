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
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'mascot' => $this->mascot,
            'target_band' => $this->target_band,
            'daily_minutes' => $this->daily_minutes,
            'avatar_url' => $this->avatar_url,
            'banner_url' => $this->banner_url,
            'xp' => $this->xp,
            'streak' => $this->streak,
            'last_active_date' => $this->last_active_date?->toDateString(),
        ];
    }
}

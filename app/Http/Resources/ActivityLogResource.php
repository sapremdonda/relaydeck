<?php

namespace App\Http\Resources;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ActivityLog
 */
class ActivityLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event' => $this->event->value,
            'actor_type' => $this->actor_type->value,
            'user' => $this->user?->only(['id', 'name']),
            'description' => $this->description,
            'properties' => $this->properties ?? (object) [],
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}

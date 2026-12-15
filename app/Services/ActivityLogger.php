<?php

namespace App\Services;

use App\Enums\ActivityEvent;
use App\Enums\ActorType;
use App\Models\ActivityLog;
use App\Models\ChecklistItem;
use App\Models\Client;
use App\Models\User;

/**
 * Writes append-only audit entries for a client card.
 */
class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(
        Client $client,
        ActivityEvent $event,
        string $description,
        ?User $user = null,
        ?ActorType $actorType = null,
        ?ChecklistItem $item = null,
        array $properties = [],
    ): ActivityLog {
        return ActivityLog::create([
            'workspace_id' => $client->workspace_id,
            'client_id' => $client->id,
            'checklist_item_id' => $item?->id,
            'actor_type' => ($actorType ?? ($user ? ActorType::User : ActorType::System))->value,
            'user_id' => $user?->id,
            'event' => $event->value,
            'description' => $description,
            'properties' => $properties ?: null,
        ]);
    }
}

<?php

namespace App\Listeners;

use App\Enums\ActivityEvent;
use App\Enums\ActorType;
use App\Enums\ClientStage;
use App\Events\ClientStageChanged;
use App\Notifications\ClientReadyForReview;
use App\Services\ActivityLogger;

class NotifyOwnerOfReadyForReview
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function handle(ClientStageChanged $event): void
    {
        if ($event->to !== ClientStage::UnderReview) {
            return;
        }

        $owner = $event->client->workspace?->owner;

        // No one to tell, or the owner made the move themselves.
        if (! $owner || $event->actor?->is($owner)) {
            return;
        }

        $owner->notify(new ClientReadyForReview($event->client, automatic: $event->actorType === ActorType::System));

        $this->activity->log(
            $event->client,
            ActivityEvent::ReviewRequested,
            sprintf('%s was notified that the documents are ready for review.', $owner->name),
            properties: ['notified_user_id' => $owner->id],
        );
    }
}

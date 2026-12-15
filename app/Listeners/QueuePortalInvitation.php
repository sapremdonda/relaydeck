<?php

namespace App\Listeners;

use App\Enums\ClientStage;
use App\Events\ClientStageChanged;
use App\Jobs\SendPortalInvitation;

class QueuePortalInvitation
{
    public function handle(ClientStageChanged $event): void
    {
        if ($event->to !== ClientStage::Invited) {
            return;
        }

        SendPortalInvitation::dispatch($event->client->id, resend: $event->from !== null);
    }
}

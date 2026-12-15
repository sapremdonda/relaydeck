<?php

namespace App\Listeners;

use App\Enums\ChecklistItemStatus;
use App\Events\ChecklistItemReviewed;
use App\Mail\DocumentRejectedMail;
use Illuminate\Support\Facades\Mail;

class NotifyClientOfRejectedDocument
{
    public function handle(ChecklistItemReviewed $event): void
    {
        if ($event->item->status !== ChecklistItemStatus::Rejected) {
            return;
        }

        $client = $event->item->client;

        Mail::to($client->email, $client->name)->queue(new DocumentRejectedMail($client, $event->item));
    }
}

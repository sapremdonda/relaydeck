<?php

namespace App\Jobs;

use App\Enums\ActivityEvent;
use App\Mail\DocumentReminderMail;
use App\Models\Client;
use App\Services\ActivityLogger;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Nudges a client whose card has been stuck in `docs_pending`.
 *
 * Unique per client so a re-run of the scheduler cannot double-queue, and
 * the eligibility check is repeated when the job runs because the client
 * may have finished uploading in the meantime.
 */
class SendDocumentReminder implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 43200;

    public function __construct(public readonly int $clientId) {}

    public function uniqueId(): string
    {
        return (string) $this->clientId;
    }

    public function handle(ActivityLogger $activity): void
    {
        $client = Client::query()->dueForReminder()->with('workspace')->find($this->clientId);

        if (! $client) {
            return;
        }

        $missing = $client->missingRequiredItems();

        if ($missing->isEmpty()) {
            return;
        }

        Mail::to($client->email, $client->name)->send(new DocumentReminderMail($client, $missing));

        $client->forceFill(['last_reminder_sent_at' => now()])->saveQuietly();

        $activity->log(
            $client,
            ActivityEvent::ReminderSent,
            sprintf('Reminder sent to %s for %d outstanding %s.', $client->email, $missing->count(), $missing->count() === 1 ? 'document' : 'documents'),
            properties: ['email' => $client->email, 'outstanding' => $missing->pluck('title')->all()],
        );
    }
}

<?php

namespace App\Jobs;

use App\Enums\ActivityEvent;
use App\Mail\PortalInvitationMail;
use App\Models\Client;
use App\Services\ActivityLogger;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * E-mails the client their magic portal link.
 *
 * Queued when a card enters `invited` (new card or moved back), or when a
 * team member re-sends the link from the card drawer.
 */
class SendPortalInvitation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(
        public readonly int $clientId,
        public readonly bool $resend = false,
    ) {}

    public function handle(ActivityLogger $activity): void
    {
        $client = Client::query()->with('workspace')->find($this->clientId);

        // The card may have been deleted or completed before the job ran.
        if (! $client || ! $client->stage->acceptsUploads()) {
            return;
        }

        Mail::to($client->email, $client->name)->send(new PortalInvitationMail($client, $this->resend));

        $activity->log(
            $client,
            ActivityEvent::PortalLinkSent,
            sprintf('Portal link %s to %s.', $this->resend ? 're-sent' : 'sent', $client->email),
            properties: ['email' => $client->email, 'resend' => $this->resend],
        );
    }
}

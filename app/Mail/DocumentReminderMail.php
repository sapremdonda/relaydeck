<?php

namespace App\Mail;

use App\Models\ChecklistItem;
use App\Models\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class DocumentReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, ChecklistItem>  $outstanding
     */
    public function __construct(public Client $client, public Collection $outstanding) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->client->workspace->senderAddress(),
            replyTo: $this->client->workspace->replyToAddresses(),
            subject: sprintf('Reminder: %d %s still needed by %s', $this->outstanding->count(), $this->outstanding->count() === 1 ? 'document' : 'documents', $this->client->workspace->name),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.document-reminder',
            with: [
                'workspaceName' => $this->client->workspace->name,
                'portalUrl' => $this->client->portalUrl(),
            ],
        );
    }
}

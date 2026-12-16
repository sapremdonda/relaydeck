<?php

namespace App\Mail;

use App\Models\ChecklistItem;
use App\Models\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DocumentRejectedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Client $client, public ChecklistItem $item) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->client->workspace->senderAddress(),
            replyTo: $this->client->workspace->replyToAddresses(),
            subject: sprintf('Action needed: please re-upload "%s"', $this->item->title),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.document-rejected',
            with: [
                'workspaceName' => $this->client->workspace->name,
                'portalUrl' => $this->client->portalUrl(),
            ],
        );
    }
}

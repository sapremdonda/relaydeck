<?php

namespace App\Mail;

use App\Models\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PortalInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Client $client, public bool $resend = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->client->workspace->senderAddress(),
            replyTo: $this->client->workspace->replyToAddresses(),
            subject: sprintf('%s: please upload your onboarding documents', $this->client->workspace->name),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.portal-invitation',
            with: [
                'workspaceName' => $this->client->workspace->name,
                'portalUrl' => $this->client->portalUrl(),
                'expiresAt' => $this->client->portal_token_expires_at,
                'items' => $this->client->checklistItems()->get(),
            ],
        );
    }
}

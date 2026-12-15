<?php

namespace App\Notifications;

use App\Models\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClientReadyForReview extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Client $client, public bool $automatic = true) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $label = $this->client->company_name ?: $this->client->name;

        return (new MailMessage)
            ->subject(sprintf('%s is ready for review', $label))
            ->greeting('Documents ready for review')
            ->line($this->automatic
                ? sprintf('%s has uploaded every required document. The card moved to Under Review automatically.', $label)
                : sprintf('%s was moved to Under Review.', $label))
            ->action('Review documents', route('board.index', ['client' => $this->client->id]))
            ->line('Approve or reject each file from the card drawer on the board.');
    }
}

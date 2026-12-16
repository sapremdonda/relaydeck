<?php

namespace App\Notifications;

use App\Models\Workspace;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Billing e-mails to the workspace owner.
 */
class BillingAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public const TRIAL_ENDING = 'trial_ending';

    public const PAYMENT_FAILED = 'payment_failed';

    public const HALTED = 'halted';

    public const RECOVERED = 'recovered';

    public function __construct(public string $kind, public Workspace $workspace) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $plan = config('relaydeck.billing.plan');
        $price = Money::format($plan['amount'], $plan['currency']);
        $mail = (new MailMessage)->greeting("Hi {$notifiable->name},");

        return match ($this->kind) {
            self::TRIAL_ENDING => $mail
                ->subject(sprintf('Your RelayDeck trial ends in %d %s', $this->workspace->trialDaysLeft(), $this->workspace->trialDaysLeft() === 1 ? 'day' : 'days'))
                ->line(sprintf('The free trial for %s ends on %s.', $this->workspace->name, $this->workspace->trial_ends_at->toFormattedDayDateString()))
                ->line(sprintf('Subscribe for %s a month to keep moving clients through the board. Your clients and their documents stay safe either way.', $price))
                ->action('Choose a plan', route('billing.show'))
                ->line('If you subscribe now, you will not be charged until the trial is over.'),
            self::PAYMENT_FAILED => $mail
                ->subject('Your RelayDeck payment did not go through')
                ->line(sprintf('We could not charge the subscription for %s. Razorpay will retry automatically over the next few days.', $this->workspace->name))
                ->line('Please make sure your card, UPI mandate or bank account can be charged.')
                ->action('Open billing', route('billing.show')),
            self::HALTED => $mail
                ->subject('Your RelayDeck subscription is paused')
                ->line(sprintf('Every retry of the payment for %s failed, so the board is now read-only.', $this->workspace->name))
                ->line('Your clients can still upload documents. Subscribe again to pick up where you left off.')
                ->action('Restart subscription', route('billing.show')),
            default => $mail
                ->subject('Your RelayDeck payment went through')
                ->line(sprintf('Thanks, the subscription for %s is active again.', $this->workspace->name))
                ->action('Open the board', route('board.index')),
        };
    }
}

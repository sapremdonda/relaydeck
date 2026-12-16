<?php

namespace App\Enums;

/**
 * Razorpay subscription states.
 *
 * @see https://razorpay.com/docs/payments/subscriptions/states/
 */
enum SubscriptionStatus: string
{
    case Created = 'created';
    case Authenticated = 'authenticated';
    case Active = 'active';
    case Pending = 'pending';
    case Halted = 'halted';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
    case Expired = 'expired';

    /**
     * The customer has an agreed mandate and is (or will be) billed.
     * `pending` means a charge failed and Razorpay is retrying, so access
     * continues while the retries run.
     */
    public function grantsAccess(): bool
    {
        return in_array($this, [self::Authenticated, self::Active, self::Pending], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Cancelled, self::Completed, self::Expired], true);
    }
}

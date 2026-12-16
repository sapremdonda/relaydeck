<?php

namespace App\Services\Billing;

use App\Enums\SubscriptionStatus;
use App\Exceptions\BillingException;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\BillingAlert;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Workspace subscriptions on Razorpay.
 *
 * Flow:
 *  1. startCheckout() creates a Razorpay subscription (starting when the trial
 *     ends, so nobody pays for trial days) and returns Checkout options.
 *  2. The browser opens Razorpay Checkout; on success it posts the signed
 *     response to confirmCheckout(), which verifies the HMAC and syncs state.
 *  3. Razorpay webhooks (handleWebhook) keep status, billing periods and the
 *     payment history up to date from then on.
 */
class BillingService
{
    public function __construct(private readonly RazorpayClient $razorpay) {}

    /**
     * @return array<string, mixed> Options for Razorpay Checkout.
     */
    public function startCheckout(Workspace $workspace, User $owner): array
    {
        $this->assertConfigured();

        $current = $workspace->currentSubscription();

        if ($current?->status->grantsAccess() && ! $current->cancel_at_period_end) {
            throw new BillingException('This workspace already has an active subscription.');
        }

        // Re-use a checkout the owner opened recently but did not finish.
        $subscription = $workspace->subscriptions()
            ->where('status', SubscriptionStatus::Created->value)
            ->where('created_at', '>=', now()->subHours(12))
            ->latest('id')
            ->first();

        if (! $subscription) {
            $payload = [
                'plan_id' => config('relaydeck.razorpay.plan_id'),
                'total_count' => 120,
                'quantity' => 1,
                'customer_notify' => 1,
                'notes' => ['workspace_id' => (string) $workspace->id, 'workspace' => $workspace->name],
            ];

            // Subscribing during the trial: the first charge happens when it ends.
            // Razorpay needs start_at comfortably in the future.
            if ($workspace->onTrial() && $workspace->trial_ends_at->gt(now()->addMinutes(10))) {
                $payload['start_at'] = $workspace->trial_ends_at->getTimestamp();
            }

            $remote = $this->razorpay->createSubscription($payload);

            $subscription = $workspace->subscriptions()->create([
                'razorpay_subscription_id' => $remote['id'],
                'razorpay_plan_id' => $remote['plan_id'] ?? config('relaydeck.razorpay.plan_id'),
                'status' => SubscriptionStatus::Created,
            ]);
        }

        $plan = config('relaydeck.billing.plan');

        return [
            'key' => $this->razorpay->keyId(),
            'subscription_id' => $subscription->razorpay_subscription_id,
            'name' => $plan['name'],
            'description' => sprintf('%s subscription for %s', ucfirst($plan['interval']), $workspace->name),
            'prefill' => ['name' => $owner->name, 'email' => $owner->email],
            'notes' => ['workspace_id' => (string) $workspace->id],
            'starts_after_trial' => $workspace->onTrial(),
        ];
    }

    /**
     * Verify the signed Checkout response and record the subscription.
     */
    public function confirmCheckout(Workspace $workspace, string $paymentId, string $subscriptionId, string $signature): Subscription
    {
        if (! $this->razorpay->verifyCheckoutSignature($paymentId, $subscriptionId, $signature)) {
            throw new BillingException('We could not verify that payment. If you were charged, contact us and we will sort it out.');
        }

        $subscription = $workspace->subscriptions()->where('razorpay_subscription_id', $subscriptionId)->first();

        if (! $subscription) {
            throw new BillingException('That subscription does not belong to this workspace.');
        }

        try {
            $this->sync($subscription, $this->razorpay->fetchSubscription($subscriptionId));
        } catch (Throwable $e) {
            // The signature already proves the payment; the webhook will fill in the details.
            report($e);
        }

        // Checkout succeeded, so the mandate is at least authenticated even if
        // Razorpay's API has not caught up yet.
        if ($subscription->status === SubscriptionStatus::Created) {
            $subscription->update(['status' => SubscriptionStatus::Authenticated]);
        }

        return $subscription;
    }

    /**
     * Cancel at the end of the paid period. A subscription that has not been
     * charged yet (still in the trial) is cancelled straight away.
     */
    public function cancel(Workspace $workspace): Subscription
    {
        $subscription = $workspace->currentSubscription();

        if (! $subscription || ! $subscription->status->grantsAccess()) {
            throw new BillingException('There is no active subscription to cancel.');
        }

        $immediately = $subscription->status === SubscriptionStatus::Authenticated;
        $remote = $this->razorpay->cancelSubscription($subscription->razorpay_subscription_id, atCycleEnd: ! $immediately);

        $this->sync($subscription, $remote);
        $subscription->update(['cancel_at_period_end' => ! $immediately]);

        return $subscription;
    }

    /**
     * Apply a Razorpay webhook event. Returns false for events RelayDeck ignores.
     *
     * @param  array<string, mixed>  $event
     */
    public function handleWebhook(array $event): bool
    {
        $type = $event['event'] ?? '';
        $entity = $event['payload']['subscription']['entity'] ?? null;

        if (! str_starts_with($type, 'subscription.') || ! $entity) {
            return false;
        }

        $subscription = Subscription::query()->where('razorpay_subscription_id', $entity['id'])->first();

        if (! $subscription) {
            return false;
        }

        DB::transaction(function () use ($subscription, $entity, $event, $type) {
            $previous = $subscription->status;
            $this->sync($subscription, $entity);

            if ($type === 'subscription.charged' && isset($event['payload']['payment']['entity'])) {
                $this->recordPayment($subscription, $event['payload']['payment']['entity']);
            }

            $owner = $subscription->workspace->owner;

            if ($owner && $previous !== $subscription->status) {
                match ($subscription->status) {
                    SubscriptionStatus::Active => $previous === SubscriptionStatus::Pending
                        ? $owner->notify(new BillingAlert(BillingAlert::RECOVERED, $subscription->workspace))
                        : null,
                    SubscriptionStatus::Pending => $owner->notify(new BillingAlert(BillingAlert::PAYMENT_FAILED, $subscription->workspace)),
                    SubscriptionStatus::Halted => $owner->notify(new BillingAlert(BillingAlert::HALTED, $subscription->workspace)),
                    default => null,
                };
            }
        });

        return true;
    }

    /**
     * Copy Razorpay's view of a subscription onto our record.
     *
     * @param  array<string, mixed>  $remote
     */
    public function sync(Subscription $subscription, array $remote): Subscription
    {
        $status = SubscriptionStatus::tryFrom($remote['status'] ?? '') ?? $subscription->status;

        $subscription->fill([
            'status' => $status,
            'current_period_start' => $this->timestamp($remote['current_start'] ?? null) ?? $subscription->current_period_start,
            'current_period_end' => $this->timestamp($remote['current_end'] ?? null) ?? $subscription->current_period_end,
            'charge_at' => $this->timestamp($remote['charge_at'] ?? null),
            'ended_at' => $this->timestamp($remote['ended_at'] ?? null) ?? $subscription->ended_at,
        ]);

        if ($status->isTerminal() && $status !== SubscriptionStatus::Cancelled) {
            $subscription->cancel_at_period_end = false;
        }

        $subscription->save();

        return $subscription;
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function recordPayment(Subscription $subscription, array $payment): void
    {
        Payment::query()->updateOrCreate(
            ['razorpay_payment_id' => $payment['id']],
            [
                'workspace_id' => $subscription->workspace_id,
                'subscription_id' => $subscription->id,
                'razorpay_invoice_id' => $payment['invoice_id'] ?? null,
                'amount' => (int) ($payment['amount'] ?? 0),
                'currency' => strtoupper($payment['currency'] ?? config('relaydeck.billing.plan.currency')),
                'status' => $payment['status'] ?? 'captured',
                'method' => $payment['method'] ?? null,
                'paid_at' => $this->timestamp($payment['created_at'] ?? null) ?? now(),
            ],
        );
    }

    private function timestamp(mixed $value): ?Carbon
    {
        return is_numeric($value) && (int) $value > 0 ? Carbon::createFromTimestamp((int) $value) : null;
    }

    private function assertConfigured(): void
    {
        if (! config('relaydeck.billing.enabled')) {
            throw new BillingException('Billing is turned off on this installation.');
        }

        if (! $this->razorpay->isConfigured()) {
            throw new BillingException('Payments are not set up yet. Add the Razorpay keys and plan id to .env.');
        }
    }
}

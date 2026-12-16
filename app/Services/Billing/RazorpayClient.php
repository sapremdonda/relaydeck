<?php

namespace App\Services\Billing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal Razorpay REST client for the subscription endpoints RelayDeck uses.
 */
class RazorpayClient
{
    public function isConfigured(): bool
    {
        return filled(config('relaydeck.razorpay.key_id'))
            && filled(config('relaydeck.razorpay.key_secret'))
            && filled(config('relaydeck.razorpay.plan_id'));
    }

    public function keyId(): ?string
    {
        return config('relaydeck.razorpay.key_id');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createPlan(array $payload): array
    {
        return $this->post('plans', $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createSubscription(array $payload): array
    {
        return $this->post('subscriptions', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchSubscription(string $id): array
    {
        return $this->request(retry: true)->get("subscriptions/{$id}")->throw()->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function cancelSubscription(string $id, bool $atCycleEnd = true): array
    {
        return $this->post("subscriptions/{$id}/cancel", ['cancel_at_cycle_end' => $atCycleEnd ? 1 : 0]);
    }

    /**
     * Checkout returns razorpay_signature = HMAC-SHA256(payment_id|subscription_id, key_secret).
     */
    public function verifyCheckoutSignature(string $paymentId, string $subscriptionId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $paymentId.'|'.$subscriptionId, (string) config('relaydeck.razorpay.key_secret'));

        return hash_equals($expected, $signature);
    }

    /**
     * Webhooks carry X-Razorpay-Signature = HMAC-SHA256(raw body, webhook secret).
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $secret = (string) config('relaydeck.razorpay.webhook_secret');

        if ($secret === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function post(string $path, array $payload): array
    {
        return $this->request()->post($path, $payload)->throw()->json();
    }

    /**
     * Only idempotent reads are retried; a retried POST could create a
     * second subscription.
     */
    private function request(bool $retry = false): PendingRequest
    {
        if (! filled(config('relaydeck.razorpay.key_id')) || ! filled(config('relaydeck.razorpay.key_secret'))) {
            throw new RuntimeException('Razorpay is not configured. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET.');
        }

        $request = Http::baseUrl(config('relaydeck.razorpay.base_url'))
            ->withBasicAuth(config('relaydeck.razorpay.key_id'), config('relaydeck.razorpay.key_secret'))
            ->acceptJson()
            ->asJson()
            ->timeout(20);

        return $retry
            ? $request->retry(2, 500, fn ($e) => $e instanceof ConnectionException, throw: false)
            : $request;
    }
}

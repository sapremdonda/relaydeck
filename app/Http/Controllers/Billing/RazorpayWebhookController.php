<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Services\Billing\BillingService;
use App\Services\Billing\RazorpayClient;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Receives Razorpay webhooks. Configure it in the Razorpay dashboard as
 * https://your-domain/webhooks/razorpay with the subscription.* events.
 */
class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, RazorpayClient $razorpay, BillingService $billing): JsonResponse
    {
        $payload = $request->getContent();

        if (! $razorpay->verifyWebhookSignature($payload, (string) $request->header('X-Razorpay-Signature'))) {
            Log::warning('Rejected Razorpay webhook with an invalid signature.', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $event = json_decode($payload, true);

        if (! is_array($event)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: hash('sha256', $payload));

        try {
            DB::transaction(function () use ($eventId, $event, $billing) {
                DB::table('webhook_events')->insert([
                    'provider' => 'razorpay',
                    'event_id' => $eventId,
                    'type' => substr((string) ($event['event'] ?? 'unknown'), 0, 60),
                    'processed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $billing->handleWebhook($event);
            });
        } catch (UniqueConstraintViolationException) {
            // Already processed: Razorpay retried a delivery we handled.
            return response()->json(['status' => 'duplicate']);
        }

        return response()->json(['status' => 'ok']);
    }
}

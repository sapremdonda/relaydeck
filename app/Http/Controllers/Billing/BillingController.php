<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Billing\BillingService;
use App\Services\Billing\RazorpayClient;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly RazorpayClient $razorpay,
    ) {}

    public function show(Request $request): Response
    {
        $user = $request->user();
        $workspace = $user->workspace;
        $subscription = $workspace->currentSubscription();
        $plan = config('relaydeck.billing.plan');

        return Inertia::render('Billing/Show', [
            'enabled' => (bool) config('relaydeck.billing.enabled'),
            'configured' => $this->razorpay->isConfigured(),
            'plan' => [
                'name' => $plan['name'],
                'price' => Money::format($plan['amount'], $plan['currency']),
                'interval' => $plan['interval'],
                'trial_days' => config('relaydeck.billing.trial_days'),
            ],
            'workspace' => [
                'name' => $workspace->name,
                'on_trial' => $workspace->onTrial(),
                'trial_ends_at' => $workspace->trial_ends_at?->toIso8601String(),
                'trial_days_left' => $workspace->trialDaysLeft(),
                'has_access' => $workspace->hasAccess(),
            ],
            'subscription' => $subscription ? [
                'status' => $subscription->status->value,
                'grants_access' => $subscription->grantsAccess(),
                'current_period_end' => $subscription->current_period_end?->toIso8601String(),
                'charge_at' => $subscription->charge_at?->toIso8601String(),
                'cancel_at_period_end' => $subscription->cancel_at_period_end,
            ] : null,
            'payments' => $workspace->payments()->latest('paid_at')->limit(24)->get()
                ->map(fn (Payment $payment) => [
                    'id' => $payment->razorpay_payment_id,
                    'amount' => Money::format($payment->amount, $payment->currency),
                    'status' => $payment->status,
                    'method' => $payment->method,
                    'paid_at' => $payment->paid_at?->toIso8601String(),
                ]),
            'can' => ['manage' => $user->isWorkspaceOwner()],
            'support_email' => config('relaydeck.operator.email'),
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        return response()->json($this->billing->startCheckout($request->user()->workspace, $request->user()));
    }

    public function confirm(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_subscription_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:200'],
        ]);

        $this->billing->confirmCheckout(
            $request->user()->workspace,
            $validated['razorpay_payment_id'],
            $validated['razorpay_subscription_id'],
            $validated['razorpay_signature'],
        );

        $request->session()->flash('success', 'You\'re subscribed. Thank you for supporting RelayDeck!');

        return response()->json(['redirect' => route('billing.show')]);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->authorizeOwner($request);

        $subscription = $this->billing->cancel($request->user()->workspace);

        return back()->with('success', $subscription->cancel_at_period_end && $subscription->current_period_end
            ? sprintf('Subscription cancelled. You keep full access until %s.', $subscription->current_period_end->toFormattedDayDateString())
            : 'Subscription cancelled. You will not be charged.');
    }

    private function authorizeOwner(Request $request): void
    {
        abort_unless($request->user()->isWorkspaceOwner(), 403, 'Only the workspace owner can manage billing.');
    }
}

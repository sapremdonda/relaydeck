<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user()?->only(['id', 'name', 'email', 'role', 'email_verified_at']),
                'workspace' => fn () => $request->user()?->workspace?->only(['id', 'name']),
            ],
            'billing' => fn () => $this->billingState($request),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'invite_url' => fn () => $request->session()->get('invite_url'),
            ],
        ];
    }

    /**
     * Trial / subscription summary for the app-wide banner.
     *
     * @return array<string, mixed>|null
     */
    private function billingState(Request $request): ?array
    {
        $workspace = $request->user()?->workspace;

        if (! $workspace || ! config('relaydeck.billing.enabled')) {
            return null;
        }

        $subscription = $workspace->currentSubscription();

        return [
            'has_access' => $workspace->hasAccess(),
            'on_trial' => $workspace->onTrial(),
            'trial_days_left' => $workspace->trialDaysLeft(),
            'subscribed' => (bool) $subscription?->grantsAccess(),
            'status' => $subscription?->status->value,
        ];
    }
}

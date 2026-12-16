<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessageMail;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public website: home, pricing, contact and the policy pages a payment
 * gateway (Razorpay) requires before activating a merchant account.
 */
class MarketingController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('Marketing/Home', ['plan' => $this->plan()]);
    }

    public function features(): Response
    {
        return Inertia::render('Marketing/Features');
    }

    public function howItWorks(): Response
    {
        return Inertia::render('Marketing/HowItWorks');
    }

    public function pricing(): Response
    {
        return Inertia::render('Marketing/Pricing', ['plan' => $this->plan()]);
    }

    public function contact(): Response
    {
        return Inertia::render('Marketing/Contact', ['operator' => $this->operator()]);
    }

    public function sendContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'topic' => ['required', 'in:question,sales,billing,support,other'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'website' => ['nullable', 'max:0'], // honeypot: real people leave it empty
        ], ['website.max' => 'Please leave that field empty.']);

        Mail::to(config('relaydeck.operator.email'))->queue(new ContactMessageMail(
            name: $validated['name'],
            email: $validated['email'],
            topic: $validated['topic'],
            body: $validated['message'],
        ));

        return back()->with('success', "Thanks, {$validated['name']}! We'll reply to {$validated['email']} within two working days.");
    }

    public function legal(string $page): Response
    {
        return Inertia::render('Marketing/Legal', [
            'page' => $page,
            'operator' => $this->operator(),
            'plan' => $this->plan(),
            'updated' => '16 December 2026',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function plan(): array
    {
        $plan = config('relaydeck.billing.plan');

        return [
            'name' => $plan['name'],
            'price' => Money::format($plan['amount'], $plan['currency']),
            'currency' => $plan['currency'],
            'trial_days' => config('relaydeck.billing.trial_days'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function operator(): array
    {
        return config('relaydeck.operator');
    }
}

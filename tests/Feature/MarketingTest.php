<?php

use App\Mail\ContactMessageMail;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

test('the public pages render', function (string $url, string $component) {
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'home' => ['/', 'Marketing/Home'],
    'features' => ['/features', 'Marketing/Features'],
    'how it works' => ['/how-it-works', 'Marketing/HowItWorks'],
    'pricing' => ['/pricing', 'Marketing/Pricing'],
    'contact' => ['/contact', 'Marketing/Contact'],
    'terms' => ['/terms', 'Marketing/Legal'],
    'privacy' => ['/privacy', 'Marketing/Legal'],
    'refunds' => ['/refunds', 'Marketing/Legal'],
]);

test('pricing shows the configured plan', function () {
    config(['relaydeck.billing.plan.amount' => 149900, 'relaydeck.billing.trial_days' => 7]);

    $this->get('/pricing')->assertInertia(fn (Assert $page) => $page
        ->where('plan.price', '₹1,499')
        ->where('plan.trial_days', 7));
});

test('the contact form e-mails the operator with a reply-to', function () {
    Mail::fake();
    config(['relaydeck.operator.email' => 'support@relaydeck.test']);

    $this->post('/contact', [
        'name' => 'Neha',
        'email' => 'neha@example.com',
        'topic' => 'sales',
        'message' => 'Can I get a demo for my firm?',
    ])->assertSessionHas('success');

    Mail::assertQueued(ContactMessageMail::class, fn ($mail) => $mail->hasTo('support@relaydeck.test')
        && $mail->hasReplyTo('neha@example.com'));
});

test('the contact honeypot stops bots', function () {
    Mail::fake();

    $this->post('/contact', [
        'name' => 'Bot',
        'email' => 'bot@example.com',
        'topic' => 'question',
        'message' => 'Buy cheap things now!!!',
        'website' => 'http://spam.example',
    ])->assertSessionHasErrors('website');

    Mail::assertNothingQueued();
});

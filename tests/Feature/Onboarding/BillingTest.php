<?php

use App\Enums\ChecklistItemStatus;
use App\Enums\ClientStage;
use App\Enums\SubscriptionStatus;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\BillingAlert;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config([
        'relaydeck.billing.enabled' => true,
        'relaydeck.razorpay.key_id' => 'rzp_test_key',
        'relaydeck.razorpay.key_secret' => 'test_secret',
        'relaydeck.razorpay.webhook_secret' => 'whsec_test',
        'relaydeck.razorpay.plan_id' => 'plan_test123',
    ]);
});

function expireTrial(Workspace $workspace): void
{
    $workspace->forceFill(['trial_ends_at' => now()->subMinute()])->save();
}

function sendWebhook(string $event, array $subscription, ?array $payment = null, ?string $eventId = null)
{
    $body = json_encode([
        'event' => $event,
        'payload' => array_filter([
            'subscription' => ['entity' => $subscription],
            'payment' => $payment ? ['entity' => $payment] : null,
        ]),
    ]);

    return test()->call('POST', route('webhooks.razorpay'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'whsec_test'),
        'HTTP_X_RAZORPAY_EVENT_ID' => $eventId ?? 'evt_'.uniqid(),
    ], $body);
}

function subscribedWorkspace(SubscriptionStatus $status = SubscriptionStatus::Active, ?int $periodEndsInDays = 20): array
{
    $owner = User::factory()->create();
    $subscription = $owner->workspace->subscriptions()->create([
        'razorpay_subscription_id' => 'sub_'.uniqid(),
        'razorpay_plan_id' => 'plan_test123',
        'status' => $status,
        'current_period_end' => $periodEndsInDays === null ? null : now()->addDays($periodEndsInDays),
    ]);

    return [$owner, $subscription];
}

test('new workspaces start with a free trial', function () {
    $owner = User::factory()->create();

    expect($owner->workspace->onTrial())->toBeTrue()
        ->and($owner->workspace->trialDaysLeft())->toBe(14)
        ->and($owner->workspace->hasAccess())->toBeTrue();
});

test('when the trial ends the board becomes read-only but stays visible', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);
    setItemStatus($client, ChecklistItemStatus::Uploaded);
    expireTrial($owner->workspace);

    $this->actingAs($owner)->get(route('board.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('readOnly', true)->where('billing.has_access', false));
    $this->actingAs($owner)->getJson(route('board.clients.show', $client))->assertOk();

    $this->actingAs($owner)->patchJson(route('board.clients.stage', $client), ['stage' => 'under_review'])
        ->assertStatus(402)
        ->assertJsonPath('code', 'subscription_required');
    $this->actingAs($owner)->post(route('board.clients.store'), ['name' => 'X', 'email' => 'x@example.com', 'checklist' => [['title' => 'A']]])
        ->assertRedirect(route('billing.show'));

    expect($client->fresh()->stage)->toBe(ClientStage::DocsPending);
});

test('client portals keep working after the trial ends', function () {
    [$owner, $client] = ownerWithClient(ClientStage::Invited);
    expireTrial($owner->workspace);

    $this->get(route('portal.show', ['token' => $client->portal_token]))->assertOk();
});

test('with billing turned off every workspace has full access', function () {
    config(['relaydeck.billing.enabled' => false]);
    $owner = User::factory()->create();
    expireTrial($owner->workspace);

    expect($owner->workspace->fresh()->hasAccess())->toBeTrue();
});

test('checkout during the trial creates a subscription that starts when the trial ends', function () {
    Http::fake(['api.razorpay.com/v1/subscriptions' => Http::response(['id' => 'sub_abc', 'plan_id' => 'plan_test123', 'status' => 'created'])]);
    $owner = User::factory()->create();

    $this->actingAs($owner)->postJson(route('billing.checkout'))
        ->assertOk()
        ->assertJsonPath('key', 'rzp_test_key')
        ->assertJsonPath('subscription_id', 'sub_abc')
        ->assertJsonPath('starts_after_trial', true)
        ->assertJsonPath('prefill.email', $owner->email);

    Http::assertSent(fn ($request) => $request['plan_id'] === 'plan_test123'
        && $request['start_at'] === $owner->workspace->trial_ends_at->getTimestamp()
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('rzp_test_key:test_secret')));

    // Opening checkout again re-uses the unfinished subscription.
    $this->actingAs($owner)->postJson(route('billing.checkout'))->assertJsonPath('subscription_id', 'sub_abc');
    Http::assertSentCount(1);
});

test('only the owner can manage billing', function () {
    $owner = User::factory()->create();
    $member = User::factory()->member()->create(['workspace_id' => $owner->workspace_id]);

    $this->actingAs($member)->postJson(route('billing.checkout'))->assertForbidden();
    $this->actingAs($member)->get(route('billing.show'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Billing/Show')->where('can.manage', false));
});

test('checkout is refused until Razorpay is configured', function () {
    config(['relaydeck.razorpay.plan_id' => null]);
    $owner = User::factory()->create();

    $this->actingAs($owner)->postJson(route('billing.checkout'))->assertUnprocessable()->assertJsonPath('code', 'billing_error');
});

test('a verified checkout activates access even after the trial', function () {
    $owner = User::factory()->create();
    expireTrial($owner->workspace);
    $owner->workspace->subscriptions()->create(['razorpay_subscription_id' => 'sub_abc', 'razorpay_plan_id' => 'plan_test123']);
    Http::fake(['api.razorpay.com/v1/subscriptions/sub_abc' => Http::response([
        'id' => 'sub_abc', 'status' => 'active', 'current_start' => now()->timestamp, 'current_end' => now()->addMonth()->timestamp,
    ])]);

    $this->actingAs($owner)->postJson(route('billing.confirm'), [
        'razorpay_payment_id' => 'pay_1',
        'razorpay_subscription_id' => 'sub_abc',
        'razorpay_signature' => hash_hmac('sha256', 'pay_1|sub_abc', 'test_secret'),
    ])->assertOk()->assertJsonPath('redirect', route('billing.show'));

    expect($owner->workspace->fresh()->hasAccess())->toBeTrue()
        ->and(Subscription::sole()->status)->toBe(SubscriptionStatus::Active);
});

test('a forged checkout signature is rejected', function () {
    $owner = User::factory()->create();
    $owner->workspace->subscriptions()->create(['razorpay_subscription_id' => 'sub_abc', 'razorpay_plan_id' => 'plan_test123']);

    $this->actingAs($owner)->postJson(route('billing.confirm'), [
        'razorpay_payment_id' => 'pay_1',
        'razorpay_subscription_id' => 'sub_abc',
        'razorpay_signature' => 'forged',
    ])->assertUnprocessable();

    expect(Subscription::sole()->status)->toBe(SubscriptionStatus::Created);
});

test('webhooks with a bad signature are rejected', function () {
    $this->call('POST', route('webhooks.razorpay'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => 'nope',
    ], '{"event":"subscription.activated"}')->assertStatus(400);
});

test('a charged webhook records the payment and the paid period, once', function () {
    [$owner, $subscription] = subscribedWorkspace(SubscriptionStatus::Authenticated, null);
    $end = now()->addMonth()->startOfSecond();
    $entity = ['id' => $subscription->razorpay_subscription_id, 'status' => 'active', 'current_start' => now()->timestamp, 'current_end' => $end->timestamp];
    $payment = ['id' => 'pay_123', 'amount' => 99900, 'currency' => 'INR', 'status' => 'captured', 'method' => 'upi', 'invoice_id' => 'inv_1', 'created_at' => now()->timestamp];

    sendWebhook('subscription.charged', $entity, $payment, 'evt_1')->assertOk()->assertJsonPath('status', 'ok');
    sendWebhook('subscription.charged', $entity, $payment, 'evt_1')->assertOk()->assertJsonPath('status', 'duplicate');

    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->current_period_end->equalTo($end))->toBeTrue()
        ->and(Payment::sole()->amount)->toBe(99900)
        ->and(Payment::sole()->method)->toBe('upi');

    $this->actingAs($owner)->get(route('billing.show'))
        ->assertInertia(fn (Assert $page) => $page->where('payments.0.amount', '₹999')->where('subscription.status', 'active'));
});

test('failed payments warn the owner, and a halted subscription ends access', function () {
    Notification::fake();
    [$owner, $subscription] = subscribedWorkspace();
    expireTrial($owner->workspace);

    sendWebhook('subscription.pending', ['id' => $subscription->razorpay_subscription_id, 'status' => 'pending'])->assertOk();
    Notification::assertSentTo($owner, BillingAlert::class, fn ($n) => $n->kind === BillingAlert::PAYMENT_FAILED);
    expect($owner->workspace->fresh()->hasAccess())->toBeTrue();

    sendWebhook('subscription.halted', ['id' => $subscription->razorpay_subscription_id, 'status' => 'halted'])->assertOk();
    Notification::assertSentTo($owner, BillingAlert::class, fn ($n) => $n->kind === BillingAlert::HALTED);
    expect($owner->workspace->fresh()->hasAccess())->toBeFalse();
});

test('cancelling keeps access until the end of the paid period', function () {
    [$owner, $subscription] = subscribedWorkspace(SubscriptionStatus::Active, 10);
    expireTrial($owner->workspace);
    Http::fake(["api.razorpay.com/v1/subscriptions/{$subscription->razorpay_subscription_id}/cancel" => Http::response([
        'id' => $subscription->razorpay_subscription_id, 'status' => 'active',
    ])]);

    $this->actingAs($owner)->post(route('billing.cancel'))->assertSessionHas('success');

    Http::assertSent(fn ($request) => $request['cancel_at_cycle_end'] === 1);
    expect($subscription->fresh()->cancel_at_period_end)->toBeTrue();

    // Razorpay marks it cancelled at the cycle end; access lasts until then.
    sendWebhook('subscription.cancelled', ['id' => $subscription->razorpay_subscription_id, 'status' => 'cancelled']);
    expect($owner->workspace->fresh()->hasAccess())->toBeTrue();

    $this->travel(11)->days();
    expect($owner->workspace->fresh()->hasAccess())->toBeFalse();
});

test('owners get a reminder three days before the trial ends', function () {
    Notification::fake();
    $due = User::factory()->create();
    $due->workspace->forceFill(['trial_ends_at' => now()->addDays(2)->addHours(12)])->save();
    $later = User::factory()->create();

    $this->artisan('relaydeck:trial-reminders')->assertSuccessful();

    Notification::assertSentTo($due, BillingAlert::class, fn ($n) => $n->kind === BillingAlert::TRIAL_ENDING);
    Notification::assertNotSentTo($later, BillingAlert::class);
});

test('a verified checkout still counts if Razorpay is briefly unreachable', function () {
    $owner = User::factory()->create();
    $owner->workspace->subscriptions()->create(['razorpay_subscription_id' => 'sub_abc', 'razorpay_plan_id' => 'plan_test123']);
    Http::fake(['api.razorpay.com/*' => Http::response(['error' => ['description' => 'Gateway timeout']], 504)]);

    $this->actingAs($owner)->postJson(route('billing.confirm'), [
        'razorpay_payment_id' => 'pay_1',
        'razorpay_subscription_id' => 'sub_abc',
        'razorpay_signature' => hash_hmac('sha256', 'pay_1|sub_abc', 'test_secret'),
    ])->assertOk();

    expect(Subscription::sole()->status)->toBe(SubscriptionStatus::Authenticated);
});

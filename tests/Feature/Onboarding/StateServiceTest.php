<?php

use App\Enums\ActivityEvent;
use App\Enums\ActorType;
use App\Enums\ChecklistItemStatus;
use App\Enums\ClientStage;
use App\Events\ClientStageChanged;
use App\Exceptions\StageTransitionException;
use App\Jobs\SendPortalInvitation;
use App\Mail\PortalInvitationMail;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ClientOnboardingStateService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

beforeEach(fn () => $this->state = app(ClientOnboardingStateService::class));

test('enrolling a client creates an invited card with its checklist and queues the portal e-mail', function () {
    Queue::fake();
    $owner = User::factory()->create();

    $client = $this->state->enroll(
        $owner->workspace,
        ['name' => 'Jane Client', 'email' => 'jane@example.com', 'company_name' => 'Jane Co'],
        [['title' => 'Passport', 'is_required' => true], ['title' => 'Logo', 'is_required' => false]],
        $owner,
    );

    expect($client->stage)->toBe(ClientStage::Invited)
        ->and($client->checklistItems)->toHaveCount(2)
        ->and($client->portal_token)->toHaveLength(64)
        ->and($client->portal_token_hash)->toBe(hash('sha256', $client->portal_token))
        ->and(Client::findByPortalToken($client->portal_token)?->is($client))->toBeTrue();

    expect(ActivityLog::where('client_id', $client->id)->where('event', ActivityEvent::ClientCreated)->exists())->toBeTrue();

    Queue::assertPushed(SendPortalInvitation::class, fn ($job) => $job->clientId === $client->id && ! $job->resend);
});

test('the invitation job e-mails the magic link and logs it', function () {
    Mail::fake();
    [, $client] = ownerWithClient(ClientStage::Invited);

    (new SendPortalInvitation($client->id))->handle(app(ActivityLogger::class));

    Mail::assertSent(PortalInvitationMail::class, fn ($mail) => $mail->hasTo($client->email));
    expect($client->activityLogs()->where('event', ActivityEvent::PortalLinkSent)->exists())->toBeTrue();
});

test('only adjacent stages are reachable', function (ClientStage $from, ClientStage $to) {
    [$owner, $client] = ownerWithClient($from);

    $this->state->transition($client, $to, $owner, forceOverride: true);
})->with([
    'invited → under_review' => [ClientStage::Invited, ClientStage::UnderReview],
    'invited → live' => [ClientStage::Invited, ClientStage::Live],
    'docs_pending → approved' => [ClientStage::DocsPending, ClientStage::Approved],
    'live → approved' => [ClientStage::Live, ClientStage::Approved],
])->throws(StageTransitionException::class);

test('moving into under_review is blocked until every required item has a file', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);

    try {
        $this->state->transition($client, ClientStage::UnderReview, $owner);
        $this->fail('Expected the checklist guard to block the move.');
    } catch (StageTransitionException $e) {
        expect($e->reason)->toBe(StageTransitionException::CHECKLIST_INCOMPLETE)
            ->and($e->blockers)->toHaveCount(2);
    }

    expect($client->fresh()->stage)->toBe(ClientStage::DocsPending);

    setItemStatus($client, ChecklistItemStatus::Uploaded);
    $this->state->transition($client, ClientStage::UnderReview, $owner);

    expect($client->fresh()->stage)->toBe(ClientStage::UnderReview);
});

test('a rejected file does not satisfy the under_review guard', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending, required: 1, optional: 0);
    setItemStatus($client, ChecklistItemStatus::Rejected);

    $this->state->transition($client, ClientStage::UnderReview, $owner);
})->throws(StageTransitionException::class);

test('approved requires every required item to be approved', function () {
    [$owner, $client] = ownerWithClient(ClientStage::UnderReview);
    setItemStatus($client, ChecklistItemStatus::Uploaded);

    expect(fn () => $this->state->transition($client, ClientStage::Approved, $owner))
        ->toThrow(StageTransitionException::class);

    setItemStatus($client, ChecklistItemStatus::Approved);
    $this->state->transition($client, ClientStage::Approved, $owner);

    expect($client->fresh()->stage)->toBe(ClientStage::Approved);
});

test('force_override bypasses the checklist guard and is recorded', function () {
    Event::fake([ClientStageChanged::class]);
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);

    $this->state->transition($client, ClientStage::UnderReview, $owner, forceOverride: true, reason: 'Received by post');

    $log = $client->activityLogs()->where('event', ActivityEvent::StageTransitioned)->first();

    expect($client->stage)->toBe(ClientStage::UnderReview)
        ->and($log->properties['forced'])->toBeTrue()
        ->and($log->properties['override_reason'])->toBe('Received by post')
        ->and($log->properties['bypassed_items'])->toHaveCount(2);

    Event::assertDispatched(ClientStageChanged::class, fn ($e) => $e->forced && $e->to === ClientStage::UnderReview);
});

test('every transition is logged with from and to', function () {
    [$owner, $client] = ownerWithClient(ClientStage::Approved);

    $this->state->transition($client, ClientStage::Live, $owner);

    $log = $client->activityLogs()->first();

    expect($log->event)->toBe(ActivityEvent::StageTransitioned)
        ->and($log->actor_type)->toBe(ActorType::User)
        ->and($log->user_id)->toBe($owner->id)
        ->and($log->properties)->toMatchArray(['from' => 'approved', 'to' => 'live']);
});

test('moving a card back to invited re-sends the portal link', function () {
    Queue::fake();
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);

    $this->state->transition($client, ClientStage::Invited, $owner);

    Queue::assertPushed(SendPortalInvitation::class, fn ($job) => $job->clientId === $client->id && $job->resend);
});

test('the first portal visit moves an invited card to docs_pending', function () {
    [, $client] = ownerWithClient(ClientStage::Invited);

    $this->state->recordPortalVisit($client);
    $this->state->recordPortalVisit($client);

    expect($client->fresh()->stage)->toBe(ClientStage::DocsPending)
        ->and($client->activityLogs()->where('event', ActivityEvent::PortalOpened)->count())->toBe(1)
        ->and($client->activityLogs()->where('event', ActivityEvent::StageTransitioned)->first()->actor_type)->toBe(ActorType::Client);
});

test('cards are placed at the requested position and columns stay gap-free', function () {
    $owner = User::factory()->create();
    $cards = Client::factory()->count(3)->for($owner->workspace)->inStage(ClientStage::Approved)->create();
    $cards->each(fn ($c, $i) => $c->forceFill(['position' => $i])->save());
    [, $moving] = [null, Client::factory()->for($owner->workspace)->inStage(ClientStage::UnderReview)->withChecklist(1, 0)->create()];
    setItemStatus($moving, ChecklistItemStatus::Approved);

    $this->state->transition($moving, ClientStage::Approved, $owner, position: 1);

    expect(Client::where('stage', 'approved')->orderBy('position')->pluck('id')->all())
        ->toBe([$cards[0]->id, $moving->id, $cards[1]->id, $cards[2]->id])
        ->and(Client::where('stage', 'approved')->orderBy('position')->pluck('position')->all())
        ->toBe([0, 1, 2, 3]);

    // Same-column drop is a pure reorder: no transition is logged.
    $this->state->transition($moving->fresh(), ClientStage::Approved, $owner, position: 3);

    expect(Client::where('stage', 'approved')->orderBy('position')->pluck('id')->last())->toBe($moving->id)
        ->and($moving->activityLogs()->where('event', ActivityEvent::StageTransitioned)->count())->toBe(1);
});

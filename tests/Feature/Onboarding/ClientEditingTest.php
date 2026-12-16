<?php

use App\Enums\ActivityEvent;
use App\Enums\ActorType;
use App\Enums\ChecklistItemStatus;
use App\Enums\ClientStage;
use App\Jobs\SendPortalInvitation;
use App\Mail\PortalInvitationMail;
use App\Models\User;
use App\Notifications\ClientReadyForReview;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('fixing a client\'s e-mail logs the change and re-sends the portal link', function () {
    Queue::fake();
    [$owner, $client] = ownerWithClient(ClientStage::Invited);

    $this->actingAs($owner)
        ->patchJson(route('board.clients.update', $client), [
            'name' => $client->name,
            'email' => 'corrected@example.com',
            'company_name' => 'New Co',
        ])
        ->assertOk()
        ->assertJsonPath('email', 'corrected@example.com')
        ->assertJsonPath('company_name', 'New Co');

    $log = $client->activityLogs()->where('event', ActivityEvent::ClientUpdated)->sole();
    expect($log->properties['fields'])->toContain('email', 'company_name');

    Queue::assertPushed(SendPortalInvitation::class, fn ($job) => $job->clientId === $client->id && $job->resend);
});

test('editing without changing the e-mail does not re-send the link', function () {
    Queue::fake();
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);

    $this->actingAs($owner)
        ->patchJson(route('board.clients.update', $client), ['name' => 'Renamed', 'email' => $client->email])
        ->assertOk();

    Queue::assertNothingPushed();
});

test('team members can upload on the client\'s behalf', function () {
    Storage::fake('local');
    Notification::fake();
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending, required: 1, optional: 0);
    $item = $client->checklistItems->first();

    $this->actingAs($owner)
        ->post(route('board.items.upload', [$client, $item]), [
            'file' => UploadedFile::fake()->create('emailed-id.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('items.0.status', 'uploaded')
        ->assertJsonPath('stage', 'under_review');

    $document = $item->fresh()->currentDocument;
    expect($document->uploaded_by_type)->toBe(ActorType::User->value)
        ->and($document->uploaded_by_user_id)->toBe($owner->id);

    // The owner did it themselves, so there is nobody to notify.
    Notification::assertNothingSent();
});

test('a member completing the checklist still notifies the owner', function () {
    Storage::fake('local');
    Notification::fake();
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending, required: 1, optional: 0);
    $member = User::factory()->member()->create(['workspace_id' => $owner->workspace_id]);

    $this->actingAs($member)
        ->post(route('board.items.upload', [$client, $client->checklistItems->first()]), [
            'file' => UploadedFile::fake()->create('id.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json'])
        ->assertOk();

    Notification::assertSentTo($owner, ClientReadyForReview::class);
});

test('team members previewing the portal do not count as the client opening it', function () {
    [$owner, $client] = ownerWithClient(ClientStage::Invited);

    $this->actingAs($owner)
        ->get(route('portal.show', ['token' => $client->portal_token]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('preview.name', $owner->name)
            ->where('contact.email', $owner->email));

    expect($client->fresh()->stage)->toBe(ClientStage::Invited)
        ->and($client->fresh()->portal_last_viewed_at)->toBeNull();
});

test('a team member from another workspace is treated like any visitor', function () {
    [, $client] = ownerWithClient(ClientStage::Invited);

    $this->actingAs(User::factory()->create())
        ->get(route('portal.show', ['token' => $client->portal_token]))
        ->assertInertia(fn (Assert $page) => $page->where('preview', null));

    expect($client->fresh()->stage)->toBe(ClientStage::DocsPending);
});

test('client e-mails show the agency name and reply to the owner', function () {
    [$owner, $client] = ownerWithClient(ClientStage::Invited);
    $client->load('workspace');

    $mail = new PortalInvitationMail($client);

    $mail->assertFrom(config('mail.from.address'), $owner->workspace->name);
    $mail->assertHasReplyTo($owner->email, $owner->name);
    $mail->assertSeeInHtml($client->portalUrl(), false);
});

test('a rejected item can be re-uploaded by the team', function () {
    Storage::fake('local');
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending, required: 1, optional: 0);
    $item = $client->checklistItems->first();
    $item->forceFill(['status' => ChecklistItemStatus::Rejected, 'rejection_note' => 'Blurry'])->save();

    $this->actingAs($owner)
        ->post(route('board.items.upload', [$client, $item]), ['file' => UploadedFile::fake()->image('clear.jpg')], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('items.0.status', 'uploaded');
});

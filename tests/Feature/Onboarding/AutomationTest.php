<?php

use App\Enums\ActivityEvent;
use App\Enums\ActorType;
use App\Enums\ChecklistItemStatus;
use App\Enums\ClientStage;
use App\Exceptions\ChecklistLockedException;
use App\Mail\DocumentRejectedMail;
use App\Models\Document;
use App\Notifications\ClientReadyForReview;
use App\Services\ChecklistService;
use App\Services\ClientOnboardingStateService;
use App\Services\DocumentUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Notification::fake();
    Mail::fake();
});

function uploadFor($item): Document
{
    return app(DocumentUploadService::class)->upload(
        $item,
        UploadedFile::fake()->create('scan.pdf', 120, 'application/pdf'),
        ActorType::Client,
    );
}

test('uploading the final required document moves the card to under_review and notifies the owner', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending, required: 2, optional: 1);
    [$first, $second] = $client->checklistItems()->where('is_required', true)->get();

    uploadFor($first);
    expect($client->fresh()->stage)->toBe(ClientStage::DocsPending);
    Notification::assertNothingSent();

    uploadFor($second);

    expect($client->fresh()->stage)->toBe(ClientStage::UnderReview)
        ->and($client->activityLogs()->where('event', ActivityEvent::DocumentUploaded)->count())->toBe(2)
        ->and($client->activityLogs()->where('event', ActivityEvent::ReviewRequested)->exists())->toBeTrue();

    $transition = $client->activityLogs()->where('event', ActivityEvent::StageTransitioned)->first();
    expect($transition->actor_type)->toBe(ActorType::System)
        ->and($transition->properties['trigger'])->toBe('checklist_complete');

    Notification::assertSentTo($owner, ClientReadyForReview::class);
});

test('an upload while still invited walks the card through docs_pending', function () {
    [, $client] = ownerWithClient(ClientStage::Invited, required: 1, optional: 0);

    uploadFor($client->checklistItems()->first());

    expect($client->fresh()->stage)->toBe(ClientStage::UnderReview)
        ->and($client->activityLogs()->where('event', ActivityEvent::StageTransitioned)->get()->pluck('properties.to')->all())
        ->toBe(['under_review', 'docs_pending']);
});

test('uploads store the file privately and keep history on re-upload', function () {
    [, $client] = ownerWithClient(ClientStage::DocsPending, required: 2);
    $item = $client->checklistItems()->first();

    $first = uploadFor($item);
    $item->forceFill(['status' => ChecklistItemStatus::Rejected, 'rejection_note' => 'Blurry'])->save();
    $second = uploadFor($item->fresh());

    Storage::disk('local')->assertExists([$first->path, $second->path]);

    expect($item->fresh()->status)->toBe(ChecklistItemStatus::Uploaded)
        ->and($item->fresh()->rejection_note)->toBeNull()
        ->and($item->fresh()->currentDocument->is($second))->toBeTrue()
        ->and($item->documents()->count())->toBe(2)
        ->and($second->checksum)->toHaveLength(64);
});

test('approved items and completed onboardings reject uploads', function () {
    [, $client] = ownerWithClient(ClientStage::DocsPending, required: 1, optional: 0);
    $item = $client->checklistItems()->first();
    $item->forceFill(['status' => ChecklistItemStatus::Approved])->save();

    expect(fn () => uploadFor($item->fresh()))->toThrow(ChecklistLockedException::class);

    [, $live] = ownerWithClient(ClientStage::Live, required: 1, optional: 0);

    expect(fn () => uploadFor($live->checklistItems()->first()))->toThrow(ChecklistLockedException::class);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('rejecting a required document sends the card back to docs_pending and e-mails the client', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending, required: 1, optional: 0);
    $item = $client->checklistItems()->first();
    uploadFor($item);
    expect($client->fresh()->stage)->toBe(ClientStage::UnderReview);

    app(ChecklistService::class)->reject($item->fresh(), $owner, 'Please upload all pages.');

    expect($item->fresh()->status)->toBe(ChecklistItemStatus::Rejected)
        ->and($item->fresh()->rejection_note)->toBe('Please upload all pages.')
        ->and($client->fresh()->stage)->toBe(ClientStage::DocsPending)
        ->and($client->activityLogs()->where('event', ActivityEvent::DocumentRejected)->exists())->toBeTrue();

    Mail::assertQueued(DocumentRejectedMail::class, fn ($mail) => $mail->hasTo($client->email));

    // Re-upload brings it straight back for review.
    uploadFor($item->fresh());
    expect($client->fresh()->stage)->toBe(ClientStage::UnderReview);
});

test('approving all required items allows the move to approved', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending, required: 2, optional: 0);
    $client->checklistItems->each(fn ($item) => uploadFor($item));

    $client->checklistItems()->get()->each(fn ($item) => app(ChecklistService::class)->approve($item, $owner));

    app(ClientOnboardingStateService::class)->transition($client->fresh(), ClientStage::Approved, $owner);

    expect($client->fresh()->stage)->toBe(ClientStage::Approved)
        ->and($client->activityLogs()->where('event', ActivityEvent::DocumentApproved)->count())->toBe(2);
});

test('adding a required item to a card under review reopens it', function () {
    [$owner, $client] = ownerWithClient(ClientStage::UnderReview, required: 1, optional: 0);
    setItemStatus($client, ChecklistItemStatus::Uploaded);

    app(ChecklistService::class)->addItem($client, ['title' => 'Bank statement', 'is_required' => true], $owner);

    expect($client->fresh()->stage)->toBe(ClientStage::DocsPending);
});

test('removing the last missing required item completes the checklist', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending, required: 2, optional: 0);
    [$done, $missing] = $client->checklistItems()->get();
    uploadFor($done);

    app(ChecklistService::class)->removeItem($missing, $owner);

    expect($client->fresh()->stage)->toBe(ClientStage::UnderReview);
});

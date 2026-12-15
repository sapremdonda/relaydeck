<?php

use App\Enums\ChecklistItemStatus;
use App\Enums\ClientStage;
use App\Models\Client;
use App\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    Notification::fake();
});

test('the portal opens with a valid token, without logging in', function () {
    [, $client] = ownerWithClient(ClientStage::Invited);

    $this->get(route('portal.show', ['token' => $client->portal_token]))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portal/Show')
            ->where('client.name', $client->name)
            ->has('items', 3)
            ->where('items.0.status', 'pending')
            ->where('items.0.can_upload', true)
            ->where('progress.required_total', 2));

    expect($client->fresh()->stage)->toBe(ClientStage::DocsPending)
        ->and($client->fresh()->portal_last_viewed_at)->not->toBeNull();
});

test('unknown and malformed tokens 404', function (string $token) {
    $this->get("/portal/{$token}")->assertNotFound();
})->with([
    'random' => [str_repeat('a', 64)],
    'too short' => ['abc123'],
    'uppercase' => [str_repeat('A', 64)],
]);

test('expired tokens return 410', function () {
    [, $client] = ownerWithClient(ClientStage::DocsPending);
    $client->forceFill(['portal_token_expires_at' => now()->subMinute()])->save();

    $this->get(route('portal.show', ['token' => $client->portal_token]))->assertStatus(410);
});

test('the client can upload a file for a checklist item', function () {
    [, $client] = ownerWithClient(ClientStage::DocsPending);
    $item = $client->checklistItems->first();

    $this->post(route('portal.items.upload', ['token' => $client->portal_token, 'checklistItem' => $item]), [
        'file' => UploadedFile::fake()->create('passport.pdf', 300, 'application/pdf'),
    ])->assertRedirect(route('portal.show', ['token' => $client->portal_token]))
        ->assertSessionHas('success');

    $document = $item->fresh()->currentDocument;

    expect($item->fresh()->status)->toBe(ChecklistItemStatus::Uploaded)
        ->and($document->original_name)->toBe('passport.pdf')
        ->and($document->uploaded_by_type)->toBe('client');
    Storage::disk('local')->assertExists($document->path);
});

test('uploads are validated by type and size', function () {
    [, $client] = ownerWithClient(ClientStage::DocsPending);
    $url = route('portal.items.upload', ['token' => $client->portal_token, 'checklistItem' => $client->checklistItems->first()]);

    $this->post($url, ['file' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php')])
        ->assertSessionHasErrors('file');

    config(['relaydeck.uploads.max_kilobytes' => 100]);
    $this->post($url, ['file' => UploadedFile::fake()->create('big.pdf', 500, 'application/pdf')])
        ->assertSessionHasErrors('file');

    expect(Document::count())->toBe(0);
});

test('a client cannot upload to another client\'s checklist item', function () {
    [, $client] = ownerWithClient(ClientStage::DocsPending);
    $other = Client::factory()->withChecklist()->create();

    $this->post(route('portal.items.upload', ['token' => $client->portal_token, 'checklistItem' => $other->checklistItems->first()]), [
        'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
    ])->assertNotFound();
});

test('approved items and completed onboardings refuse uploads with a friendly error', function () {
    [, $client] = ownerWithClient(ClientStage::Approved);
    $item = $client->checklistItems->first();

    $this->post(route('portal.items.upload', ['token' => $client->portal_token, 'checklistItem' => $item]), [
        'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('file');

    expect(Document::count())->toBe(0);
});

test('a rejected item shows its note and accepts a re-upload', function () {
    [, $client] = ownerWithClient(ClientStage::DocsPending, required: 1, optional: 0);
    $item = $client->checklistItems->first();
    $item->forceFill(['status' => ChecklistItemStatus::Rejected, 'rejection_note' => 'Too blurry'])->save();

    $this->get(route('portal.show', ['token' => $client->portal_token]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.0.status', 'rejected')
            ->where('items.0.rejection_note', 'Too blurry')
            ->where('items.0.can_upload', true));

    $this->post(route('portal.items.upload', ['token' => $client->portal_token, 'checklistItem' => $item]), [
        'file' => UploadedFile::fake()->image('sharp.jpg'),
    ])->assertSessionHasNoErrors();

    expect($client->fresh()->stage)->toBe(ClientStage::UnderReview);
});

test('portal downloads are limited to the token holder\'s own documents', function () {
    [, $client] = ownerWithClient(ClientStage::DocsPending);
    $mine = Document::factory()->create(['checklist_item_id' => $client->checklistItems->first()->id, 'mime_type' => 'image/png']);
    Storage::disk('local')->put($mine->path, 'png-bytes');

    $theirs = Document::factory()->create();

    $this->get(route('portal.documents.show', ['token' => $client->portal_token, 'document' => $mine, 'preview' => 1]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    $this->get(route('portal.documents.show', ['token' => $client->portal_token, 'document' => $theirs]))
        ->assertNotFound();
});

<?php

use App\Enums\ChecklistItemStatus;
use App\Enums\ClientStage;
use App\Jobs\SendPortalInvitation;
use App\Models\Client;
use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('the board lists the workspace clients grouped by the five stages', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);
    Client::factory()->withChecklist()->create(); // another workspace

    $this->actingAs($owner)
        ->get(route('board.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Board/Index')
            ->has('stages', 5)
            ->where('stages.2.value', 'under_review')
            ->where('stages.2.guarded', true)
            ->has('clients', 1)
            ->where('clients.0.id', $client->id)
            ->where('clients.0.checklist.required_total', 2)
            ->where('can.force_transition', true));
});

test('a team member can add a client from the board', function () {
    Queue::fake();
    $owner = User::factory()->create();

    $this->actingAs($owner)
        ->post(route('board.clients.store'), [
            'name' => 'Riya Shah',
            'email' => 'riya@example.com',
            'checklist' => [['title' => 'PAN card', 'is_required' => true]],
        ])
        ->assertRedirect(route('board.index'));

    $client = Client::sole();
    expect($client->workspace_id)->toBe($owner->workspace_id)
        ->and($client->stage)->toBe(ClientStage::Invited);
    Queue::assertPushed(SendPortalInvitation::class);
});

test('a valid move returns the updated card and column order', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);
    setItemStatus($client, ChecklistItemStatus::Uploaded);

    $this->actingAs($owner)
        ->patchJson(route('board.clients.stage', $client), ['stage' => 'under_review', 'position' => 0])
        ->assertOk()
        ->assertJsonPath('client.stage', 'under_review')
        ->assertJsonPath('column.stage', 'under_review')
        ->assertJsonPath('column.order', [$client->id]);
});

test('a guarded move is rejected with blockers so the board can roll back', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);

    $this->actingAs($owner)
        ->patchJson(route('board.clients.stage', $client), ['stage' => 'under_review'])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'checklist_incomplete')
        ->assertJsonPath('from', 'docs_pending')
        ->assertJsonPath('can_force', true)
        ->assertJsonCount(2, 'blockers');

    expect($client->fresh()->stage)->toBe(ClientStage::DocsPending);
});

test('an illegal jump is rejected and cannot be forced', function () {
    [$owner, $client] = ownerWithClient(ClientStage::Invited);

    $this->actingAs($owner)
        ->patchJson(route('board.clients.stage', $client), ['stage' => 'live', 'force_override' => true])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'transition_not_allowed')
        ->assertJsonPath('can_force', false);
});

test('the owner can force a guarded move, members cannot', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);
    $member = User::factory()->member()->create(['workspace_id' => $owner->workspace_id]);

    $this->actingAs($member)
        ->patchJson(route('board.clients.stage', $client), ['stage' => 'under_review'])
        ->assertUnprocessable()
        ->assertJsonPath('can_force', false);

    $this->actingAs($member)
        ->patchJson(route('board.clients.stage', $client), ['stage' => 'under_review', 'force_override' => true])
        ->assertForbidden();

    $this->actingAs($owner)
        ->patchJson(route('board.clients.stage', $client), ['stage' => 'under_review', 'force_override' => true, 'override_reason' => 'Originals seen'])
        ->assertOk()
        ->assertJsonPath('client.stage', 'under_review');
});

test('users cannot see or move cards in other workspaces', function () {
    [, $client] = ownerWithClient(ClientStage::DocsPending);
    $outsider = User::factory()->create();

    $this->actingAs($outsider)->getJson(route('board.clients.show', $client))->assertForbidden();
    $this->actingAs($outsider)->patchJson(route('board.clients.stage', $client), ['stage' => 'invited'])->assertForbidden();
    $this->actingAs($outsider)->postJson(route('board.items.approve', [$client, $client->checklistItems->first()]))->assertForbidden();
});

test('checklist items are scoped to their client in the URL', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);
    $other = Client::factory()->for($owner->workspace)->withChecklist()->create();

    $this->actingAs($owner)
        ->postJson(route('board.items.approve', [$client, $other->checklistItems->first()]))
        ->assertNotFound();
});

test('the drawer endpoint returns checklist, transitions with blockers and activity', function () {
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);

    $this->actingAs($owner)
        ->getJson(route('board.clients.show', $client))
        ->assertOk()
        ->assertJsonPath('id', $client->id)
        ->assertJsonCount(3, 'items')
        ->assertJsonPath('transitions.1.to', 'under_review')
        ->assertJsonCount(2, 'transitions.1.blockers')
        ->assertJsonPath('portal.url', $client->portalUrl())
        ->assertJsonMissingPath('portal_token');
});

test('reviewing via the API rejects with a note and returns the reopened card', function () {
    [$owner, $client] = ownerWithClient(ClientStage::UnderReview, required: 1, optional: 0);
    setItemStatus($client, ChecklistItemStatus::Uploaded);
    $item = $client->checklistItems->first();

    $this->actingAs($owner)
        ->postJson(route('board.items.reject', [$client, $item]), ['note' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('note');

    $this->actingAs($owner)
        ->postJson(route('board.items.reject', [$client, $item]), ['note' => 'Wrong year'])
        ->assertOk()
        ->assertJsonPath('stage', 'docs_pending')
        ->assertJsonPath('items.0.status', 'rejected')
        ->assertJsonPath('items.0.rejection_note', 'Wrong year');
});

test('team members can download documents from their own workspace only', function () {
    Storage::fake('local');
    [$owner, $client] = ownerWithClient(ClientStage::UnderReview);
    $document = Document::factory()->create(['checklist_item_id' => $client->checklistItems->first()->id]);
    Storage::disk('local')->put($document->path, '%PDF-1.4');

    $this->actingAs($owner)
        ->get(route('board.documents.show', $document))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertDownload($document->original_name);

    $this->actingAs(User::factory()->create())
        ->get(route('board.documents.show', $document))
        ->assertForbidden();
});

test('rotating the portal link invalidates the old one', function () {
    Queue::fake();
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);
    $oldToken = $client->portal_token;

    $this->actingAs($owner)
        ->postJson(route('board.clients.portal-link', $client), ['rotate' => true])
        ->assertOk();

    expect(Client::findByPortalToken($oldToken))->toBeNull()
        ->and(Client::findByPortalToken($client->fresh()->portal_token)?->is($client))->toBeTrue();

    Queue::assertPushed(SendPortalInvitation::class, fn ($job) => $job->resend);
});

test('only the owner can delete a client, and its files are purged', function () {
    Storage::fake('local');
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);
    $member = User::factory()->member()->create(['workspace_id' => $owner->workspace_id]);
    $document = Document::factory()->create(['checklist_item_id' => $client->checklistItems->first()->id]);
    Storage::disk('local')->put($document->path, 'x');

    $this->actingAs($member)->delete(route('board.clients.destroy', $client))->assertForbidden();
    $this->actingAs($owner)->delete(route('board.clients.destroy', $client))->assertRedirect(route('board.index'));

    expect(Client::find($client->id))->toBeNull();
    Storage::disk('local')->assertMissing($document->path);
});

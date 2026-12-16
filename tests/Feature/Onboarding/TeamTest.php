<?php

use App\Enums\ClientStage;
use App\Enums\WorkspaceRole;
use App\Mail\TeamInvitationMail;
use App\Models\Client;
use App\Models\Document;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function inviteUrlFor(User $owner, string $email): string
{
    test()->actingAs($owner)->post(route('team.invitations.store'), ['email' => $email])->assertSessionHas('invite_url');

    return session('invite_url');
}

test('the owner can invite a teammate who joins with a new account', function () {
    Mail::fake();
    $owner = User::factory()->create();

    $url = inviteUrlFor($owner, 'Sam@Example.com');

    Mail::assertQueued(TeamInvitationMail::class, fn ($mail) => $mail->hasTo('sam@example.com'));

    auth()->logout();
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Team/AcceptInvitation')
        ->where('invitation.email', 'sam@example.com')
        ->where('invitation.workspace', $owner->workspace->name));

    $this->post($url, ['name' => 'Sam', 'password' => 'secret-password-1', 'password_confirmation' => 'secret-password-1'])
        ->assertRedirect(route('board.index'));

    $sam = User::where('email', 'sam@example.com')->sole();
    expect($sam->workspace_id)->toBe($owner->workspace_id)
        ->and($sam->role)->toBe(WorkspaceRole::Member)
        ->and($sam->email_verified_at)->not->toBeNull()
        ->and(WorkspaceInvitation::count())->toBe(0);
    $this->assertAuthenticatedAs($sam);

    // The link is single-use.
    auth()->logout();
    $this->get($url)->assertNotFound();
});

test('members can see the team but only the owner can manage it', function () {
    $owner = User::factory()->create();
    $member = User::factory()->member()->create(['workspace_id' => $owner->workspace_id]);

    $this->actingAs($member)->get(route('team.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('members', 2)->where('can.manage', false));

    $this->actingAs($member)->post(route('team.invitations.store'), ['email' => 'x@example.com'])->assertForbidden();
    $this->actingAs($member)->delete(route('team.members.destroy', $owner))->assertForbidden();
});

test('inviting an existing account is refused with a clear message', function () {
    $owner = User::factory()->create();
    $teammate = User::factory()->member()->create(['workspace_id' => $owner->workspace_id]);
    $stranger = User::factory()->create();

    $this->actingAs($owner)->post(route('team.invitations.store'), ['email' => $teammate->email])
        ->assertSessionHasErrors(['email' => 'That person is already on your team.']);
    $this->actingAs($owner)->post(route('team.invitations.store'), ['email' => $stranger->email])
        ->assertSessionHasErrors('email');
});

test('expired invitations cannot be used', function () {
    $owner = User::factory()->create();
    $url = inviteUrlFor($owner, 'late@example.com');
    WorkspaceInvitation::query()->update(['expires_at' => now()->subDay()]);
    auth()->logout();

    $this->get($url)->assertStatus(410);
});

test('removing a member revokes access and sends them to create a workspace', function () {
    $owner = User::factory()->create();
    $member = User::factory()->member()->create(['workspace_id' => $owner->workspace_id]);
    [, $client] = [null, Client::factory()->for($owner->workspace)->withChecklist()->create()];

    $this->actingAs($owner)->delete(route('team.members.destroy', $member))->assertSessionHasNoErrors();

    $member->refresh();
    expect($member->workspace_id)->toBeNull();

    $this->actingAs($member)->get(route('board.index'))->assertRedirect(route('workspace.create'));
    $this->actingAs($member)->getJson(route('board.clients.show', $client))->assertForbidden();

    $this->actingAs($member)->post(route('workspace.store'), ['name' => 'Solo Studio'])->assertRedirect(route('board.index'));
    expect($member->fresh()->workspace->name)->toBe('Solo Studio')
        ->and($member->fresh()->isWorkspaceOwner())->toBeTrue();
});

test('the owner cannot be removed', function () {
    $owner = User::factory()->create();

    $this->actingAs($owner)->delete(route('team.members.destroy', $owner))->assertSessionHasErrors('member');
    expect($owner->fresh()->workspace_id)->not->toBeNull();
});

test('ownership can be transferred after confirming the password', function () {
    $owner = User::factory()->create();
    $member = User::factory()->member()->create(['workspace_id' => $owner->workspace_id]);

    $this->actingAs($owner)->post(route('team.members.owner', $member), ['password' => 'wrong'])->assertSessionHasErrors('password');

    $this->actingAs($owner)->post(route('team.members.owner', $member), ['password' => 'password'])->assertSessionHasNoErrors();

    expect($member->fresh()->isWorkspaceOwner())->toBeTrue()
        ->and($owner->fresh()->isWorkspaceOwner())->toBeFalse()
        ->and($owner->workspace->fresh()->owner_id)->toBe($member->id);
});

test('an owner with teammates cannot delete their account', function () {
    $owner = User::factory()->create();
    User::factory()->member()->create(['workspace_id' => $owner->workspace_id]);

    $this->actingAs($owner)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrors('password');

    expect($owner->fresh())->not->toBeNull();
    $this->assertAuthenticated();
});

test('a sole owner deleting their account removes the workspace, clients and files', function () {
    Storage::fake('local');
    [$owner, $client] = ownerWithClient(ClientStage::DocsPending);
    $document = Document::factory()->create(['checklist_item_id' => $client->checklistItems->first()->id]);
    Storage::disk('local')->put($document->path, 'x');
    $workspaceId = $owner->workspace_id;

    $this->actingAs($owner)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

    expect(Workspace::find($workspaceId))->toBeNull()
        ->and(Client::count())->toBe(0)
        ->and(User::find($owner->id))->toBeNull();
    Storage::disk('local')->assertMissing($document->path);
});

test('the owner can rename the workspace', function () {
    $owner = User::factory()->create();

    $this->actingAs($owner)->patch(route('team.workspace.update'), ['name' => 'Renamed & Co'])->assertSessionHasNoErrors();

    expect($owner->workspace->fresh()->name)->toBe('Renamed & Co');
});

test('email verification can be switched off for local development', function () {
    $user = User::factory()->unverified()->create();

    config(['relaydeck.verify_emails' => true]);
    $this->actingAs($user)->get(route('board.index'))->assertRedirect(route('verification.notice'));

    config(['relaydeck.verify_emails' => false]);
    $this->actingAs($user)->get(route('board.index'))->assertOk();
});

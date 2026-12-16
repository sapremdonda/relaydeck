<?php

namespace App\Services;

use App\Enums\WorkspaceRole;
use App\Exceptions\TeamException;
use App\Mail\TeamInvitationMail;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Workspace membership: invitations, removal, ownership and account deletion.
 *
 * A user belongs to at most one workspace. Every workspace always has exactly
 * one owner while it has members: ownership must be handed over before the
 * owner can leave, and a sole owner deleting their account takes the
 * workspace (clients, documents and stored files) with them.
 */
class TeamService
{
    /**
     * Invite someone by e-mail. Re-inviting the same address refreshes the
     * token and expiry instead of creating a duplicate.
     *
     * @return string The accept URL (also e-mailed).
     */
    public function invite(Workspace $workspace, string $email, User $inviter): string
    {
        $email = Str::lower(trim($email));

        if (User::query()->where('email', $email)->exists()) {
            $member = User::query()->where('email', $email)->first();

            throw new TeamException((int) $member->workspace_id === $workspace->id
                ? 'That person is already on your team.'
                : 'That e-mail already has a RelayDeck account in another workspace. Ask them to use a different address, or to delete that account first.');
        }

        $invitation = WorkspaceInvitation::query()->firstOrNew([
            'workspace_id' => $workspace->id,
            'email' => $email,
        ]);
        $invitation->role = WorkspaceRole::Member;
        $invitation->invited_by = $inviter->id;
        $token = $invitation->refreshToken();
        $invitation->save();

        $url = route('invitations.show', $token);

        Mail::to($email)->queue(new TeamInvitationMail($invitation->load('workspace'), $url, $inviter));

        return $url;
    }

    /**
     * Create an account from an invitation. The e-mail is treated as verified
     * because the invitee proved they can read it by following the link.
     */
    public function acceptAsNewUser(WorkspaceInvitation $invitation, string $name, string $password): User
    {
        return DB::transaction(function () use ($invitation, $name, $password) {
            if (User::query()->where('email', $invitation->email)->exists()) {
                throw new TeamException('An account with this e-mail already exists. Please log in instead.', 'name');
            }

            $user = User::create([
                'name' => $name,
                'email' => $invitation->email,
                'password' => Hash::make($password),
                'workspace_id' => $invitation->workspace_id,
                'role' => $invitation->role,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            $invitation->delete();

            return $user;
        });
    }

    /**
     * Attach an existing account that has no workspace (e.g. a removed member).
     */
    public function acceptAsExistingUser(WorkspaceInvitation $invitation, User $user): void
    {
        if ($user->workspace_id !== null) {
            throw new TeamException('You already belong to a workspace. Leave it before joining another.', 'invitation');
        }

        if (Str::lower($user->email) !== Str::lower($invitation->email)) {
            throw new TeamException(sprintf('This invitation was sent to %s. Log in with that account to accept it.', $invitation->email), 'invitation');
        }

        DB::transaction(function () use ($invitation, $user) {
            $user->forceFill([
                'workspace_id' => $invitation->workspace_id,
                'role' => $invitation->role,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            $invitation->delete();
        });
    }

    /**
     * Revoke a member's access. Their account remains so their name stays on
     * the activity history; they can create or join another workspace.
     */
    public function removeMember(User $owner, User $member): void
    {
        if ($member->is($owner) || $member->isWorkspaceOwner()) {
            throw new TeamException('The owner cannot be removed. Transfer ownership first.', 'member');
        }

        if ((int) $member->workspace_id !== (int) $owner->workspace_id) {
            throw new TeamException('That person is not on your team.', 'member');
        }

        $member->forceFill(['workspace_id' => null, 'role' => WorkspaceRole::Member])->save();
    }

    public function transferOwnership(User $owner, User $newOwner): void
    {
        if ((int) $newOwner->workspace_id !== (int) $owner->workspace_id || $newOwner->is($owner)) {
            throw new TeamException('Choose another member of your team.', 'member');
        }

        DB::transaction(function () use ($owner, $newOwner) {
            $owner->forceFill(['role' => WorkspaceRole::Member])->save();
            $newOwner->forceFill(['role' => WorkspaceRole::Owner])->save();
            $owner->workspace->forceFill(['owner_id' => $newOwner->id])->save();
        });
    }

    /**
     * Start a brand-new workspace for a user who has none.
     */
    public function createWorkspace(User $user, string $name): Workspace
    {
        if ($user->workspace_id !== null) {
            throw new TeamException('You already belong to a workspace.', 'name');
        }

        return DB::transaction(function () use ($user, $name) {
            $workspace = Workspace::create(['name' => $name, 'owner_id' => $user->id]);
            $user->forceFill(['workspace_id' => $workspace->id, 'role' => WorkspaceRole::Owner])->save();

            return $workspace;
        });
    }

    /**
     * Delete a user's account without leaving a workspace ownerless.
     */
    public function deleteAccount(User $user): void
    {
        $this->ensureCanDeleteAccount($user);

        if ($user->workspace && $user->isWorkspaceOwner()) {
            $this->deleteWorkspace($user->workspace);
        }

        $user->delete();
    }

    /**
     * @throws TeamException when the user owns a workspace that has other members.
     */
    public function ensureCanDeleteAccount(User $user): void
    {
        $workspace = $user->workspace;

        if ($workspace && $user->isWorkspaceOwner() && $workspace->members()->whereKeyNot($user->id)->exists()) {
            throw new TeamException('You own this workspace. Transfer ownership to a teammate on the Team page before deleting your account.', 'password');
        }
    }

    /**
     * Remove a workspace with every client, document and stored file.
     */
    private function deleteWorkspace(Workspace $workspace): void
    {
        $files = DB::table('documents')
            ->join('clients', 'clients.id', '=', 'documents.client_id')
            ->where('clients.workspace_id', $workspace->id)
            ->get(['documents.disk', 'documents.path']);

        DB::transaction(function () use ($workspace) {
            // Detach users first: users.workspace_id cascades on delete.
            $workspace->members()->update(['workspace_id' => null]);
            $workspace->delete();
        });

        $files->groupBy('disk')->each(
            fn ($documents, $disk) => Storage::disk($disk)->delete($documents->pluck('path')->all())
        );
    }
}

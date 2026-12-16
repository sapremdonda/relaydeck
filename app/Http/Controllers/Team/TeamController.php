<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function __construct(private readonly TeamService $team) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspace = $user->workspace;

        return Inertia::render('Team/Index', [
            'workspace' => $workspace->only(['id', 'name']),
            'members' => $workspace->members()->orderByRaw("role = 'owner' desc")->orderBy('name')->get()
                ->map(fn (User $member) => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'role' => $member->role->value,
                    'joined_at' => $member->created_at?->toIso8601String(),
                    'is_you' => $member->is($user),
                ]),
            'invitations' => $workspace->invitations()->with('inviter')->latest()->get()
                ->map(fn (WorkspaceInvitation $invitation) => [
                    'id' => $invitation->id,
                    'email' => $invitation->email,
                    'invited_by' => $invitation->inviter?->name,
                    'expires_at' => $invitation->expires_at->toIso8601String(),
                    'expired' => $invitation->isExpired(),
                ]),
            'can' => ['manage' => $user->isWorkspaceOwner()],
        ]);
    }

    public function invite(Request $request): RedirectResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate(['email' => ['required', 'email:rfc', 'max:190']]);

        $url = $this->team->invite($request->user()->workspace, $validated['email'], $request->user());

        return back()
            ->with('success', sprintf('Invitation sent to %s.', $validated['email']))
            ->with('invite_url', $url);
    }

    public function resendInvitation(Request $request, WorkspaceInvitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        $url = $this->team->invite($request->user()->workspace, $invitation->email, $request->user());

        return back()->with('success', sprintf('Invitation re-sent to %s.', $invitation->email))->with('invite_url', $url);
    }

    public function revokeInvitation(Request $request, WorkspaceInvitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        $invitation->delete();

        return back()->with('success', sprintf('Invitation for %s was cancelled.', $invitation->email));
    }

    public function removeMember(Request $request, User $member): RedirectResponse
    {
        $this->authorizeOwner($request);

        $this->team->removeMember($request->user(), $member);

        return back()->with('success', sprintf('%s no longer has access to this workspace.', $member->name));
    }

    public function transferOwnership(Request $request, User $member): RedirectResponse
    {
        $this->authorizeOwner($request);

        $request->validate(['password' => ['required', 'current_password']]);

        $this->team->transferOwnership($request->user(), $member);

        return back()->with('success', sprintf('%s is now the owner of this workspace.', $member->name));
    }

    private function authorizeOwner(Request $request, ?WorkspaceInvitation $invitation = null): void
    {
        abort_unless($request->user()->isWorkspaceOwner(), 403, 'Only the workspace owner can manage the team.');

        if ($invitation) {
            abort_unless((int) $invitation->workspace_id === (int) $request->user()->workspace_id, 404);
        }
    }
}

<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Models\WorkspaceInvitation;
use App\Services\TeamService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function __construct(private readonly TeamService $team) {}

    public function show(Request $request, string $token): Response
    {
        $invitation = $this->resolve($token);
        $user = $request->user();

        return Inertia::render('Team/AcceptInvitation', [
            'token' => $token,
            'invitation' => [
                'email' => $invitation->email,
                'workspace' => $invitation->workspace->name,
                'invited_by' => $invitation->inviter?->name,
            ],
            'user' => $user ? [
                'name' => $user->name,
                'email' => $user->email,
                'has_workspace' => $user->workspace_id !== null,
            ] : null,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->resolve($token);

        if ($user = $request->user()) {
            $this->team->acceptAsExistingUser($invitation, $user);
        } else {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'password' => ['required', 'confirmed', Password::defaults()],
            ]);

            $user = $this->team->acceptAsNewUser($invitation, $validated['name'], $validated['password']);

            event(new Registered($user));
            Auth::login($user);
            $request->session()->regenerate();
        }

        return to_route('board.index')->with('success', sprintf('Welcome to %s!', $invitation->workspace->name));
    }

    private function resolve(string $token): WorkspaceInvitation
    {
        $invitation = WorkspaceInvitation::findByToken($token);

        abort_if($invitation === null, 404, 'This invitation link is not valid. It may already have been used.');
        abort_if($invitation->isExpired(), 410, 'This invitation has expired. Ask your team owner to send a new one.');

        return $invitation;
    }
}

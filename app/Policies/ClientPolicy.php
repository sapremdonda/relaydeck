<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->workspace_id !== null;
    }

    public function create(User $user): bool
    {
        return $user->workspace_id !== null;
    }

    public function view(User $user, Client $client): bool
    {
        return $user->belongsToWorkspace((int) $client->workspace_id);
    }

    public function update(User $user, Client $client): bool
    {
        return $this->view($user, $client);
    }

    /**
     * Bypassing the checklist guard is reserved for the workspace owner.
     */
    public function forceTransition(User $user, Client $client): bool
    {
        return $this->view($user, $client) && $user->isWorkspaceOwner();
    }

    public function delete(User $user, Client $client): bool
    {
        return $this->view($user, $client) && $user->isWorkspaceOwner();
    }
}

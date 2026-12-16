<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user()->workspace_id !== null) {
            return to_route('board.index');
        }

        return Inertia::render('Team/CreateWorkspace');
    }

    public function store(Request $request, TeamService $team): RedirectResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:120']]);

        $team->createWorkspace($request->user(), $validated['name']);

        return to_route('board.index')->with('success', 'Your workspace is ready. Add your first client to get started.');
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isWorkspaceOwner(), 403);

        $validated = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $request->user()->workspace->update($validated);

        return back()->with('success', 'Workspace renamed.');
    }
}

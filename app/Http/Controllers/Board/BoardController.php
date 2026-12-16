<?php

namespace App\Http\Controllers\Board;

use App\Enums\ClientStage;
use App\Http\Controllers\Controller;
use App\Http\Resources\ClientCardResource;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BoardController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Client::class);

        $user = $request->user();

        $clients = Client::query()
            ->where('workspace_id', $user->workspace_id)
            ->withChecklistSummary()
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return Inertia::render('Board/Index', [
            'workspace' => $user->workspace->only(['id', 'name']),
            'stages' => ClientStage::toBoardArray(),
            'clients' => ClientCardResource::collection($clients),
            'defaultChecklist' => config('relaydeck.default_checklist'),
            'focusClientId' => $request->integer('client') ?: null,
            'staleAfterHours' => config('relaydeck.reminders.stale_after_hours'),
            'readOnly' => ! $user->workspace->hasAccess(),
            'can' => [
                'force_transition' => $user->isWorkspaceOwner(),
            ],
        ]);
    }
}

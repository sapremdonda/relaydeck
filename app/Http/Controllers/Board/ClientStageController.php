<?php

namespace App\Http\Controllers\Board;

use App\Http\Controllers\Controller;
use App\Http\Requests\Board\MoveClientRequest;
use App\Http\Resources\ClientCardResource;
use App\Models\Client;
use App\Services\ClientOnboardingStateService;
use Illuminate\Http\JsonResponse;

class ClientStageController extends Controller
{
    /**
     * Move (or reorder) a card. Rejections surface as 422 JSON from
     * StageTransitionException so the board can roll back its optimistic move.
     */
    public function update(MoveClientRequest $request, Client $client, ClientOnboardingStateService $state): JsonResponse
    {
        $state->transition(
            $client,
            $request->stage(),
            actor: $request->user(),
            forceOverride: $request->boolean('force_override'),
            position: $request->validated('position'),
            reason: $request->validated('override_reason'),
        );

        $card = Client::query()->withChecklistSummary()->findOrFail($client->id);

        // Positions in the target column may have shifted for other cards too.
        $column = Client::query()
            ->where('workspace_id', $card->workspace_id)
            ->where('stage', $card->stage->value)
            ->orderBy('position')
            ->pluck('id');

        return response()->json([
            'client' => new ClientCardResource($card),
            'column' => ['stage' => $card->stage->value, 'order' => $column],
        ]);
    }
}

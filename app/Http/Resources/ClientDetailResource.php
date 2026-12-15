<?php

namespace App\Http\Resources;

use App\Enums\ClientStage;
use App\Models\Client;
use App\Services\ClientOnboardingStateService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full card payload for the drawer: details, checklist, portal link and activity.
 *
 * @mixin Client
 */
class ClientDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $state = app(ClientOnboardingStateService::class);

        return [
            ...(new ClientCardResource($this->resource))->toArray($request),
            'phone' => $this->phone,
            'notes' => $this->notes,
            'created_at' => $this->created_at->toIso8601String(),
            'checklist_open' => $this->stage->checklistIsOpen(),
            'portal' => [
                'url' => $this->portalUrl(),
                'expires_at' => $this->portal_token_expires_at?->toIso8601String(),
                'expired' => $this->portalTokenIsExpired(),
            ],
            // Lets the drawer explain why a move would be blocked before trying it.
            'transitions' => collect($this->stage->allowedTransitions())
                ->map(fn (ClientStage $target) => [
                    'to' => $target->value,
                    'blockers' => $state->blockersFor($this->resource, $target)
                        ->map(fn ($item) => ['id' => $item->id, 'title' => $item->title, 'status' => $item->status->value])
                        ->values(),
                ])->values(),
            'items' => ChecklistItemResource::collection($this->whenLoaded('checklistItems')),
            'activity' => ActivityLogResource::collection($this->whenLoaded('activityLogs')),
            'can' => [
                'force_transition' => (bool) $request->user()?->can('forceTransition', $this->resource),
                'delete' => (bool) $request->user()?->can('delete', $this->resource),
            ],
        ];
    }
}

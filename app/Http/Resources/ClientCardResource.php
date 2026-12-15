<?php

namespace App\Http\Resources;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Compact card payload for the Kanban board.
 * Expects the Client::withChecklistSummary() counters to be loaded.
 *
 * @mixin Client
 */
class ClientCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'company_name' => $this->company_name,
            'email' => $this->email,
            'stage' => $this->stage->value,
            'position' => $this->position,
            'stage_changed_at' => $this->stage_changed_at?->toIso8601String(),
            'portal_last_viewed_at' => $this->portal_last_viewed_at?->toIso8601String(),
            'last_reminder_sent_at' => $this->last_reminder_sent_at?->toIso8601String(),
            'checklist' => [
                'total' => (int) ($this->items_total ?? 0),
                'required_total' => (int) ($this->required_total ?? 0),
                'required_ready' => (int) ($this->required_ready ?? 0),
                'required_approved' => (int) ($this->required_approved ?? 0),
                'rejected' => (int) ($this->rejected_total ?? 0),
            ],
        ];
    }
}

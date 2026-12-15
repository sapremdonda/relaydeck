<?php

namespace App\Http\Resources;

use App\Models\ChecklistItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Checklist item as seen by the team in the card drawer.
 *
 * @mixin ChecklistItem
 */
class ChecklistItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $document = $this->currentDocument;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'is_required' => $this->is_required,
            'position' => $this->position,
            'status' => $this->status->value,
            'rejection_note' => $this->rejection_note,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'reviewer' => $this->whenLoaded('reviewer', fn () => $this->reviewer?->only(['id', 'name'])),
            'uploads_count' => $this->documents_count ?? null,
            'document' => $document ? [
                'uuid' => $document->uuid,
                'original_name' => $document->original_name,
                'mime_type' => $document->mime_type,
                'size' => $document->size,
                'uploaded_at' => $document->created_at->toIso8601String(),
                'uploaded_by_type' => $document->uploaded_by_type,
                'preview_url' => $document->canPreviewInline() ? route('board.documents.show', ['document' => $document, 'preview' => 1]) : null,
                'download_url' => route('board.documents.show', $document),
            ] : null,
        ];
    }
}

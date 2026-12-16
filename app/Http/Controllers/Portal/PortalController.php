<?php

namespace App\Http\Controllers\Portal;

use App\Enums\ChecklistItemStatus;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolvePortalClient;
use App\Models\ChecklistItem;
use App\Models\Client;
use App\Services\ClientOnboardingStateService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function show(Request $request, ClientOnboardingStateService $state): Response
    {
        /** @var Client $client */
        $client = $request->attributes->get(ResolvePortalClient::ATTRIBUTE);
        $token = $client->portal_token;

        // Team members opening the link see exactly what the client sees, but
        // their visit must not count as "the client opened the portal".
        $previewer = $request->user()?->belongsToWorkspace((int) $client->workspace_id) ? $request->user() : null;

        if (! $previewer) {
            $state->recordPortalVisit($client);
        }

        $contact = $client->workspace->owner;

        $items = $client->checklistItems()->with('currentDocument')->get();

        return Inertia::render('Portal/Show', [
            'workspace' => ['name' => $client->workspace->name],
            'contact' => $contact ? ['name' => $contact->name, 'email' => $contact->email] : null,
            'preview' => $previewer ? ['name' => $previewer->name, 'board_url' => route('board.index', ['client' => $client->id])] : null,
            'client' => [
                'name' => $client->name,
                'company_name' => $client->company_name,
                'stage' => $client->stage->value,
                'stage_label' => $client->stage->label(),
                'accepts_uploads' => $client->stage->acceptsUploads(),
            ],
            'items' => $items->map(fn (ChecklistItem $item) => $this->presentItem($item, $token, $client))->values(),
            'progress' => [
                'required_total' => $items->where('is_required', true)->count(),
                'required_done' => $items->where('is_required', true)->filter(fn ($i) => $i->status->hasAcceptableFile())->count(),
                'rejected' => $items->where('status', ChecklistItemStatus::Rejected)->count(),
            ],
            'uploads' => [
                'accept' => collect(config('relaydeck.uploads.allowed_extensions'))->map(fn ($ext) => '.'.$ext)->implode(','),
                'extensions' => config('relaydeck.uploads.allowed_extensions'),
                'max_kilobytes' => config('relaydeck.uploads.max_kilobytes'),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentItem(ChecklistItem $item, string $token, Client $client): array
    {
        $document = $item->currentDocument;

        return [
            'id' => $item->id,
            'title' => $item->title,
            'description' => $item->description,
            'is_required' => $item->is_required,
            'status' => $item->status->value,
            'rejection_note' => $item->rejection_note,
            'can_upload' => $client->stage->acceptsUploads() && $item->status->acceptsUpload(),
            'upload_url' => route('portal.items.upload', ['token' => $token, 'checklistItem' => $item]),
            'document' => $document ? [
                'uuid' => $document->uuid,
                'original_name' => $document->original_name,
                'mime_type' => $document->mime_type,
                'size' => $document->size,
                'uploaded_at' => $document->created_at->toIso8601String(),
                'preview_url' => $document->canPreviewInline()
                    ? route('portal.documents.show', ['token' => $token, 'document' => $document, 'preview' => 1])
                    : null,
                'download_url' => route('portal.documents.show', ['token' => $token, 'document' => $document]),
            ] : null,
        ];
    }
}

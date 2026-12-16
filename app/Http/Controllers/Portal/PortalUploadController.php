<?php

namespace App\Http\Controllers\Portal;

use App\Enums\ActorType;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolvePortalClient;
use App\Http\Requests\Portal\UploadDocumentRequest;
use App\Models\ChecklistItem;
use App\Models\Client;
use App\Services\DocumentUploadService;
use Illuminate\Http\RedirectResponse;

class PortalUploadController extends Controller
{
    public function store(UploadDocumentRequest $request, ChecklistItem $checklistItem, DocumentUploadService $uploads): RedirectResponse
    {
        /** @var Client $client */
        $client = $request->attributes->get(ResolvePortalClient::ATTRIBUTE);

        abort_unless((int) $checklistItem->client_id === $client->id, 404);

        $checklistItem->setRelation('client', $client);

        // A signed-in team member previewing the portal uploads as themselves.
        $member = $request->user()?->belongsToWorkspace((int) $client->workspace_id) ? $request->user() : null;

        $document = $uploads->upload(
            $checklistItem,
            $request->file('file'),
            $member ? ActorType::User : ActorType::Client,
            $member,
            $request->ip(),
        );

        return redirect()->route('portal.show', ['token' => $client->portal_token])->with('success', sprintf('Thanks! "%s" was uploaded.', $document->original_name));
    }
}

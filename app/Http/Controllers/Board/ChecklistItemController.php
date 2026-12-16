<?php

namespace App\Http\Controllers\Board;

use App\Enums\ActorType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Board\StoreChecklistItemRequest;
use App\Http\Requests\Board\TeamUploadRequest;
use App\Http\Resources\ClientDetailResource;
use App\Models\ChecklistItem;
use App\Models\Client;
use App\Services\ChecklistService;
use App\Services\DocumentUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ChecklistItemController extends Controller
{
    public function __construct(private readonly ChecklistService $checklist) {}

    public function store(StoreChecklistItemRequest $request, Client $client): ClientDetailResource
    {
        $this->checklist->addItem($client, $request->validated(), $request->user());

        return new ClientDetailResource(ClientController::loadDetail($client));
    }

    public function destroy(Request $request, Client $client, ChecklistItem $checklistItem): ClientDetailResource
    {
        Gate::authorize('update', $client);

        $this->checklist->removeItem($checklistItem, $request->user());

        return new ClientDetailResource(ClientController::loadDetail($client));
    }

    /**
     * Attach a file on the client's behalf (received by e-mail, in person, ...).
     */
    public function upload(TeamUploadRequest $request, Client $client, ChecklistItem $checklistItem, DocumentUploadService $uploads): ClientDetailResource
    {
        $checklistItem->setRelation('client', $client);

        $uploads->upload($checklistItem, $request->file('file'), ActorType::User, $request->user(), $request->ip());

        return new ClientDetailResource(ClientController::loadDetail($client));
    }

    public function approve(Request $request, Client $client, ChecklistItem $checklistItem): ClientDetailResource
    {
        Gate::authorize('update', $client);

        $this->checklist->approve($checklistItem, $request->user());

        return new ClientDetailResource(ClientController::loadDetail($client));
    }

    public function reject(Request $request, Client $client, ChecklistItem $checklistItem): ClientDetailResource
    {
        Gate::authorize('update', $client);

        $validated = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $this->checklist->reject($checklistItem, $request->user(), $validated['note']);

        return new ClientDetailResource(ClientController::loadDetail($client));
    }
}

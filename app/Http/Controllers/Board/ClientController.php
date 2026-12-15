<?php

namespace App\Http\Controllers\Board;

use App\Http\Controllers\Controller;
use App\Http\Requests\Board\StoreClientRequest;
use App\Http\Resources\ClientDetailResource;
use App\Models\Client;
use App\Services\ClientOnboardingStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ClientController extends Controller
{
    public function store(StoreClientRequest $request, ClientOnboardingStateService $state): RedirectResponse
    {
        $client = $state->enroll(
            $request->user()->workspace,
            $request->safe()->except('checklist'),
            $request->validated('checklist'),
            $request->user(),
        );

        return to_route('board.index')
            ->with('success', sprintf('%s was added and their portal link is on its way.', $client->name));
    }

    public function show(Client $client): ClientDetailResource
    {
        Gate::authorize('view', $client);

        return new ClientDetailResource(static::loadDetail($client));
    }

    public function destroy(Request $request, Client $client): RedirectResponse
    {
        Gate::authorize('delete', $client);

        $files = $client->documents()->get(['disk', 'path']);

        DB::transaction(fn () => $client->delete());

        // Database cascades remove the rows; purge the stored files afterwards.
        $files->groupBy('disk')->each(
            fn ($documents, $disk) => Storage::disk($disk)->delete($documents->pluck('path')->all())
        );

        return to_route('board.index')->with('success', sprintf('%s was removed from the board.', $client->name));
    }

    public static function loadDetail(Client $client): Client
    {
        return Client::query()
            ->withChecklistSummary()
            ->with([
                'workspace',
                'checklistItems' => fn ($q) => $q->with(['currentDocument', 'reviewer'])->withCount('documents'),
                'activityLogs' => fn ($q) => $q->with('user')->limit(50),
            ])
            ->findOrFail($client->getKey());
    }
}

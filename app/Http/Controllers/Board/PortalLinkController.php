<?php

namespace App\Http\Controllers\Board;

use App\Enums\ActivityEvent;
use App\Exceptions\ChecklistLockedException;
use App\Http\Controllers\Controller;
use App\Http\Resources\ClientDetailResource;
use App\Jobs\SendPortalInvitation;
use App\Models\Client;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PortalLinkController extends Controller
{
    /**
     * Re-send the portal link, optionally rotating the token first so any
     * previously shared link stops working.
     */
    public function store(Request $request, Client $client, ActivityLogger $activity): ClientDetailResource
    {
        Gate::authorize('update', $client);

        $rotate = $request->boolean('rotate');

        if (! $client->stage->acceptsUploads()) {
            throw new ChecklistLockedException('This onboarding is complete; there is no portal link to send.');
        }

        DB::transaction(function () use ($client, $rotate, $request, $activity) {
            if ($rotate) {
                $client->fillPortalToken();

                $activity->log(
                    $client,
                    ActivityEvent::PortalLinkRotated,
                    sprintf('%s generated a new portal link; the previous link no longer works.', $request->user()->name),
                    user: $request->user(),
                );
            } else {
                $client->extendPortalToken();
            }

            $client->save();

            SendPortalInvitation::dispatch($client->id, resend: true)->afterCommit();
        });

        return new ClientDetailResource(ClientController::loadDetail($client));
    }
}

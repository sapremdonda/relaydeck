<?php

namespace App\Http\Middleware;

use App\Models\Client;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves `{token}` on /portal routes to the owning client.
 *
 * Unknown tokens 404 (no hint whether a token ever existed); expired tokens
 * return 410 so the client knows to ask for a fresh link. The resolved client
 * is stored on the request and the raw token is removed from the route
 * parameters so controllers never handle it directly.
 */
class ResolvePortalClient
{
    public const ATTRIBUTE = 'portal_client';

    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->route('token');
        $client = Client::findByPortalToken($token);

        abort_if($client === null, 404);
        abort_if($client->portalTokenIsExpired(), 410);

        $client->loadMissing('workspace');

        $request->attributes->set(self::ATTRIBUTE, $client);
        $request->route()->forgetParameter('token');

        $response = $next($request);

        // Portal pages carry a bearer secret in the URL: keep them out of
        // shared caches and send the URL as Referer to other sites (same-origin keeps back() working).
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}

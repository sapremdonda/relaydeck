<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Users without a workspace (e.g. removed from a team) are sent to a page
 * where they can start their own workspace instead of hitting 403s.
 */
class EnsureUserHasWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->workspace_id === null) {
            return $request->expectsJson() && ! $request->header('X-Inertia')
                ? response()->json(['message' => 'You are not part of a workspace.'], 403)
                : redirect()->route('workspace.create');
        }

        return $next($request);
    }
}

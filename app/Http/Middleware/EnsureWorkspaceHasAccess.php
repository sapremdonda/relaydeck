<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks changes once a workspace's trial or subscription has lapsed.
 * Reading the board, the team page and billing stay available, and client
 * portals keep working, so nothing is lost while the owner renews.
 */
class EnsureWorkspaceHasAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $workspace = $request->user()?->workspace;

        if ($workspace && ! $workspace->hasAccess()) {
            $message = $workspace->subscriptions()->exists()
                ? 'Your subscription has ended, so the board is read-only. Renew to make changes.'
                : 'Your free trial has ended, so the board is read-only. Subscribe to make changes.';

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json(['message' => $message, 'code' => 'subscription_required'], 402);
            }

            return redirect()->route('billing.show')->with('error', $message);
        }

        return $next($request);
    }
}

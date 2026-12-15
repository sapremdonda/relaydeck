<?php

namespace App\Providers;

use App\Http\Middleware\ResolvePortalClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        JsonResource::withoutWrapping();

        // Portal links are bearer secrets; throttle by IP to make token
        // guessing pointless and to protect the upload endpoint.
        RateLimiter::for('portal', fn (Request $request) => Limit::perMinute(
            config('relaydeck.portal.rate_limit_per_minute')
        )->by($request->ip()));

        RateLimiter::for('portal-uploads', fn (Request $request) => Limit::perMinute(20)
            ->by($request->ip().'|'.$request->attributes->get(ResolvePortalClient::ATTRIBUTE)?->id));
    }
}

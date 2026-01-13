<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class LogThrottleResponses
{
    /**
     * Log repeated 429 responses with safe context for monitoring.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 429) {
            return $response;
        }

        $route = $request->route()?->uri() ?? $request->path();
        $user = $request->user();
        $tokenId = $user?->currentAccessToken()?->id;
        $ip = $request->ip();

        $signature = hash('sha256', implode('|', [
            $route,
            (string) ($user?->id ?? 'guest'),
            (string) ($tokenId ?? 'no-token'),
            (string) $ip,
        ]));

        $key = "throttle-429:{$signature}";
        RateLimiter::hit($key, 300);

        if (RateLimiter::attempts($key) > 1) {
            Log::warning('api.rate_limited', [
                'user_id' => $user?->id,
                'token_id' => $tokenId,
                'route' => $route,
                'method' => $request->method(),
                'ip' => $ip,
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        return $response;
    }
}

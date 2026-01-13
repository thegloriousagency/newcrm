<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only process POST requests
        if ($request->method() !== 'POST') {
            return $next($request);
        }

        // Get Idempotency-Key header
        $idempotencyKey = $request->header('Idempotency-Key');

        // If no idempotency key provided, proceed normally
        if (empty($idempotencyKey)) {
            return $next($request);
        }

        // Validate key length (10-255 characters)
        if (strlen($idempotencyKey) < 10 || strlen($idempotencyKey) > 255) {
            return response()->json([
                'message' => 'Idempotency-Key header must be between 10 and 255 characters.',
                'errors' => (object)[],
                'code' => 'INVALID_IDEMPOTENCY_KEY',
                'status' => 400,
            ], 400);
        }

        $user = $request->user();
        if (!$user) {
            // If no authenticated user, proceed without idempotency
            return $next($request);
        }

        $route = $request->path();
        $method = $request->method();

        // Hash the request body for comparison
        $requestHash = hash('sha256', json_encode($request->all()));

        // Check if idempotency key exists
        $existingKey = IdempotencyKey::where('user_id', $user->id)
            ->where('route', $route)
            ->where('method', $method)
            ->where('key', $idempotencyKey)
            ->first();

        if ($existingKey) {
            // Key exists - check if expired
            if ($existingKey->isExpired()) {
                // Expired - delete and allow new request
                $existingKey->delete();
            } else {
                // Not expired - check request hash
                if ($existingKey->request_hash === $requestHash) {
                    // Same request - return stored response
                    $headers = $existingKey->response_headers ?? ['Content-Type' => 'application/json'];

                    return response($existingKey->response_body, $existingKey->response_status)
                        ->withHeaders($headers);
                } else {
                    // Different request with same key - conflict
                    return response()->json([
                        'message' => 'Idempotency key has been used with a different request payload.',
                        'errors' => (object)[],
                        'code' => 'IDEMPOTENCY_KEY_REUSED',
                        'status' => 409,
                    ], 409);
                }
            }
        }

        // Key doesn't exist or was expired - process request and store response
        $response = $next($request);

        // Only store successful creates (201) and client errors that should be idempotent (422)
        if (in_array($response->status(), [201, 422])) {
            try {
                IdempotencyKey::create([
                    'user_id' => $user->id,
                    'route' => $route,
                    'method' => $method,
                    'key' => $idempotencyKey,
                    'request_hash' => $requestHash,
                    'response_status' => $response->status(),
                    'response_body' => $response->getContent(),
                    'response_headers' => [
                        'Content-Type' => $response->headers->get('Content-Type', 'application/json'),
                    ],
                    'created_at' => now(),
                    'expires_at' => now()->addHours(24),
                ]);
            } catch (\Exception $e) {
                // If storage fails (e.g., race condition), log but don't fail the request
                \Log::warning('Failed to store idempotency key', [
                    'key' => $idempotencyKey,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $response;
    }
}

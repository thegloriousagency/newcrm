<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TokenResource;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TokenController extends Controller
{
    /**
     * Display a listing of the user's tokens.
     */
    public function index(Request $request)
    {
        $tokens = $request->user()->tokens()->orderBy('created_at', 'desc')->get();

        return TokenResource::collection($tokens);
    }

    /**
     * Create a new personal access token.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'abilities' => ['nullable', 'array'],
            'abilities.*' => ['string'],
        ]);

        $abilities = $validated['abilities'] ?? ['*'];

        // Create the token
        $token = $request->user()->createToken(
            $validated['name'],
            $abilities
        );

        // Return response with plaintext token (only time it's exposed)
        return response()->json([
            'data' => [
                'id' => $token->accessToken->id,
                'name' => $token->accessToken->name,
                'token' => $token->plainTextToken,
                'abilities' => $token->accessToken->abilities ?? ['*'],
                'created_at' => $token->accessToken->created_at->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Revoke the specified token.
     */
    public function destroy(Request $request, int $id)
    {
        // Find the token belonging to the authenticated user
        $token = $request->user()->tokens()->find($id);

        if (!$token) {
            return response()->json([
                'message' => 'Token not found.',
            ], 404);
        }

        // Revoke the token
        $token->delete();

        return response()->json([
            'success' => true,
            'message' => 'Token revoked successfully.',
        ]);
    }
}

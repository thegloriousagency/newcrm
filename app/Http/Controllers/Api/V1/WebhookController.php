<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Webhook\StoreWebhookRequest;
use App\Http\Requests\Webhook\UpdateWebhookRequest;
use App\Http\Resources\WebhookDeliveryResource;
use App\Http\Resources\WebhookResource;
use App\Models\Webhook;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    /**
     * Display a listing of the user's webhooks.
     */
    public function index(Request $request)
    {
        $webhooks = $request->user()
            ->webhooks()
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 15));

        return WebhookResource::collection($webhooks);
    }

    /**
     * Store a newly created webhook.
     */
    public function store(StoreWebhookRequest $request)
    {
        $webhook = $request->user()->webhooks()->create([
            'url' => $request->input('url'),
            'events' => $request->input('events'),
            'active' => $request->input('active', true),
        ]);

        // Return secret only on creation (one time)
        return (new WebhookResource($webhook))
            ->withSecret()
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified webhook.
     */
    public function show(Request $request, Webhook $webhook)
    {
        // Ensure user owns this webhook
        if ($webhook->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Webhook not found.',
                'errors' => (object)[],
                'code' => 'RESOURCE_NOT_FOUND',
                'status' => 404,
            ], 404);
        }

        return new WebhookResource($webhook);
    }

    /**
     * Update the specified webhook.
     */
    public function update(UpdateWebhookRequest $request, Webhook $webhook)
    {
        // Ensure user owns this webhook
        if ($webhook->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Webhook not found.',
                'errors' => (object)[],
                'code' => 'RESOURCE_NOT_FOUND',
                'status' => 404,
            ], 404);
        }

        $webhook->update($request->validated());

        // Reset failed attempts if reactivating
        if ($request->has('active') && $request->input('active') === true) {
            $webhook->update(['failed_attempts' => 0]);
        }

        return new WebhookResource($webhook->fresh());
    }

    /**
     * Remove the specified webhook.
     */
    public function destroy(Request $request, Webhook $webhook)
    {
        // Ensure user owns this webhook
        if ($webhook->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Webhook not found.',
                'errors' => (object)[],
                'code' => 'RESOURCE_NOT_FOUND',
                'status' => 404,
            ], 404);
        }

        $webhook->delete();

        return response()->json([
            'success' => true,
            'message' => 'Webhook deleted successfully.',
        ]);
    }

    /**
     * Get delivery logs for a webhook.
     */
    public function deliveries(Request $request, Webhook $webhook)
    {
        // Ensure user owns this webhook
        if ($webhook->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Webhook not found.',
                'errors' => (object)[],
                'code' => 'RESOURCE_NOT_FOUND',
                'status' => 404,
            ], 404);
        }

        $query = $webhook->deliveries()->orderBy('attempted_at', 'desc');

        // Filter by success if requested
        if ($request->has('success')) {
            $success = filter_var($request->input('success'), FILTER_VALIDATE_BOOLEAN);
            $query->where('success', $success);
        }

        $deliveries = $query->paginate($request->input('per_page', 15));

        return WebhookDeliveryResource::collection($deliveries);
    }
}

<?php

namespace App\Listeners;

use App\Events\WebhookEvent;
use App\Jobs\DeliverWebhookJob;
use App\Models\Webhook;

class DispatchWebhookJobs
{
    /**
     * Handle the event.
     */
    public function handle(WebhookEvent $event): void
    {
        $eventName = $event->eventName;
        $payload = $event->getPayload();

        // Get user ID from resource (assumes resource has user_id or created_by)
        $userId = $event->resource->user_id
            ?? $event->resource->created_by
            ?? $event->resource->project_manager_id
            ?? null;

        if (!$userId) {
            \Log::warning('Cannot determine user for webhook event', [
                'event' => $eventName,
                'resource_type' => class_basename($event->resource),
                'resource_id' => $event->resource->id,
            ]);
            return;
        }

        // Find active webhooks that subscribe to this event
        $webhooks = Webhook::where('user_id', $userId)
            ->where('active', true)
            ->get()
            ->filter(fn($webhook) => $webhook->subscribesTo($eventName));

        // Dispatch delivery job for each matching webhook
        foreach ($webhooks as $webhook) {
            DeliverWebhookJob::dispatch($webhook, $eventName, $payload);
        }
    }
}

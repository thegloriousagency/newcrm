<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

abstract class WebhookEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $eventName,
        public mixed $resource,
        public array $additionalData = []
    ) {}

    /**
     * Get the payload for the webhook.
     */
    public function getPayload(): array
    {
        return [
            'event' => $this->eventName,
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => class_basename($this->resource),
            'resource_id' => $this->resource->id,
            'data' => $this->resource->toArray(),
            ...$this->additionalData,
        ];
    }
}

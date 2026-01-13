<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookDeliveryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event' => $this->event,
            'payload' => $this->payload,
            'response_code' => $this->response_code,
            'response_body' => $this->response_body,
            'success' => $this->success,
            'attempted_at' => $this->attempted_at->toIso8601String(),
        ];
    }
}

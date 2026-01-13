<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookResource extends JsonResource
{
    private bool $showSecret = false;

    /**
     * Indicate that the secret should be included in the response.
     */
    public function withSecret(): self
    {
        $this->showSecret = true;
        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'url' => $this->url,
            'events' => $this->events,
            'active' => $this->active,
            'failed_attempts' => $this->failed_attempts,
            'last_triggered_at' => $this->last_triggered_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];

        // Only include secret on creation (when explicitly requested)
        if ($this->showSecret) {
            $data['secret'] = $this->secret;
        }

        return $data;
    }
}

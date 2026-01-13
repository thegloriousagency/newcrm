<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status;
        $priority = $this->priority;

        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'code' => $this->code,
            'description' => $this->description,
            'status' => $status?->value,
            'status_label' => $status?->label(),
            'status_color' => $status?->color(),
            'priority' => $priority?->value,
            'priority_label' => $priority?->label(),
            'priority_color' => $priority?->color(),
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'deadline' => $this->deadline?->toDateString(),
            'budget' => $this->budget !== null ? (float) $this->budget : null,
            'actual_cost' => $this->actual_cost !== null ? (float) $this->actual_cost : null,
            'estimated_hours' => $this->estimated_hours !== null ? (float) $this->estimated_hours : null,
            'hourly_rate' => $this->hourly_rate !== null ? (float) $this->hourly_rate : null,
            'currency' => $this->currency,
            'total_paid' => (float) $this->total_paid,
            'outstanding_balance' => (float) $this->outstanding_balance,
            'payment_progress' => (float) $this->payment_progress,
            'project_manager_id' => $this->project_manager_id,
            'metadata' => $this->metadata,
            'notes' => $this->notes,
            'logo' => $this->logo,
            'logo_url' => $this->logo_url,
            'logo_thumb_url' => $this->logo_thumb_url,
            'initials' => $this->initials,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'client' => new ClientResource($this->whenLoaded('client')),
            'project_manager' => new UserResource($this->whenLoaded('projectManager')),
            'team' => UserResource::collection($this->whenLoaded('team')),
            'activities' => ActivityResource::collection($this->whenLoaded('activities')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'creator' => new UserResource($this->whenLoaded('creator')),
            'updater' => new UserResource($this->whenLoaded('updater')),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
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
            'title' => $this->title,
            'description' => $this->description,
            'status' => $status?->value,
            'status_label' => $status?->label(),
            'status_color' => $status?->color(),
            'priority' => $priority?->value,
            'priority_label' => $priority?->label(),
            'priority_color' => $priority?->color(),
            'user_id' => $this->user_id,
            'project_id' => $this->project_id,
            'due_date' => $this->due_date?->toDateString(),
            'start_date' => $this->start_date?->toDateString(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'order' => $this->order,
            'tags' => $this->tags,
            'is_overdue' => (bool) $this->is_overdue,
            'days_until_due' => $this->days_until_due,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'project' => new ProjectResource($this->whenLoaded('project')),
            'owner' => new UserResource($this->whenLoaded('owner')),
            'creator' => new UserResource($this->whenLoaded('creator')),
            'updater' => new UserResource($this->whenLoaded('updater')),
        ];
    }
}

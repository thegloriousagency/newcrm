<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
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
            'project_id' => $this->project_id,
            'client_id' => $this->client_id,
            'billing_profile_id' => $this->billing_profile_id,
            'number' => $this->number,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_color' => $this->status?->color(),
            'currency' => $this->currency?->value,
            'issue_date' => $this->issue_date?->format('Y-m-d'),
            'due_date' => $this->due_date?->format('Y-m-d'),
            'notes' => $this->notes,
            'client_message' => $this->client_message,
            'subtotal' => (string) $this->subtotal,
            'tax_total' => (string) $this->tax_total,
            'total' => (string) $this->total,
            'balance_due' => (string) $this->balance_due,
            'is_draft' => $this->isDraft(),
            'is_issued' => $this->isIssued(),
            'is_paid' => $this->isPaid(),
            'is_void' => $this->isVoid(),
            'is_editable' => $this->isEditable(),
            'is_overdue' => $this->isOverdue(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
            'project' => new ProjectResource($this->whenLoaded('project')),
            'client' => new ClientResource($this->whenLoaded('client')),
            'billing_profile' => new BillingProfileResource($this->whenLoaded('billingProfile')),
            'items' => InvoiceItemResource::collection($this->whenLoaded('items')),
            'creator' => new UserResource($this->whenLoaded('creator')),
            'updater' => new UserResource($this->whenLoaded('updater')),
            'activities' => ActivityResource::collection($this->whenLoaded('activities')),
        ];
    }
}

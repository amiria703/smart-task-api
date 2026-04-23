<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'status'      => $this->status,
            'priority'    => $this->priority,
            'category'    => $this->category,
            'tags'        => $this->tags ?? [],

            // ISO 8601 dates — universally parseable by frontend/mobile clients
            'due_date'     => $this->due_date?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),

            // Computed attribute — not stored, derived on access
            'is_overdue'   => $this->is_overdue,

            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),

            // Only included when the relation has been explicitly eager-loaded
            // Prevents silent N+1 queries when returning task collections
            'user' => new UserResource($this->whenLoaded('user')),
        ];
    }
}

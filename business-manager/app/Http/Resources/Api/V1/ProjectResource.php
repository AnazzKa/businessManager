<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'building_id' => $this->building_id,
            'project_code' => $this->project_code,
            'project_name' => $this->project_name,
            'work_type' => $this->work_type,
            'project_type' => $this->project_type,
            'description' => $this->description,
            'start_date' => $this->start_date?->toDateString(),
            'expected_completion_date' => $this->expected_completion_date?->toDateString(),
            'actual_completion_date' => $this->actual_completion_date?->toDateString(),
            'contract_amount' => $this->contract_amount,
            'estimated_budget' => $this->estimated_budget,
            'status' => $this->status,
            'progress_percentage' => $this->progress_percentage,
            'notes' => $this->notes,
            'customer_name' => $this->customer?->name ?? null,
            'building_name' => $this->building?->building_name ?? null,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'building' => new BuildingResource($this->whenLoaded('building')),
            'tasks_count' => $this->whenCounted('tasks'),
            'payments_count' => $this->whenCounted('payments'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

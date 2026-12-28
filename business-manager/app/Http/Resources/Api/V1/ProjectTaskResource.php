<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectTaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'task_name' => $this->task_name,
            'description' => $this->description,
            'category' => $this->category,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'rate' => $this->rate,
            'total_amount' => $this->total_amount,
            'is_additional_work' => $this->is_additional_work,
            'customer_approved' => $this->customer_approved,
            'assigned_employee_id' => $this->assigned_employee_id,
            'assigned_employee' => new EmployeeResource($this->whenLoaded('assignedEmployee')),
            'start_date' => $this->start_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'completed_date' => $this->completed_date?->toDateString(),
            'priority' => $this->priority,
            'status' => $this->status,
            'project' => new ProjectResource($this->whenLoaded('project')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

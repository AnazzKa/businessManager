<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectEmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'employee_id' => $this->employee_id,
            'assigned_date' => $this->assigned_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'agreed_labour_amount' => $this->agreed_labour_amount,
            'description' => $this->description,
            'status' => $this->status,
            'project' => new ProjectResource($this->whenLoaded('project')),
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

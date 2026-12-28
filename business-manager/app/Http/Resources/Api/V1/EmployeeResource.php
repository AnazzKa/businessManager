<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_code' => $this->employee_code,
            'name' => $this->name,
            'mobile' => $this->mobile,
            'address' => $this->address,
            'role' => $this->role,
            'salary_type' => $this->salary_type,
            'daily_rate' => $this->daily_rate,
            'weekly_rate' => $this->weekly_rate,
            'monthly_salary' => $this->monthly_salary,
            'joining_date' => $this->joining_date?->toDateString(),
            'status' => $this->status,
            'notes' => $this->notes,
            'projects_count' => $this->when($this->relationLoaded('projectEmployees'), fn () => $this->projectEmployees->count()),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

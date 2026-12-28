<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee_name' => $this->whenLoaded('employee', fn () => $this->employee->name),
            'project_id' => $this->project_id,
            'advance_id' => $this->advance_id,
            'advance_number' => $this->whenLoaded('advance', fn () => $this->advance?->advance_number),
            'expense_category' => $this->expense_category,
            'expense_date' => $this->expense_date?->toDateString(),
            'description' => $this->description,
            'amount' => $this->amount,
            'payment_source' => $this->payment_source,
            'bill_path' => $this->bill_path,
            'approval_status' => $this->approval_status,
            'approved_at' => $this->approved_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

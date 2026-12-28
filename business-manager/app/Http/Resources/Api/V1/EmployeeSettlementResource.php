<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeSettlementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee_name' => $this->whenLoaded('employee', fn () => $this->employee->name),
            'settlement_number' => $this->settlement_number,
            'period_start' => $this->period_start?->toDateString(),
            'period_end' => $this->period_end?->toDateString(),
            'advance_given' => $this->advance_given,
            'approved_expenses' => $this->approved_expenses,
            'cash_returned' => $this->cash_returned,
            'advance_balance' => $this->advance_balance,
            'wages_earned' => $this->wages_earned,
            'salary_paid' => $this->salary_paid,
            'salary_balance' => $this->salary_balance,
            'adjustments' => $this->adjustments,
            'total_paid' => $this->total_paid,
            'settlement_date' => $this->settlement_date?->toDateString(),
            'notes' => $this->notes,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'employee_id' => $this->employee_id,
            'supplier_id' => $this->supplier_id,
            'category' => $this->category,
            'expense_title' => $this->expense_title,
            'description' => $this->description,
            'amount' => $this->amount,
            'expense_date' => $this->expense_date?->toDateString(),
            'payment_method' => $this->payment_method,
            'account_id' => $this->account_id,
            'paid_by' => $this->paid_by,
            'receipt_path' => $this->receipt_path,
            'status' => $this->status,
            'transaction_id' => $this->transaction_id,
            'project' => new ProjectResource($this->whenLoaded('project')),
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'supplier' => new SupplierResource($this->whenLoaded('supplier')),
            'account' => new AccountResource($this->whenLoaded('account')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

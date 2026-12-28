<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'project_id' => $this->project_id,
            'payment_number' => $this->payment_number,
            'payment_date' => $this->payment_date?->toDateString(),
            'amount' => $this->amount,
            'payment_type' => $this->payment_type,
            'payment_method' => $this->payment_method,
            'account_id' => $this->account_id,
            'reference_number' => $this->reference_number,
            'description' => $this->description,
            'receipt_number' => $this->receipt_number,
            'receipt_path' => $this->receipt_path,
            'status' => $this->status,
            'transaction_id' => $this->transaction_id,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'project' => new ProjectResource($this->whenLoaded('project')),
            'account' => new AccountResource($this->whenLoaded('account')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

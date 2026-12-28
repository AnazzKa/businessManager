<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Expense;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $totalPurchases = Expense::where('supplier_id', $this->id)
            ->where('status', 'active')
            ->sum('amount');

        $totalPaid = Transaction::where('supplier_id', $this->id)
            ->where('direction', 'out')
            ->where('status', 'active')
            ->whereIn('transaction_type', ['expense', 'payment'])
            ->sum('amount');

        return [
            'id' => $this->id,
            'supplier_name' => $this->supplier_name,
            'mobile' => $this->mobile,
            'address' => $this->address,
            'email' => $this->email,
            'notes' => $this->notes,
            'status' => $this->status,
            'total_purchases' => $totalPurchases,
            'total_paid' => $totalPaid,
            'outstanding' => $totalPurchases - $totalPaid,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

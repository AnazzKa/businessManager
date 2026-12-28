<?php

namespace App\Services\Expense;

use App\Models\Expense;
use App\Models\Supplier;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SupplierService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Supplier::query();

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('supplier_name', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $query->orderBy('supplier_name');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): Supplier
    {
        return Supplier::create([
            'user_id' => request()->user()->id,
            'supplier_name' => $data['supplier_name'],
            'mobile' => $data['mobile'] ?? null,
            'address' => $data['address'] ?? null,
            'email' => $data['email'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);
    }

    public function update(Supplier $supplier, array $data): Supplier
    {
        $supplier->update(array_filter($data, fn ($v) => $v !== null));

        return $supplier->fresh();
    }

    public function getLedger(Supplier $supplier, array $filters): LengthAwarePaginator
    {
        $query = Transaction::where('supplier_id', $supplier->id)
            ->where('status', 'active');

        if (!empty($filters['date_from'])) {
            $query->where('transaction_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('transaction_date', '<=', $filters['date_to']);
        }

        $query->orderBy('transaction_date', 'desc');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function getOutstanding(Supplier $supplier): array
    {
        $totalExpenses = Expense::where('supplier_id', $supplier->id)
            ->where('status', 'active')
            ->sum('amount');

        $totalPaid = Transaction::where('supplier_id', $supplier->id)
            ->where('status', 'active')
            ->where('direction', 'out')
            ->where('transaction_type', '!=', 'reversal')
            ->sum('amount');

        $reversals = Transaction::where('supplier_id', $supplier->id)
            ->where('status', 'active')
            ->where('transaction_type', 'reversal')
            ->sum('amount');

        $netPaid = $totalPaid - $reversals;

        return [
            'total_expenses' => $totalExpenses,
            'total_paid' => $netPaid,
            'outstanding' => $totalExpenses - $netPaid,
        ];
    }
}

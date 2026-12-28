<?php

namespace App\Services\Employee;

use App\Models\EmployeeExpense;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmployeeExpenseService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = EmployeeExpense::with('employee');

        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        if (!empty($filters['approval_status'])) {
            $query->where('approval_status', $filters['approval_status']);
        }

        if (!empty($filters['expense_category'])) {
            $query->where('expense_category', $filters['expense_category']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('expense_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('expense_date', '<=', $filters['date_to']);
        }

        $query->orderByDesc('expense_date');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): EmployeeExpense
    {
        $data['approval_status'] = 'pending';

        return EmployeeExpense::create($data);
    }

    public function approve(EmployeeExpense $expense): EmployeeExpense
    {
        if ($expense->approval_status !== 'pending') {
            throw new \InvalidArgumentException('Only pending expenses can be approved.');
        }

        $expense->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
        ]);

        return $expense->fresh();
    }

    public function reject(EmployeeExpense $expense): EmployeeExpense
    {
        if ($expense->approval_status !== 'pending') {
            throw new \InvalidArgumentException('Only pending expenses can be rejected.');
        }

        $expense->update([
            'approval_status' => 'rejected',
        ]);

        return $expense->fresh();
    }
}

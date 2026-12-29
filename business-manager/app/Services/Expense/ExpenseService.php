<?php

namespace App\Services\Expense;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\Project;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Expense::with(['project', 'employee', 'supplier', 'account']);

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (!empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('expense_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('expense_date', '<=', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('expense_title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $query->orderBy('expense_date', 'desc');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): Expense
    {
        return DB::transaction(function () use ($data) {
            $userId = $data['user_id'] ?? request()->user()->id;

            if (empty($data['account_id'])) {
                $cashAccount = Account::where('account_type', 'cash')->first();
                if ($cashAccount) {
                    $data['account_id'] = $cashAccount->id;
                }
            }

            $expense = Expense::create([
                'user_id' => $userId,
                'project_id' => $data['project_id'] ?? null,
                'employee_id' => $data['employee_id'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'category' => $data['category'],
                'expense_title' => $data['expense_title'],
                'description' => $data['description'] ?? null,
                'amount' => $data['amount'],
                'expense_date' => $data['expense_date'],
                'payment_method' => $data['payment_method'],
                'account_id' => $data['account_id'] ?? null,
                'paid_by' => $data['paid_by'] ?? null,
                'receipt_path' => $data['receipt_path'] ?? null,
                'status' => 'active',
            ]);

            $transaction = Transaction::create([
                'user_id' => $userId,
                'transaction_number' => $this->generateTransactionNumber(),
                'transaction_date' => $data['expense_date'],
                'transaction_type' => 'expense',
                'direction' => 'out',
                'amount' => $data['amount'],
                'account_id' => $data['account_id'] ?? null,
                'project_id' => $data['project_id'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'employee_id' => $data['employee_id'] ?? null,
                'reference_type' => 'expense',
                'reference_id' => $expense->id,
                'description' => "Expense: {$data['expense_title']}",
                'status' => 'active',
            ]);

            $expense->update(['transaction_id' => $transaction->id]);

            if (!empty($data['account_id'])) {
                Account::where('id', $data['account_id'])
                    ->where('user_id', $userId)
                    ->decrement('current_balance', $data['amount']);
            }

            AuditLog::create([
                'user_id' => $userId,
                'table_name' => 'expenses',
                'record_id' => $expense->id,
                'action' => 'create',
                'new_values' => $expense->toArray(),
                'description' => "Expense '{$data['expense_title']}' created for amount {$data['amount']}",
            ]);

            return $expense->load(['project', 'employee', 'supplier', 'account']);
        });
    }

    public function update(Expense $expense, array $data): Expense
    {
        $allowedFields = ['category', 'expense_title', 'description', 'paid_by', 'receipt_path'];

        $updateData = array_intersect_key($data, array_flip($allowedFields));

        if (!empty($updateData)) {
            $expense->update($updateData);
        }

        return $expense->load(['project', 'employee', 'supplier', 'account']);
    }

    public function reverse(Expense $expense): Expense
    {
        if ($expense->status !== 'active') {
            throw new \InvalidArgumentException('Only active expenses can be reversed.');
        }

        return DB::transaction(function () use ($expense) {
            $userId = request()->user()->id;

            $expense->update(['status' => 'reversed']);

            $reversalTransaction = Transaction::create([
                'user_id' => $userId,
                'transaction_number' => $this->generateTransactionNumber(),
                'transaction_date' => now()->toDateString(),
                'transaction_type' => 'reversal',
                'direction' => 'in',
                'amount' => $expense->amount,
                'account_id' => $expense->account_id,
                'project_id' => $expense->project_id,
                'supplier_id' => $expense->supplier_id,
                'employee_id' => $expense->employee_id,
                'reference_type' => 'expense',
                'reference_id' => $expense->id,
                'description' => "Reversal of expense: {$expense->expense_title}",
                'status' => 'active',
                'reversal_of_transaction_id' => $expense->transaction_id,
            ]);

            if ($expense->account_id) {
                Account::where('id', $expense->account_id)
                    ->where('user_id', $userId)
                    ->increment('current_balance', $expense->amount);
            }

            AuditLog::create([
                'user_id' => $userId,
                'table_name' => 'expenses',
                'record_id' => $expense->id,
                'action' => 'reverse',
                'old_values' => ['status' => 'active'],
                'new_values' => ['status' => 'reversed'],
                'description' => "Expense '{$expense->expense_title}' reversed",
            ]);

            return $expense->load(['project', 'employee', 'supplier', 'account']);
        });
    }

    public function getCategories(): array
    {
        return Expense::where('user_id', request()->user()->id)
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values()
            ->toArray();
    }

    public function getExpenseSummary(Project $project): array
    {
        $expenses = Expense::where('project_id', $project->id)
            ->where('status', 'active')
            ->get();

        $byCategory = $expenses->groupBy('category')->map(function ($group) {
            return [
                'count' => $group->count(),
                'total' => $group->sum('amount'),
            ];
        });

        return [
            'total_expenses' => $expenses->sum('amount'),
            'expense_count' => $expenses->count(),
            'by_category' => $byCategory,
        ];
    }

    private function generateTransactionNumber(): string
    {
        $yearMonth = now()->format('Ym');
        $pattern = "TXN-{$yearMonth}-";

        $last = Transaction::where('user_id', request()->user()->id)
            ->where('transaction_number', 'like', "{$pattern}%")
            ->orderByRaw("CAST(SUBSTRING(transaction_number, ?) AS UNSIGNED) DESC", [strlen($pattern) + 1])
            ->value('transaction_number');

        if ($last) {
            $lastNum = (int) substr($last, strlen($pattern));
            $next = $lastNum + 1;
        } else {
            $next = 1;
        }

        return $pattern . str_pad($next, 3, '0', STR_PAD_LEFT);
    }
}

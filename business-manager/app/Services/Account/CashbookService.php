<?php

namespace App\Services\Account;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CashbookService
{
    public function getTransactions(array $filters): LengthAwarePaginator
    {
        $query = Transaction::with(['account', 'project', 'customer', 'employee', 'supplier']);

        if (!empty($filters['account_id'])) {
            $query->where('account_id', $filters['account_id']);
        }

        if (!empty($filters['direction'])) {
            $query->where('direction', $filters['direction']);
        }

        if (!empty($filters['transaction_type'])) {
            $query->where('transaction_type', $filters['transaction_type']);
        }

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('transaction_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('transaction_date', '<=', $filters['date_to']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->paginate($filters['per_page'] ?? 20);
    }

    public function show(Transaction $transaction): Transaction
    {
        return $transaction->load(['account', 'project', 'customer', 'employee', 'supplier', 'reversalOf', 'reversedBy']);
    }

    public function getSummary(array $filters): array
    {
        $baseQuery = Transaction::where('status', 'active');

        if (!empty($filters['date_from'])) {
            $baseQuery->where('transaction_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $baseQuery->where('transaction_date', '<=', $filters['date_to']);
        }

        if (!empty($filters['account_id'])) {
            $baseQuery->where('account_id', $filters['account_id']);
        }

        $totalCashIn = (clone $baseQuery)
            ->where('direction', 'in')
            ->where('transaction_type', '!=', 'transfer')
            ->sum('amount');

        $totalCashOut = (clone $baseQuery)
            ->where('direction', 'out')
            ->where('transaction_type', '!=', 'transfer')
            ->sum('amount');

        $accountBalances = Account::select('account_type', DB::raw('SUM(current_balance) as total_balance'))
            ->where('is_active', true)
            ->groupBy('account_type')
            ->pluck('total_balance', 'account_type')
            ->toArray();

        $openingBalance = $this->calculateOpeningBalance($filters);
        $closingBalance = $openingBalance + (int) $totalCashIn - (int) $totalCashOut;

        return [
            'total_cash_in' => (int) $totalCashIn,
            'total_cash_out' => (int) $totalCashOut,
            'net_cashflow' => (int) $totalCashIn - (int) $totalCashOut,
            'opening_balance' => $openingBalance,
            'closing_balance' => $closingBalance,
            'account_balances' => [
                'cash' => (int) ($accountBalances['cash'] ?? 0),
                'bank' => (int) ($accountBalances['bank'] ?? 0),
                'upi' => (int) ($accountBalances['upi'] ?? 0),
                'other' => (int) ($accountBalances['other'] ?? 0),
            ],
        ];
    }

    public function getStatement(array $filters): array
    {
        $query = Transaction::with(['account', 'project', 'customer', 'employee', 'supplier'])
            ->where('status', 'active');

        if (!empty($filters['account_id'])) {
            $query->where('account_id', $filters['account_id']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('transaction_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('transaction_date', '<=', $filters['date_to']);
        }

        $transactions = $query->orderBy('transaction_date')
            ->orderBy('created_at')
            ->get();

        $openingBalance = $this->calculateOpeningBalance($filters);
        $runningBalance = $openingBalance;
        $entries = [];

        foreach ($transactions as $txn) {
            if ($txn->direction === 'in') {
                $runningBalance += $txn->amount;
            } else {
                $runningBalance -= $txn->amount;
            }

            $entries[] = [
                'id' => $txn->id,
                'transaction_number' => $txn->transaction_number,
                'transaction_date' => $txn->transaction_date->toDateString(),
                'transaction_type' => $txn->transaction_type,
                'direction' => $txn->direction,
                'amount' => $txn->amount,
                'description' => $txn->description,
                'account_name' => $txn->account?->account_name,
                'project_name' => $txn->project?->project_name,
                'customer_name' => $txn->customer?->name,
                'employee_name' => $txn->employee?->name,
                'supplier_name' => $txn->supplier?->supplier_name,
                'running_balance' => $runningBalance,
            ];
        }

        return [
            'opening_balance' => $openingBalance,
            'closing_balance' => $runningBalance,
            'entries' => $entries,
        ];
    }

    protected function calculateOpeningBalance(array $filters): int
    {
        if (empty($filters['date_from'])) {
            return (int) Account::where('is_active', true)->sum('opening_balance');
        }

        $openingSum = (int) Account::where('is_active', true)->sum('opening_balance');

        $priorIn = (int) Transaction::where('status', 'active')
            ->where('transaction_date', '<', $filters['date_from'])
            ->where('direction', 'in')
            ->where('transaction_type', '!=', 'transfer')
            ->when(!empty($filters['account_id']), fn ($q) => $q->where('account_id', $filters['account_id']))
            ->sum('amount');

        $priorOut = (int) Transaction::where('status', 'active')
            ->where('transaction_date', '<', $filters['date_from'])
            ->where('direction', 'out')
            ->where('transaction_type', '!=', 'transfer')
            ->when(!empty($filters['account_id']), fn ($q) => $q->where('account_id', $filters['account_id']))
            ->sum('amount');

        return $openingSum + $priorIn - $priorOut;
    }
}

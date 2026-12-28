<?php

namespace App\Services\Account;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Transaction;
use Illuminate\Support\Str;

class TransactionHelper
{
    public function generateTransactionNumber(): string
    {
        $prefix = 'TXN-' . now()->format('Ym') . '-';

        $lastNumber = Transaction::where('user_id', request()->user()->id)
            ->where('transaction_number', 'like', $prefix . '%')
            ->orderByDesc('transaction_number')
            ->value('transaction_number');

        if ($lastNumber) {
            $sequence = (int) substr($lastNumber, strrpos($lastNumber, '-') + 1);
            $next = $sequence + 1;
        } else {
            $next = 1;
        }

        return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public function createTransaction(array $data): Transaction
    {
        $data['id'] = $data['id'] ?? (string) Str::uuid();
        $data['user_id'] = $data['user_id'] ?? request()->user()->id;
        $data['transaction_number'] = $data['transaction_number'] ?? $this->generateTransactionNumber();
        $data['transaction_date'] = $data['transaction_date'] ?? now()->toDateString();
        $data['status'] = $data['status'] ?? 'active';

        return Transaction::create($data);
    }

    public function createReversalTransaction(Transaction $original): Transaction
    {
        $reverseDirection = $original->direction === 'in' ? 'out' : 'in';

        return $this->createTransaction([
            'transaction_date' => now()->toDateString(),
            'transaction_type' => 'reversal',
            'direction' => $reverseDirection,
            'amount' => $original->amount,
            'account_id' => $original->account_id,
            'project_id' => $original->project_id,
            'customer_id' => $original->customer_id,
            'employee_id' => $original->employee_id,
            'supplier_id' => $original->supplier_id,
            'reference_type' => $original->reference_type,
            'reference_id' => $original->reference_id,
            'description' => 'Reversal of ' . $original->transaction_number,
            'reversal_of_transaction_id' => $original->id,
        ]);
    }

    public function updateAccountBalance(Account $account, int $amount, string $direction): void
    {
        $account = Account::lockForUpdate()->find($account->id);

        if ($direction === 'in') {
            $account->current_balance = $account->current_balance + $amount;
        } else {
            $account->current_balance = $account->current_balance - $amount;
        }

        $account->save();
    }

    public function createAuditLog(
        string $tableName,
        string $recordId,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null
    ): void {
        AuditLog::create([
            'id' => (string) Str::uuid(),
            'user_id' => request()->user()->id,
            'device_uuid' => request()->header('X-Device-UUID'),
            'table_name' => $tableName,
            'record_id' => $recordId,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'description' => $description,
        ]);
    }
}

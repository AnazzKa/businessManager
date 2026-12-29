<?php

namespace App\Services\Account;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\Project;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountService
{
    public function ensureDefaultAccounts(): void
    {
        if (Account::count() === 0) {
            $defaults = [
                ['account_name' => 'Cash in Hand', 'account_type' => 'cash', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true],
                ['account_name' => 'Bank Account', 'account_type' => 'bank', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true],
                ['account_name' => 'UPI', 'account_type' => 'upi', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true],
            ];
            foreach ($defaults as $acct) {
                Account::create($acct);
            }
        }

        $this->reconcileBalances();
    }

    public function reconcileBalances(): void
    {
        $cashAccount = Account::where('account_type', 'cash')->first();
        if (!$cashAccount) {
            return;
        }

        $orphaned = Transaction::whereNull('account_id')
            ->where('status', 'active')
            ->count();

        if ($orphaned > 0) {
            Transaction::whereNull('account_id')
                ->where('status', 'active')
                ->update(['account_id' => $cashAccount->id]);

            CustomerPayment::whereNull('account_id')
                ->update(['account_id' => $cashAccount->id]);

            Expense::whereNull('account_id')
                ->where('status', 'active')
                ->update(['account_id' => $cashAccount->id]);
        }

        $this->linkOrphanedPaymentsToProjects();

        $accounts = Account::where('is_active', true)->get();
        foreach ($accounts as $account) {
            $totalIn = Transaction::where('account_id', $account->id)
                ->where('direction', 'in')
                ->where('status', 'active')
                ->sum('amount');

            $totalOut = Transaction::where('account_id', $account->id)
                ->where('direction', 'out')
                ->where('status', 'active')
                ->sum('amount');

            $correctBalance = $account->opening_balance + $totalIn - $totalOut;

            if ($account->current_balance !== $correctBalance) {
                $account->update(['current_balance' => $correctBalance]);
            }
        }
    }

    private function linkOrphanedPaymentsToProjects(): void
    {
        $orphanedPayments = CustomerPayment::whereNull('project_id')
            ->whereNotNull('customer_id')
            ->get();

        foreach ($orphanedPayments as $payment) {
            $projects = Project::withoutGlobalScopes()
                ->where('customer_id', $payment->customer_id)
                ->where('user_id', $payment->user_id)
                ->get();

            if ($projects->count() === 1) {
                $projectId = $projects->first()->id;
                $payment->update(['project_id' => $projectId]);

                Transaction::where('reference_type', 'customer_payment')
                    ->where('reference_id', $payment->id)
                    ->whereNull('project_id')
                    ->update(['project_id' => $projectId]);
            }
        }
    }

    public function list(array $filters): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $this->ensureDefaultAccounts();

        $query = Account::query();

        if (!empty($filters['account_type'])) {
            $query->where('account_type', $filters['account_type']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        return $query->orderBy('account_name')->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): Account
    {
        $data['current_balance'] = $data['opening_balance'] ?? 0;
        return Account::create($data);
    }

    public function update(Account $account, array $data): Account
    {
        $allowed = ['account_name', 'account_type', 'is_active'];
        $account->update(array_intersect_key($data, array_flip($allowed)));
        return $account->fresh();
    }

    public function show(Account $account): Account
    {
        return $account;
    }

    public function transfer(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $fromAccount = Account::where('id', $data['from_account_id'])->lockForUpdate()->firstOrFail();
            $toAccount = Account::where('id', $data['to_account_id'])->lockForUpdate()->firstOrFail();
            $amount = (int) $data['amount'];
            $transferDate = $data['transfer_date'] ?? now()->toDateString();
            $description = $data['description'] ?? null;

            if ($fromAccount->current_balance < $amount) {
                throw new \InvalidArgumentException('Insufficient balance in source account.');
            }

            $outTxnNumber = $this->generateTransactionNumber();
            $inTxnNumber = $this->generateTransactionNumber();

            $outTxn = Transaction::create([
                'user_id' => request()->user()->id,
                'transaction_number' => $outTxnNumber,
                'transaction_date' => $transferDate,
                'transaction_type' => 'transfer',
                'direction' => 'out',
                'amount' => $amount,
                'account_id' => $fromAccount->id,
                'description' => $description ?? "Transfer to {$toAccount->account_name}",
                'status' => 'active',
            ]);

            $inTxn = Transaction::create([
                'user_id' => request()->user()->id,
                'transaction_number' => $inTxnNumber,
                'transaction_date' => $transferDate,
                'transaction_type' => 'transfer',
                'direction' => 'in',
                'amount' => $amount,
                'account_id' => $toAccount->id,
                'description' => $description ?? "Transfer from {$fromAccount->account_name}",
                'reference_type' => 'transaction',
                'reference_id' => $outTxn->id,
                'status' => 'active',
            ]);

            $outTxn->update([
                'reference_type' => 'transaction',
                'reference_id' => $inTxn->id,
            ]);

            $fromAccount->decrement('current_balance', $amount);
            $toAccount->increment('current_balance', $amount);

            AuditLog::create([
                'user_id' => request()->user()->id,
                'table_name' => 'transactions',
                'record_id' => $outTxn->id,
                'action' => 'create',
                'new_values' => [
                    'type' => 'transfer',
                    'from_account' => $fromAccount->account_name,
                    'to_account' => $toAccount->account_name,
                    'amount' => $amount,
                ],
                'description' => "Transfer of {$amount} paise from {$fromAccount->account_name} to {$toAccount->account_name}",
            ]);

            return [
                'out_transaction' => $outTxn->fresh(),
                'in_transaction' => $inTxn->fresh(),
                'from_account' => $fromAccount->fresh(),
                'to_account' => $toAccount->fresh(),
            ];
        });
    }

    protected function generateTransactionNumber(): string
    {
        $prefix = 'TXN-' . now()->format('Ym') . '-';
        $last = Transaction::where('transaction_number', 'like', $prefix . '%')
            ->orderByDesc('transaction_number')
            ->value('transaction_number');

        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}

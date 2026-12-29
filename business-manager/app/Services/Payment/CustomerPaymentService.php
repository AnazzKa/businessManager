<?php

namespace App\Services\Payment;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Project;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerPaymentService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = CustomerPayment::with(['customer', 'project', 'account']);

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        if (!empty($filters['payment_type'])) {
            $query->where('payment_type', $filters['payment_type']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('payment_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('payment_date', '<=', $filters['date_to']);
        }

        $query->orderBy('payment_date', 'desc');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): CustomerPayment
    {
        return DB::transaction(function () use ($data) {
            $userId = $data['user_id'] ?? request()->user()->id;

            if (empty($data['account_id'])) {
                $cashAccount = Account::where('account_type', 'cash')->first();
                if ($cashAccount) {
                    $data['account_id'] = $cashAccount->id;
                }
            }

            $paymentNumber = $this->generateNumber('PAY', 'payment_number');
            $receiptNumber = $this->generateNumber('RCP', 'receipt_number');

            $payment = CustomerPayment::create([
                'user_id' => $userId,
                'customer_id' => $data['customer_id'],
                'project_id' => $data['project_id'] ?? null,
                'payment_number' => $paymentNumber,
                'payment_date' => $data['payment_date'],
                'amount' => $data['amount'],
                'payment_type' => $data['payment_type'],
                'payment_method' => $data['payment_method'],
                'account_id' => $data['account_id'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'description' => $data['description'] ?? null,
                'receipt_number' => $receiptNumber,
                'status' => 'confirmed',
            ]);

            $transaction = Transaction::create([
                'user_id' => $userId,
                'transaction_number' => $this->generateTransactionNumber(),
                'transaction_date' => $data['payment_date'],
                'transaction_type' => 'payment',
                'direction' => 'in',
                'amount' => $data['amount'],
                'account_id' => $data['account_id'] ?? null,
                'project_id' => $data['project_id'] ?? null,
                'customer_id' => $data['customer_id'],
                'reference_type' => 'customer_payment',
                'reference_id' => $payment->id,
                'description' => "Customer payment {$paymentNumber}",
                'status' => 'active',
            ]);

            $payment->update(['transaction_id' => $transaction->id]);

            if (!empty($data['account_id'])) {
                Account::where('id', $data['account_id'])
                    ->where('user_id', $userId)
                    ->increment('current_balance', $data['amount']);
            }

            AuditLog::create([
                'user_id' => $userId,
                'table_name' => 'customer_payments',
                'record_id' => $payment->id,
                'action' => 'create',
                'new_values' => $payment->toArray(),
                'description' => "Customer payment {$paymentNumber} created for amount {$data['amount']}",
            ]);

            return $payment->load(['customer', 'project', 'account']);
        });
    }

    public function show(CustomerPayment $payment): CustomerPayment
    {
        return $payment->load(['customer', 'project', 'account']);
    }

    public function reverse(CustomerPayment $payment): CustomerPayment
    {
        if ($payment->status !== 'confirmed') {
            throw new \InvalidArgumentException('Only confirmed payments can be reversed.');
        }

        return DB::transaction(function () use ($payment) {
            $userId = request()->user()->id;

            $payment->update(['status' => 'reversed']);

            $reversalTransaction = Transaction::create([
                'user_id' => $userId,
                'transaction_number' => $this->generateTransactionNumber(),
                'transaction_date' => now()->toDateString(),
                'transaction_type' => 'reversal',
                'direction' => 'out',
                'amount' => $payment->amount,
                'account_id' => $payment->account_id,
                'project_id' => $payment->project_id,
                'customer_id' => $payment->customer_id,
                'reference_type' => 'customer_payment',
                'reference_id' => $payment->id,
                'description' => "Reversal of payment {$payment->payment_number}",
                'status' => 'active',
                'reversal_of_transaction_id' => $payment->transaction_id,
            ]);

            if ($payment->account_id) {
                Account::where('id', $payment->account_id)
                    ->where('user_id', $userId)
                    ->decrement('current_balance', $payment->amount);
            }

            AuditLog::create([
                'user_id' => $userId,
                'table_name' => 'customer_payments',
                'record_id' => $payment->id,
                'action' => 'reverse',
                'old_values' => ['status' => 'confirmed'],
                'new_values' => ['status' => 'reversed'],
                'description' => "Payment {$payment->payment_number} reversed",
            ]);

            return $payment->load(['customer', 'project', 'account']);
        });
    }

    public function getReceipt(CustomerPayment $payment): array
    {
        $payment->load(['customer', 'project']);

        return [
            'receipt_number' => $payment->receipt_number,
            'payment_number' => $payment->payment_number,
            'payment_date' => $payment->payment_date->toDateString(),
            'amount' => $payment->amount,
            'payment_type' => $payment->payment_type,
            'payment_method' => $payment->payment_method,
            'reference_number' => $payment->reference_number,
            'customer' => [
                'name' => $payment->customer->name,
                'mobile' => $payment->customer->mobile,
                'address' => $payment->customer->address,
            ],
            'project' => $payment->project ? [
                'project_name' => $payment->project->project_name,
                'project_code' => $payment->project->project_code,
            ] : null,
            'description' => $payment->description,
            'status' => $payment->status,
        ];
    }

    public function getPaymentSummary(Project $project): array
    {
        $contractAmount = $project->contract_amount;

        $approvedAdditionalWork = $project->tasks()
            ->where('is_additional_work', true)
            ->where('customer_approved', true)
            ->sum('total_amount');

        $projectValue = $contractAmount + $approvedAdditionalWork;

        $totalReceived = CustomerPayment::where('project_id', $project->id)
            ->where('status', 'confirmed')
            ->sum('amount');

        $outstanding = $projectValue - $totalReceived;

        return [
            'contract_amount' => $contractAmount,
            'approved_additional_work' => $approvedAdditionalWork,
            'project_value' => $projectValue,
            'total_received' => $totalReceived,
            'outstanding' => $outstanding,
        ];
    }

    public function getPaymentHistory(Customer $customer, array $filters): LengthAwarePaginator
    {
        $query = CustomerPayment::where('customer_id', $customer->id)
            ->with(['project']);

        if (!empty($filters['date_from'])) {
            $query->where('payment_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('payment_date', '<=', $filters['date_to']);
        }

        $query->orderBy('payment_date', 'desc');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    private function generateNumber(string $prefix, string $column): string
    {
        $yearMonth = now()->format('Ym');
        $pattern = "{$prefix}-{$yearMonth}-";

        $last = CustomerPayment::where('user_id', request()->user()->id)
            ->where($column, 'like', "{$pattern}%")
            ->orderByRaw("CAST(SUBSTRING({$column}, ?) AS UNSIGNED) DESC", [strlen($pattern) + 1])
            ->value($column);

        if ($last) {
            $lastNum = (int) substr($last, strlen($pattern));
            $next = $lastNum + 1;
        } else {
            $next = 1;
        }

        return $pattern . str_pad($next, 3, '0', STR_PAD_LEFT);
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

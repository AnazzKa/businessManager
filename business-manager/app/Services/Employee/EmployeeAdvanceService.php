<?php

namespace App\Services\Employee;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeExpense;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmployeeAdvanceService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = EmployeeAdvance::with('employee');

        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('advance_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('advance_date', '<=', $filters['date_to']);
        }

        $query->orderByDesc('advance_date');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): EmployeeAdvance
    {
        return DB::transaction(function () use ($data) {
            $data['advance_number'] = $this->generateAdvanceNumber();

            if (empty($data['account_id'])) {
                $cashAccount = Account::where('account_type', 'cash')->first();
                if ($cashAccount) {
                    $data['account_id'] = $cashAccount->id;
                }
            }

            $transactionId = null;

            if (!empty($data['account_id'])) {
                $account = Account::findOrFail($data['account_id']);

                $transaction = Transaction::create([
                    'transaction_number' => $this->generateTransactionNumber(),
                    'transaction_date' => $data['advance_date'],
                    'transaction_type' => 'advance',
                    'direction' => 'out',
                    'amount' => $data['amount'],
                    'account_id' => $account->id,
                    'project_id' => $data['project_id'] ?? null,
                    'employee_id' => $data['employee_id'],
                    'reference_type' => 'employee_advance',
                    'description' => 'Employee advance: ' . ($data['reason'] ?? ''),
                    'status' => 'active',
                ]);

                $account->decrement('current_balance', $data['amount']);
                $transactionId = $transaction->id;
            }

            $data['transaction_id'] = $transactionId;
            $data['status'] = 'active';

            return EmployeeAdvance::create($data);
        });
    }

    public function reverse(EmployeeAdvance $advance): EmployeeAdvance
    {
        if ($advance->status === 'reversed') {
            throw new \InvalidArgumentException('This advance has already been reversed.');
        }

        return DB::transaction(function () use ($advance) {
            if ($advance->transaction_id) {
                $originalTransaction = Transaction::find($advance->transaction_id);

                if ($originalTransaction) {
                    $reversalTransaction = Transaction::create([
                        'transaction_number' => $this->generateTransactionNumber(),
                        'transaction_date' => now()->toDateString(),
                        'transaction_type' => 'reversal',
                        'direction' => 'in',
                        'amount' => $advance->amount,
                        'account_id' => $originalTransaction->account_id,
                        'project_id' => $advance->project_id,
                        'employee_id' => $advance->employee_id,
                        'reference_type' => 'employee_advance',
                        'reference_id' => $advance->id,
                        'description' => 'Reversal of advance: ' . $advance->advance_number,
                        'status' => 'active',
                        'reversal_of_transaction_id' => $originalTransaction->id,
                    ]);

                    $originalTransaction->update(['status' => 'reversed']);

                    if ($originalTransaction->account_id) {
                        Account::where('id', $originalTransaction->account_id)
                            ->increment('current_balance', $advance->amount);
                    }
                }
            }

            $advance->update(['status' => 'reversed']);

            return $advance->fresh();
        });
    }

    public function getAdvanceSummary(Employee $employee): array
    {
        $totalCashGiven = EmployeeAdvance::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->sum('amount');

        $approvedExpenses = EmployeeExpense::where('employee_id', $employee->id)
            ->where('approval_status', 'approved')
            ->whereNotNull('advance_id')
            ->sum('amount');

        $cashReturned = Transaction::where('employee_id', $employee->id)
            ->whereIn('transaction_type', ['advance', 'receipt', 'cash_return'])
            ->where('direction', 'in')
            ->where('status', 'active')
            ->sum('amount');

        $outstandingAdvance = $totalCashGiven - $approvedExpenses - $cashReturned;

        return [
            'total_cash_given' => $totalCashGiven,
            'approved_expenses' => $approvedExpenses,
            'cash_returned' => $cashReturned,
            'outstanding_advance' => $outstandingAdvance,
        ];
    }

    protected function generateAdvanceNumber(): string
    {
        $prefix = 'ADV-' . now()->format('Ym') . '-';
        $lastAdvance = EmployeeAdvance::withoutGlobalScopes()
            ->where('user_id', request()->user()->id)
            ->where('advance_number', 'like', $prefix . '%')
            ->orderByDesc('advance_number')
            ->first();

        if ($lastAdvance && preg_match('/(\d+)$/', $lastAdvance->advance_number, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    protected function generateTransactionNumber(): string
    {
        return 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
    }
}

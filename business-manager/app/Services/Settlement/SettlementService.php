<?php

namespace App\Services\Settlement;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeExpense;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSalaryRecord;
use App\Models\EmployeeSettlement;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SettlementService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = EmployeeSettlement::with('employee:id,name,employee_code');

        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('settlement_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('settlement_date', '<=', $filters['date_to']);
        }

        return $query->orderByDesc('settlement_date')
            ->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): EmployeeSettlement
    {
        return DB::transaction(function () use ($data) {
            $employee = Employee::findOrFail($data['employee_id']);

            $periodStart = $data['period_start'];
            $periodEnd = $data['period_end'];

            $advanceGiven = EmployeeAdvance::where('employee_id', $employee->id)
                ->where('status', 'active')
                ->whereBetween('advance_date', [$periodStart, $periodEnd])
                ->sum('amount');

            $approvedExpenses = EmployeeExpense::where('employee_id', $employee->id)
                ->where('approval_status', 'approved')
                ->whereBetween('expense_date', [$periodStart, $periodEnd])
                ->sum('amount');

            $cashReturned = $data['cash_returned'] ?? 0;
            $advanceBalance = $advanceGiven - $approvedExpenses - $cashReturned;

            $wagesEarned = $this->calculateWagesForPeriod($employee, $periodStart, $periodEnd);

            $salaryPaid = $data['salary_paid'] ?? 0;
            $salaryBalance = $wagesEarned - $salaryPaid;
            $adjustments = $data['adjustments'] ?? 0;
            $totalPaid = $salaryPaid + $adjustments;

            $settlementNumber = $this->generateSettlementNumber();

            $settlement = EmployeeSettlement::create([
                'employee_id' => $employee->id,
                'settlement_number' => $settlementNumber,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'advance_given' => $advanceGiven,
                'approved_expenses' => $approvedExpenses,
                'cash_returned' => $cashReturned,
                'advance_balance' => $advanceBalance,
                'wages_earned' => $wagesEarned,
                'salary_paid' => $salaryPaid,
                'salary_balance' => $salaryBalance,
                'adjustments' => $adjustments,
                'total_paid' => $totalPaid,
                'settlement_date' => now()->toDateString(),
                'notes' => $data['notes'] ?? null,
                'status' => 'pending',
            ]);

            AuditLog::create([
                'user_id' => request()->user()->id,
                'table_name' => 'employee_settlements',
                'record_id' => $settlement->id,
                'action' => 'create',
                'new_values' => $settlement->toArray(),
                'description' => "Settlement created for {$employee->name}: #{$settlementNumber}",
            ]);

            return $settlement->load('employee:id,name,employee_code');
        });
    }

    public function show(EmployeeSettlement $settlement): EmployeeSettlement
    {
        return $settlement->load('employee:id,name,employee_code');
    }

    public function complete(EmployeeSettlement $settlement, array $data = []): EmployeeSettlement
    {
        if ($settlement->status !== 'pending') {
            throw new \InvalidArgumentException('Only pending settlements can be completed.');
        }

        return DB::transaction(function () use ($settlement, $data) {
            $employee = Employee::findOrFail($settlement->employee_id);
            $accountId = $data['account_id'] ?? null;

            if (empty($accountId)) {
                $cashAccount = Account::where('account_type', 'cash')->first();
                if ($cashAccount) {
                    $accountId = $cashAccount->id;
                }
            }

            if ($settlement->total_paid > 0) {
                if ($accountId) {
                    $account = Account::findOrFail($accountId);
                    $account->decrement('current_balance', $settlement->total_paid);
                }

                $txnNumber = 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

                Transaction::create([
                    'transaction_number' => $txnNumber,
                    'transaction_date' => now()->toDateString(),
                    'transaction_type' => 'settlement',
                    'direction' => 'out',
                    'amount' => $settlement->total_paid,
                    'account_id' => $accountId,
                    'employee_id' => $employee->id,
                    'reference_type' => 'employee_settlements',
                    'reference_id' => $settlement->id,
                    'description' => "Settlement payment #{$settlement->settlement_number} for {$employee->name}",
                    'status' => 'active',
                ]);
            }

            if ($settlement->cash_returned > 0) {
                if ($accountId) {
                    $account = Account::findOrFail($accountId);
                    $account->increment('current_balance', $settlement->cash_returned);
                }

                $txnNumber = 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

                Transaction::create([
                    'transaction_number' => $txnNumber,
                    'transaction_date' => now()->toDateString(),
                    'transaction_type' => 'receipt',
                    'direction' => 'in',
                    'amount' => $settlement->cash_returned,
                    'account_id' => $accountId,
                    'employee_id' => $employee->id,
                    'reference_type' => 'employee_settlements',
                    'reference_id' => $settlement->id,
                    'description' => "Cash returned from {$employee->name} in settlement #{$settlement->settlement_number}",
                    'status' => 'active',
                ]);
            }

            $settlement->update(['status' => 'completed']);

            AuditLog::create([
                'user_id' => request()->user()->id,
                'table_name' => 'employee_settlements',
                'record_id' => $settlement->id,
                'action' => 'approve',
                'old_values' => ['status' => 'pending'],
                'new_values' => ['status' => 'completed'],
                'description' => "Settlement completed: #{$settlement->settlement_number}",
            ]);

            return $settlement->fresh('employee');
        });
    }

    public function reverse(EmployeeSettlement $settlement): EmployeeSettlement
    {
        if ($settlement->status !== 'completed') {
            throw new \InvalidArgumentException('Only completed settlements can be reversed.');
        }

        return DB::transaction(function () use ($settlement) {
            $employee = Employee::findOrFail($settlement->employee_id);

            $originalTransactions = Transaction::where('reference_type', 'employee_settlements')
                ->where('reference_id', $settlement->id)
                ->where('status', 'active')
                ->get();

            foreach ($originalTransactions as $originalTxn) {
                $reversalDirection = $originalTxn->direction === 'in' ? 'out' : 'in';
                $txnNumber = 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

                Transaction::create([
                    'transaction_number' => $txnNumber,
                    'transaction_date' => now()->toDateString(),
                    'transaction_type' => 'reversal',
                    'direction' => $reversalDirection,
                    'amount' => $originalTxn->amount,
                    'account_id' => $originalTxn->account_id,
                    'employee_id' => $employee->id,
                    'reference_type' => 'employee_settlements',
                    'reference_id' => $settlement->id,
                    'description' => "Reversal of settlement #{$settlement->settlement_number}",
                    'status' => 'active',
                    'reversal_of_transaction_id' => $originalTxn->id,
                ]);

                $originalTxn->update(['status' => 'reversed']);

                if ($originalTxn->account_id) {
                    $account = Account::find($originalTxn->account_id);
                    if ($account) {
                        if ($originalTxn->direction === 'out') {
                            $account->increment('current_balance', $originalTxn->amount);
                        } else {
                            $account->decrement('current_balance', $originalTxn->amount);
                        }
                    }
                }
            }

            $settlement->update(['status' => 'reversed']);

            AuditLog::create([
                'user_id' => request()->user()->id,
                'table_name' => 'employee_settlements',
                'record_id' => $settlement->id,
                'action' => 'reverse',
                'old_values' => ['status' => 'completed'],
                'new_values' => ['status' => 'reversed'],
                'description' => "Settlement reversed: #{$settlement->settlement_number}",
            ]);

            return $settlement->fresh('employee');
        });
    }

    private function generateSettlementNumber(): string
    {
        $prefix = 'STL-' . now()->format('Ym') . '-';

        $lastSettlement = EmployeeSettlement::withoutGlobalScopes()
            ->where('settlement_number', 'like', $prefix . '%')
            ->orderByDesc('settlement_number')
            ->first();

        if ($lastSettlement) {
            $lastSeq = (int) substr($lastSettlement->settlement_number, strlen($prefix));
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
    }

    private function calculateWagesForPeriod(Employee $employee, string $periodStart, string $periodEnd): int
    {
        $presentDays = EmployeeAttendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$periodStart, $periodEnd])
            ->where('attendance_status', 'present')
            ->count();

        $halfDays = EmployeeAttendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$periodStart, $periodEnd])
            ->where('attendance_status', 'half_day')
            ->count();

        $daysWorked = $presentDays + ($halfDays * 0.5);

        return match ($employee->salary_type) {
            'daily' => (int) round($daysWorked * $employee->daily_rate),
            'weekly' => (int) round(($daysWorked / 7) * $employee->weekly_rate),
            'monthly' => (int) round(($daysWorked / 30) * $employee->monthly_salary),
            default => 0,
        };
    }
}

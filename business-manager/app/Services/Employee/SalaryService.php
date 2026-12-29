<?php

namespace App\Services\Employee;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSalaryRecord;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SalaryService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = EmployeeSalaryRecord::with('employee:id,name,employee_code');

        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['period_start'])) {
            $query->where('period_start', '>=', $filters['period_start']);
        }

        if (!empty($filters['period_end'])) {
            $query->where('period_end', '<=', $filters['period_end']);
        }

        return $query->orderByDesc('period_end')
            ->paginate($filters['per_page'] ?? 20);
    }

    public function calculate(array $data): EmployeeSalaryRecord
    {
        $employee = Employee::findOrFail($data['employee_id']);

        $periodStart = $data['period_start'];
        $periodEnd = $data['period_end'];
        $projectId = $data['project_id'] ?? null;

        $attendanceQuery = EmployeeAttendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$periodStart, $periodEnd]);

        if ($projectId) {
            $attendanceQuery->where('project_id', $projectId);
        }

        $attendance = $attendanceQuery->get();

        $presentDays = $attendance->where('attendance_status', 'present')->count();
        $halfDays = $attendance->where('attendance_status', 'half_day')->count();
        $daysWorked = $presentDays + ($halfDays * 0.5);

        $overtimeHours = $attendance->sum('overtime_hours') ?? 0;

        $grossAmount = $this->calculateGross($employee, $daysWorked, $periodStart, $periodEnd);

        $bonusAmount = $data['bonus_amount'] ?? 0;
        $deductionAmount = $data['deduction_amount'] ?? 0;
        $netAmount = $grossAmount + $bonusAmount - $deductionAmount;

        return EmployeeSalaryRecord::create([
            'employee_id' => $employee->id,
            'project_id' => $projectId,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'salary_type' => $employee->salary_type,
            'days_worked' => $daysWorked,
            'rate' => $this->getRate($employee),
            'gross_amount' => $grossAmount,
            'bonus_amount' => $bonusAmount,
            'deduction_amount' => $deductionAmount,
            'net_amount' => $netAmount,
            'status' => 'calculated',
        ]);
    }

    public function pay(array $data): EmployeeSalaryRecord
    {
        return DB::transaction(function () use ($data) {
            $record = EmployeeSalaryRecord::where('status', 'calculated')
                ->findOrFail($data['salary_record_id']);

            $employee = Employee::findOrFail($record->employee_id);

            $accountId = $data['account_id'] ?? null;
            if (empty($accountId)) {
                $cashAccount = Account::where('account_type', 'cash')->first();
                if ($cashAccount) {
                    $accountId = $cashAccount->id;
                }
            }
            if ($accountId) {
                $account = Account::findOrFail($accountId);
                $account->decrement('current_balance', $record->net_amount);
            }

            $transactionNumber = 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

            $transaction = Transaction::create([
                'transaction_number' => $transactionNumber,
                'transaction_date' => now()->toDateString(),
                'transaction_type' => 'salary',
                'direction' => 'out',
                'amount' => $record->net_amount,
                'account_id' => $accountId,
                'project_id' => $record->project_id,
                'employee_id' => $employee->id,
                'reference_type' => 'employee_salary_records',
                'reference_id' => $record->id,
                'description' => "Salary payment for {$employee->name} ({$record->period_start} to {$record->period_end})",
                'status' => 'active',
            ]);

            $record->update(['status' => 'paid']);

            AuditLog::create([
                'user_id' => request()->user()->id,
                'table_name' => 'employee_salary_records',
                'record_id' => $record->id,
                'action' => 'update',
                'old_values' => ['status' => 'calculated'],
                'new_values' => ['status' => 'paid', 'transaction_id' => $transaction->id],
                'description' => "Salary paid: {$record->net_amount} paise for {$employee->name}",
            ]);

            return $record->fresh('employee');
        });
    }

    public function getSalarySummary(Employee $employee): array
    {
        $records = EmployeeSalaryRecord::where('employee_id', $employee->id);

        $totalEarned = (clone $records)->sum('net_amount');
        $totalPaid = (clone $records)->where('status', 'paid')->sum('net_amount');
        $outstanding = $totalEarned - $totalPaid;

        $latestRecord = (clone $records)->orderByDesc('period_end')->first();

        return [
            'employee_id' => $employee->id,
            'employee_name' => $employee->name,
            'salary_type' => $employee->salary_type,
            'current_rate' => $this->getRate($employee),
            'total_earned' => $totalEarned,
            'total_paid' => $totalPaid,
            'outstanding' => $outstanding,
            'last_period_end' => $latestRecord?->period_end?->toDateString(),
            'records_count' => (clone $records)->count(),
        ];
    }

    private function calculateGross(Employee $employee, float $daysWorked, string $periodStart, string $periodEnd): int
    {
        return match ($employee->salary_type) {
            'daily' => (int) round($daysWorked * $employee->daily_rate),
            'weekly' => $this->calculateWeeklyGross($employee, $daysWorked, $periodStart, $periodEnd),
            'monthly' => $this->calculateMonthlyGross($employee, $daysWorked, $periodStart, $periodEnd),
            default => 0,
        };
    }

    private function calculateWeeklyGross(Employee $employee, float $daysWorked, string $periodStart, string $periodEnd): int
    {
        $totalDays = max(1, now()->parse($periodStart)->diffInDays(now()->parse($periodEnd)) + 1);
        $weeks = $totalDays / 7;

        $expectedWorkDays = $totalDays;
        $ratio = $expectedWorkDays > 0 ? $daysWorked / $expectedWorkDays : 0;

        return (int) round($weeks * $employee->weekly_rate * $ratio);
    }

    private function calculateMonthlyGross(Employee $employee, float $daysWorked, string $periodStart, string $periodEnd): int
    {
        $start = now()->parse($periodStart);
        $end = now()->parse($periodEnd);
        $totalDaysInPeriod = $start->diffInDays($end) + 1;

        $totalWorkingDays = $totalDaysInPeriod;

        if ($totalWorkingDays <= 0) {
            return 0;
        }

        return (int) round(($daysWorked / $totalWorkingDays) * $employee->monthly_salary);
    }

    private function getRate(Employee $employee): int
    {
        return match ($employee->salary_type) {
            'daily' => $employee->daily_rate,
            'weekly' => $employee->weekly_rate,
            'monthly' => $employee->monthly_salary,
            default => 0,
        };
    }
}

<?php

namespace App\Services\Employee;

use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeExpense;
use App\Models\EmployeeSalaryRecord;
use App\Models\EmployeeSettlement;
use App\Models\ProjectEmployee;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EmployeeService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Employee::query();

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (!empty($filters['salary_type'])) {
            $query->where('salary_type', $filters['salary_type']);
        }

        $query->orderBy('name');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): Employee
    {
        if (empty($data['employee_code'])) {
            $data['employee_code'] = $this->generateEmployeeCode();
        }

        return Employee::create($data);
    }

    public function update(Employee $employee, array $data): Employee
    {
        $employee->update($data);
        return $employee->fresh();
    }

    public function delete(Employee $employee): void
    {
        $employee->delete();
    }

    public function getProjects(Employee $employee): Collection
    {
        return ProjectEmployee::where('employee_id', $employee->id)
            ->with('project')
            ->get();
    }

    public function getSummary(Employee $employee): array
    {
        $totalAdvances = EmployeeAdvance::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->sum('amount');

        $approvedExpenses = EmployeeExpense::where('employee_id', $employee->id)
            ->where('approval_status', 'approved')
            ->sum('amount');

        $cashReturned = \App\Models\Transaction::where('employee_id', $employee->id)
            ->where('direction', 'in')
            ->where('status', 'active')
            ->whereIn('transaction_type', ['advance', 'receipt', 'cash_return'])
            ->sum('amount');

        $totalSalaryPaid = EmployeeSalaryRecord::where('employee_id', $employee->id)
            ->where('status', 'paid')
            ->sum('net_amount');

        $advanceOutstanding = $totalAdvances - $approvedExpenses - $cashReturned;

        // Calculate wages earned from attendance records + employee rate
        $wagesEarned = $this->calculateWagesFromAttendance($employee);

        $salaryBalance = $wagesEarned - $totalSalaryPaid;

        // Attendance stats
        $presentDays = \App\Models\EmployeeAttendance::where('employee_id', $employee->id)
            ->where('attendance_status', 'present')
            ->count();
        $halfDays = \App\Models\EmployeeAttendance::where('employee_id', $employee->id)
            ->where('attendance_status', 'half_day')
            ->count();
        $totalDaysWorked = $presentDays + ($halfDays * 0.5);
        $totalOvertimeHours = (float) \App\Models\EmployeeAttendance::where('employee_id', $employee->id)
            ->sum('overtime_hours');

        return [
            'total_advances' => $totalAdvances,
            'approved_expenses' => $approvedExpenses,
            'cash_returned' => $cashReturned,
            'advance_outstanding' => $advanceOutstanding,
            'total_salary_paid' => $totalSalaryPaid,
            'wages_earned' => $wagesEarned,
            'salary_balance' => $salaryBalance,
            'total_days_worked' => $totalDaysWorked,
            'total_overtime_hours' => $totalOvertimeHours,
        ];
    }

    public function calculateWagesFromAttendance(Employee $employee): int
    {
        $presentDays = \App\Models\EmployeeAttendance::where('employee_id', $employee->id)
            ->where('attendance_status', 'present')
            ->count();

        $halfDays = \App\Models\EmployeeAttendance::where('employee_id', $employee->id)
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

    public function getAdvances(Employee $employee, array $filters): LengthAwarePaginator
    {
        $query = EmployeeAdvance::where('employee_id', $employee->id);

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

    public function getExpenses(Employee $employee, array $filters): LengthAwarePaginator
    {
        $query = EmployeeExpense::where('employee_id', $employee->id);

        if (!empty($filters['approval_status'])) {
            $query->where('approval_status', $filters['approval_status']);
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

    public function getSalary(Employee $employee, array $filters): LengthAwarePaginator
    {
        $query = EmployeeSalaryRecord::where('employee_id', $employee->id);

        if (!empty($filters['date_from'])) {
            $query->where('period_start', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('period_end', '<=', $filters['date_to']);
        }

        $query->orderByDesc('period_start');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function getSettlements(Employee $employee, array $filters): LengthAwarePaginator
    {
        $query = EmployeeSettlement::where('employee_id', $employee->id);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('settlement_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('settlement_date', '<=', $filters['date_to']);
        }

        $query->orderByDesc('settlement_date');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    protected function generateEmployeeCode(): string
    {
        $lastEmployee = Employee::withoutGlobalScopes()
            ->where('user_id', request()->user()->id)
            ->where('employee_code', 'like', 'EMP-%')
            ->orderByDesc('employee_code')
            ->first();

        if ($lastEmployee && preg_match('/EMP-(\d+)/', $lastEmployee->employee_code, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        } else {
            $nextNumber = 1;
        }

        return 'EMP-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }
}

<?php

namespace App\Services\Employee;

use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeExpense;
use App\Models\EmployeeSalaryRecord;
use App\Models\ProjectEmployee;
use App\Models\Transaction;

class EmployeeFinancialService
{
    public function calculateAdvanceOutstanding(Employee $employee): array
    {
        $totalCashGiven = (int) EmployeeAdvance::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->sum('amount');

        $approvedExpenses = (int) EmployeeExpense::where('employee_id', $employee->id)
            ->where('approval_status', 'approved')
            ->where('payment_source', 'employee_advance')
            ->sum('amount');

        $cashReturned = (int) Transaction::where('employee_id', $employee->id)
            ->where('transaction_type', 'cash_return')
            ->where('direction', 'in')
            ->where('status', 'active')
            ->sum('amount');

        $outstanding = $totalCashGiven - $approvedExpenses - $cashReturned;

        return [
            'total_cash_given' => $totalCashGiven,
            'approved_expenses' => $approvedExpenses,
            'cash_returned' => $cashReturned,
            'outstanding' => $outstanding,
        ];
    }

    public function calculateSalaryPayable(Employee $employee, ?string $periodStart = null, ?string $periodEnd = null): array
    {
        $salaryQuery = EmployeeSalaryRecord::where('employee_id', $employee->id)
            ->whereIn('status', ['paid', 'calculated']);

        if ($periodStart) {
            $salaryQuery->where('period_start', '>=', $periodStart);
        }
        if ($periodEnd) {
            $salaryQuery->where('period_end', '<=', $periodEnd);
        }

        $earnedWages = (int) $salaryQuery->sum('net_amount');

        $paymentQuery = Transaction::where('employee_id', $employee->id)
            ->where('transaction_type', 'salary')
            ->where('direction', 'out')
            ->where('status', 'active');

        if ($periodStart) {
            $paymentQuery->where('transaction_date', '>=', $periodStart);
        }
        if ($periodEnd) {
            $paymentQuery->where('transaction_date', '<=', $periodEnd);
        }

        $salaryPayments = (int) $paymentQuery->sum('amount');

        $outstanding = $earnedWages - $salaryPayments;

        return [
            'earned_wages' => $earnedWages,
            'salary_payments' => $salaryPayments,
            'outstanding' => $outstanding,
        ];
    }

    public function getEmployeeSummary(Employee $employee): array
    {
        $advanceOutstanding = $this->calculateAdvanceOutstanding($employee);
        $salaryPayable = $this->calculateSalaryPayable($employee);

        $totalProjects = (int) ProjectEmployee::where('employee_id', $employee->id)->count();
        $activeProjects = (int) ProjectEmployee::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->count();

        $totalDaysWorked = (float) EmployeeAttendance::where('employee_id', $employee->id)
            ->where('attendance_status', 'present')
            ->count();

        $halfDays = (float) EmployeeAttendance::where('employee_id', $employee->id)
            ->where('attendance_status', 'half_day')
            ->count();

        $totalDaysWorked += $halfDays * 0.5;

        $totalOvertimeHours = (float) EmployeeAttendance::where('employee_id', $employee->id)
            ->sum('overtime_hours');

        return [
            'employee_id' => $employee->id,
            'employee_name' => $employee->name,
            'advance_outstanding' => $advanceOutstanding,
            'salary_payable' => $salaryPayable,
            'total_projects' => $totalProjects,
            'active_projects' => $activeProjects,
            'attendance' => [
                'total_days_worked' => $totalDaysWorked,
                'total_overtime_hours' => $totalOvertimeHours,
            ],
        ];
    }
}

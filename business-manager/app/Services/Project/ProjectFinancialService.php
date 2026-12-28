<?php

namespace App\Services\Project;

use App\Models\CustomerPayment;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeExpense;
use App\Models\Expense;
use App\Models\Project;
use App\Models\ProjectContract;
use App\Models\ProjectEmployee;
use App\Models\ProjectTask;

class ProjectFinancialService
{
    public function calculateProjectValue(Project $project): int
    {
        $contractAmount = ProjectContract::where('project_id', $project->id)
            ->where('status', 'approved')
            ->orderByDesc('version_number')
            ->value('agreed_amount') ?? 0;

        $additionalWorkValue = ProjectTask::where('project_id', $project->id)
            ->where('is_additional_work', true)
            ->where('customer_approved', true)
            ->sum('total_amount');

        return (int) $contractAmount + (int) $additionalWorkValue;
    }

    public function calculateCustomerReceived(Project $project): int
    {
        return (int) CustomerPayment::where('project_id', $project->id)
            ->where('status', 'confirmed')
            ->sum('amount');
    }

    public function calculateCustomerOutstanding(Project $project): int
    {
        return $this->calculateProjectValue($project) - $this->calculateCustomerReceived($project);
    }

    public function calculateProjectExpenses(Project $project): int
    {
        $directExpenses = (int) Expense::where('project_id', $project->id)
            ->where('status', 'active')
            ->sum('amount');

        $employeeExpenses = (int) EmployeeExpense::where('project_id', $project->id)
            ->where('approval_status', 'approved')
            ->where('payment_source', '!=', 'employee_advance')
            ->sum('amount');

        $labourCosts = (int) ProjectEmployee::where('project_id', $project->id)
            ->sum('agreed_labour_amount');

        return $directExpenses + $employeeExpenses + $labourCosts;
    }

    public function calculateEstimatedProfit(Project $project): int
    {
        return $this->calculateProjectValue($project) - $this->calculateProjectExpenses($project);
    }

    public function getProjectProfitReport(Project $project): array
    {
        $contractAmount = (int) (ProjectContract::where('project_id', $project->id)
            ->where('status', 'approved')
            ->orderByDesc('version_number')
            ->value('agreed_amount') ?? 0);

        $additionalWorkValue = (int) ProjectTask::where('project_id', $project->id)
            ->where('is_additional_work', true)
            ->where('customer_approved', true)
            ->sum('total_amount');

        $totalProjectValue = $contractAmount + $additionalWorkValue;

        $materialExpenses = (int) Expense::where('project_id', $project->id)
            ->where('status', 'active')
            ->where('category', 'material')
            ->sum('amount');

        $labourCosts = (int) ProjectEmployee::where('project_id', $project->id)
            ->sum('agreed_labour_amount');

        $otherExpenses = (int) Expense::where('project_id', $project->id)
            ->where('status', 'active')
            ->where('category', '!=', 'material')
            ->sum('amount');

        $approvedEmployeeExpenses = (int) EmployeeExpense::where('project_id', $project->id)
            ->where('approval_status', 'approved')
            ->where('payment_source', '!=', 'employee_advance')
            ->sum('amount');

        $totalExpenses = $materialExpenses + $labourCosts + $otherExpenses + $approvedEmployeeExpenses;

        $estimatedProfit = $totalProjectValue - $totalExpenses;
        $profitPercentage = $totalProjectValue > 0
            ? round(($estimatedProfit / $totalProjectValue) * 100, 2)
            : 0;

        $customerPaymentsReceived = (int) CustomerPayment::where('project_id', $project->id)
            ->where('status', 'confirmed')
            ->sum('amount');

        $customerOutstanding = $totalProjectValue - $customerPaymentsReceived;

        $advanceGivenToEmployees = (int) EmployeeAdvance::where('project_id', $project->id)
            ->where('status', 'active')
            ->sum('amount');

        $allApprovedEmployeeExpenses = (int) EmployeeExpense::where('project_id', $project->id)
            ->where('approval_status', 'approved')
            ->sum('amount');

        return [
            'contract_amount' => $contractAmount,
            'additional_work_value' => $additionalWorkValue,
            'total_project_value' => $totalProjectValue,
            'material_expenses' => $materialExpenses,
            'labour_costs' => $labourCosts,
            'other_expenses' => $otherExpenses + $approvedEmployeeExpenses,
            'total_expenses' => $totalExpenses,
            'estimated_profit' => $estimatedProfit,
            'profit_percentage' => $profitPercentage,
            'customer_payments_received' => $customerPaymentsReceived,
            'customer_outstanding' => $customerOutstanding,
            'advance_given_to_employees' => $advanceGivenToEmployees,
            'approved_employee_expenses' => $allApprovedEmployeeExpenses,
        ];
    }
}

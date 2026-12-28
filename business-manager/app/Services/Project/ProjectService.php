<?php

namespace App\Services\Project;

use App\Models\Building;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\Project;
use App\Models\ProjectEmployee;
use App\Models\ProjectTask;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Project::query()
            ->with(['customer:id,name,mobile', 'building:id,building_name']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }
        if (!empty($filters['building_id'])) {
            $query->where('building_id', $filters['building_id']);
        }
        if (!empty($filters['work_type'])) {
            $query->where('work_type', $filters['work_type']);
        }
        if (!empty($filters['project_type'])) {
            $query->where('project_type', $filters['project_type']);
        }
        if (!empty($filters['start_date_from'])) {
            $query->where('start_date', '>=', $filters['start_date_from']);
        }
        if (!empty($filters['start_date_to'])) {
            $query->where('start_date', '<=', $filters['start_date_to']);
        }
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('project_name', 'like', "%{$search}%")
                  ->orWhere('project_code', 'like', "%{$search}%");
            });
        }

        $query->orderBy('created_at', 'desc');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): Project
    {
        Customer::findOrFail($data['customer_id']);

        if (!empty($data['building_id'])) {
            $building = Building::findOrFail($data['building_id']);
            if ($building->customer_id !== $data['customer_id']) {
                throw new \InvalidArgumentException('Building does not belong to the specified customer.');
            }
        }

        return Project::create($data);
    }

    public function update(Project $project, array $data): Project
    {
        if (!empty($data['customer_id'])) {
            Customer::findOrFail($data['customer_id']);
        }
        if (!empty($data['building_id'])) {
            $building = Building::findOrFail($data['building_id']);
            $customerId = $data['customer_id'] ?? $project->customer_id;
            if ($building->customer_id !== $customerId) {
                throw new \InvalidArgumentException('Building does not belong to the specified customer.');
            }
        }

        $project->update($data);
        return $project->fresh();
    }

    public function delete(Project $project): void
    {
        $project->delete();
    }

    public function updateStatus(Project $project, string $status): Project
    {
        $validTransitions = [
            'planning' => ['in_progress', 'cancelled'],
            'in_progress' => ['on_hold', 'completed', 'cancelled'],
            'on_hold' => ['in_progress', 'cancelled'],
            'completed' => [],
            'cancelled' => [],
        ];

        $allowed = $validTransitions[$project->status] ?? [];
        if (!in_array($status, $allowed)) {
            throw new \InvalidArgumentException(
                "Cannot transition from '{$project->status}' to '{$status}'."
            );
        }

        if ($status === 'completed') {
            $project->actual_completion_date = now()->toDateString();
        }

        $project->status = $status;
        $project->save();

        return $project->fresh();
    }

    public function getSummary(Project $project): array
    {
        $contractAmount = $project->contract_amount;

        $approvedAdditionalWork = ProjectTask::withoutGlobalScopes()
            ->where('project_id', $project->id)
            ->where('is_additional_work', true)
            ->where('customer_approved', true)
            ->sum('total_amount');

        $totalProjectValue = $contractAmount + $approvedAdditionalWork;

        $totalPayments = CustomerPayment::withoutGlobalScopes()
            ->where('project_id', $project->id)
            ->where('status', 'confirmed')
            ->sum('amount');

        $totalExpenses = Expense::withoutGlobalScopes()
            ->where('project_id', $project->id)
            ->where('status', 'active')
            ->sum('amount');

        $customerOutstanding = $totalProjectValue - $totalPayments;
        $estimatedProfit = $totalProjectValue - $totalExpenses;

        return [
            'project_id' => $project->id,
            'project_name' => $project->project_name,
            'contract_amount' => $contractAmount,
            'approved_additional_work' => $approvedAdditionalWork,
            'total_project_value' => $totalProjectValue,
            'total_payments_received' => $totalPayments,
            'customer_outstanding' => $customerOutstanding,
            'total_expenses' => $totalExpenses,
            'estimated_profit' => $estimatedProfit,
            'progress_percentage' => $project->progress_percentage,
            'status' => $project->status,
        ];
    }

    public function getPayments(Project $project, int $perPage = 20): LengthAwarePaginator
    {
        return CustomerPayment::withoutGlobalScopes()
            ->where('project_id', $project->id)
            ->where('user_id', request()->user()->id)
            ->orderBy('payment_date', 'desc')
            ->paginate($perPage);
    }

    public function getExpenses(Project $project, int $perPage = 20): LengthAwarePaginator
    {
        return Expense::withoutGlobalScopes()
            ->where('project_id', $project->id)
            ->where('user_id', request()->user()->id)
            ->orderBy('expense_date', 'desc')
            ->paginate($perPage);
    }

    public function getTasks(Project $project, int $perPage = 20): LengthAwarePaginator
    {
        return ProjectTask::withoutGlobalScopes()
            ->where('project_id', $project->id)
            ->where('user_id', request()->user()->id)
            ->with('assignedEmployee:id,name')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function getEmployees(Project $project): \Illuminate\Database\Eloquent\Collection
    {
        return ProjectEmployee::withoutGlobalScopes()
            ->where('project_id', $project->id)
            ->where('user_id', request()->user()->id)
            ->with('employee:id,name,mobile,role')
            ->get();
    }

    public function getProfitReport(Project $project): array
    {
        $summary = $this->getSummary($project);

        $expensesByCategory = Expense::withoutGlobalScopes()
            ->where('project_id', $project->id)
            ->where('status', 'active')
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->pluck('total', 'category')
            ->toArray();

        $labourCost = ProjectEmployee::withoutGlobalScopes()
            ->where('project_id', $project->id)
            ->sum('agreed_labour_amount');

        $totalTasks = ProjectTask::withoutGlobalScopes()
            ->where('project_id', $project->id)
            ->count();

        $completedTasks = ProjectTask::withoutGlobalScopes()
            ->where('project_id', $project->id)
            ->where('status', 'completed')
            ->count();

        return array_merge($summary, [
            'expenses_by_category' => $expensesByCategory,
            'labour_cost' => $labourCost,
            'total_tasks' => $totalTasks,
            'completed_tasks' => $completedTasks,
            'profit_margin' => $summary['total_project_value'] > 0
                ? round(($summary['estimated_profit'] / $summary['total_project_value']) * 100, 2)
                : 0,
        ]);
    }
}

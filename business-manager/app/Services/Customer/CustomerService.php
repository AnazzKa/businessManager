<?php

namespace App\Services\Customer;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CustomerService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Customer::query();

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        $query->withCount(['buildings', 'projects']);

        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDir = $filters['sort_dir'] ?? 'desc';
        $query->orderBy($sortBy, $sortDir);

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): Customer
    {
        return Customer::create($data);
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);
        return $customer->fresh();
    }

    public function delete(Customer $customer): void
    {
        $customer->delete();
    }

    public function getBuildings(Customer $customer): Collection
    {
        return $customer->buildings()->withCount('projects')->get();
    }

    public function getProjects(Customer $customer): Collection
    {
        return $customer->projects()->get();
    }

    public function getPayments(Customer $customer, array $filters = []): LengthAwarePaginator
    {
        $query = $customer->payments();

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate('payment_date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate('payment_date', '<=', $filters['end_date']);
        }

        if (!empty($filters['payment_type'])) {
            $query->where('payment_type', $filters['payment_type']);
        }

        $query->orderBy('payment_date', 'desc');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function getStatement(Customer $customer, array $filters = []): array
    {
        $projectsQuery = $customer->projects();

        if (!empty($filters['project_id'])) {
            $projectsQuery->where('id', $filters['project_id']);
        }

        $projects = $projectsQuery->get();
        $projectSummaries = [];

        foreach ($projects as $project) {
            $paymentsQuery = CustomerPayment::where('customer_id', $customer->id)
                ->where('project_id', $project->id)
                ->where('status', 'confirmed');

            if (!empty($filters['start_date'])) {
                $paymentsQuery->whereDate('payment_date', '>=', $filters['start_date']);
            }
            if (!empty($filters['end_date'])) {
                $paymentsQuery->whereDate('payment_date', '<=', $filters['end_date']);
            }

            $totalPaid = $paymentsQuery->sum('amount');

            $approvedAdditional = $project->tasks()
                ->where('is_additional_work', true)
                ->where('customer_approved', true)
                ->sum('total_amount');

            $projectValue = $project->contract_amount + $approvedAdditional;
            $outstanding = $projectValue - $totalPaid;

            $projectSummaries[] = [
                'project_id' => $project->id,
                'project_name' => $project->project_name,
                'project_code' => $project->project_code,
                'status' => $project->status,
                'contract_amount' => $project->contract_amount,
                'approved_additional_work' => $approvedAdditional,
                'project_value' => $projectValue,
                'total_paid' => $totalPaid,
                'outstanding' => $outstanding,
            ];
        }

        $totalProjectValue = array_sum(array_column($projectSummaries, 'project_value'));
        $totalPaid = array_sum(array_column($projectSummaries, 'total_paid'));
        $totalOutstanding = array_sum(array_column($projectSummaries, 'outstanding'));

        return [
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
            ],
            'summary' => [
                'total_project_value' => $totalProjectValue,
                'total_paid' => $totalPaid,
                'total_outstanding' => $totalOutstanding,
            ],
            'projects' => $projectSummaries,
        ];
    }
}

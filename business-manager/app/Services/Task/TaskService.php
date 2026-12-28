<?php

namespace App\Services\Task;

use App\Models\Project;
use App\Models\ProjectTask;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TaskService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = ProjectTask::query()->with([
            'project:id,project_name,project_code',
            'assignedEmployee:id,name',
        ]);

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['is_additional_work'])) {
            $query->where('is_additional_work', (bool) $filters['is_additional_work']);
        }
        if (!empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }
        if (!empty($filters['search'])) {
            $query->where('task_name', 'like', "%{$filters['search']}%");
        }

        $query->orderBy('created_at', 'desc');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): ProjectTask
    {
        Project::findOrFail($data['project_id']);

        if (isset($data['quantity']) && isset($data['rate'])) {
            $quantity = (float) $data['quantity'];
            $data['total_amount'] = (int) round($quantity * $data['rate']);
        }

        return ProjectTask::create($data);
    }

    public function update(ProjectTask $task, array $data): ProjectTask
    {
        $quantity = $data['quantity'] ?? $task->quantity;
        $rate = $data['rate'] ?? $task->rate;

        if ((isset($data['quantity']) || isset($data['rate'])) && $quantity && $rate) {
            $data['total_amount'] = (int) round((float) $quantity * $rate);
        }

        $task->update($data);
        return $task->fresh();
    }

    public function delete(ProjectTask $task): void
    {
        $task->delete();
    }

    public function updateStatus(ProjectTask $task, string $status): ProjectTask
    {
        if ($status === 'completed') {
            $task->completed_date = now()->toDateString();
        }

        $task->status = $status;
        $task->save();

        return $task->fresh();
    }

    public function approveAdditionalWork(ProjectTask $task): ProjectTask
    {
        if (!$task->is_additional_work) {
            throw new \InvalidArgumentException('This task is not marked as additional work.');
        }

        if ($task->customer_approved) {
            throw new \InvalidArgumentException('This additional work is already approved.');
        }

        return DB::transaction(function () use ($task) {
            $task->update(['customer_approved' => true]);

            $approvedAdditionalTotal = ProjectTask::withoutGlobalScopes()
                ->where('project_id', $task->project_id)
                ->where('is_additional_work', true)
                ->where('customer_approved', true)
                ->sum('total_amount');

            $project = $task->project;
            $baseContract = $project->contract_amount;

            // The project contract_amount stores only the base; additional work is calculated dynamically
            // No update needed to contract_amount here

            return $task->fresh();
        });
    }
}

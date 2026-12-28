<?php

namespace App\Services\Contract;

use App\Models\Project;
use App\Models\ProjectContract;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ContractService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = ProjectContract::query()->with('project:id,project_name,project_code');

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('contract_number', 'like', "%{$search}%");
            });
        }

        $query->orderBy('created_at', 'desc');

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): ProjectContract
    {
        Project::findOrFail($data['project_id']);

        $data['version_number'] = 1;

        return ProjectContract::create($data);
    }

    public function update(ProjectContract $contract, array $data): ProjectContract
    {
        if ($contract->status === 'approved' && $this->hasFinancialChanges($contract, $data)) {
            return $this->createNewVersion($contract, $data);
        }

        $contract->update($data);
        return $contract->fresh();
    }

    public function approve(ProjectContract $contract): ProjectContract
    {
        if ($contract->status !== 'draft') {
            throw new \InvalidArgumentException('Only draft contracts can be approved.');
        }

        return DB::transaction(function () use ($contract) {
            $contract->update(['status' => 'approved']);

            $contract->project->update([
                'contract_amount' => $contract->agreed_amount,
            ]);

            return $contract->fresh();
        });
    }

    public function complete(ProjectContract $contract): ProjectContract
    {
        if ($contract->status !== 'approved') {
            throw new \InvalidArgumentException('Only approved contracts can be completed.');
        }

        $contract->update(['status' => 'completed']);
        return $contract->fresh();
    }

    public function getVersions(ProjectContract $contract): \Illuminate\Database\Eloquent\Collection
    {
        return ProjectContract::withoutGlobalScopes()
            ->where('project_id', $contract->project_id)
            ->where('contract_number', $contract->contract_number)
            ->where('user_id', request()->user()->id)
            ->orderBy('version_number', 'desc')
            ->get();
    }

    private function hasFinancialChanges(ProjectContract $contract, array $data): bool
    {
        return isset($data['agreed_amount']) && $data['agreed_amount'] !== $contract->agreed_amount;
    }

    private function createNewVersion(ProjectContract $contract, array $data): ProjectContract
    {
        return DB::transaction(function () use ($contract, $data) {
            $contract->update(['status' => 'cancelled']);

            $newData = $contract->toArray();
            unset($newData['id'], $newData['created_at'], $newData['updated_at']);

            $newData = array_merge($newData, $data);
            $newData['version_number'] = $contract->version_number + 1;
            $newData['status'] = 'draft';

            return ProjectContract::create($newData);
        });
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Contract\StoreContractRequest;
use App\Http\Requests\Api\V1\Contract\UpdateContractRequest;
use App\Http\Resources\Api\V1\ProjectContractResource;
use App\Models\ProjectContract;
use App\Services\Contract\ContractService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContractController extends BaseController
{
    public function __construct(private ContractService $contractService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $contracts = $this->contractService->list($request->all());

        return $this->paginatedResponse(
            $contracts->through(fn ($c) => new ProjectContractResource($c)),
            'Contracts retrieved'
        );
    }

    public function store(StoreContractRequest $request): JsonResponse
    {
        try {
            $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
            $contract = $this->contractService->create($data);
            return $this->success(
                new ProjectContractResource($contract->load('project')),
                'Contract created successfully',
                201
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function show(string $id): JsonResponse
    {
        $contract = ProjectContract::with('project')->findOrFail($id);

        return $this->success(
            new ProjectContractResource($contract),
            'Contract retrieved'
        );
    }

    public function update(UpdateContractRequest $request, string $id): JsonResponse
    {
        $contract = ProjectContract::findOrFail($id);

        try {
            $contract = $this->contractService->update($contract, $request->validated());
            return $this->success(
                new ProjectContractResource($contract->load('project')),
                'Contract updated successfully'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function approve(string $id): JsonResponse
    {
        $contract = ProjectContract::findOrFail($id);

        try {
            $contract = $this->contractService->approve($contract);
            return $this->success(
                new ProjectContractResource($contract),
                'Contract approved successfully'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function complete(string $id): JsonResponse
    {
        $contract = ProjectContract::findOrFail($id);

        try {
            $contract = $this->contractService->complete($contract);
            return $this->success(
                new ProjectContractResource($contract),
                'Contract completed successfully'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function versions(string $id): JsonResponse
    {
        $contract = ProjectContract::findOrFail($id);
        $versions = $this->contractService->getVersions($contract);

        return $this->success(
            ProjectContractResource::collection($versions),
            'Contract versions retrieved'
        );
    }
}

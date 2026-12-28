<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Settlement\StoreSettlementRequest;
use App\Http\Resources\Api\V1\EmployeeSettlementResource;
use App\Models\EmployeeSettlement;
use App\Services\Settlement\SettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettlementController extends BaseController
{
    public function __construct(private SettlementService $settlementService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $settlements = $this->settlementService->list($request->all());

        return $this->paginatedResponse(
            $settlements->setCollection(
                $settlements->getCollection()->map(fn ($s) => new EmployeeSettlementResource($s))
            ),
            'Settlements retrieved'
        );
    }

    public function store(StoreSettlementRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $settlement = $this->settlementService->create($data);

        return $this->success(
            new EmployeeSettlementResource($settlement),
            'Settlement created successfully',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $settlement = EmployeeSettlement::findOrFail($id);
        $settlement = $this->settlementService->show($settlement);

        return $this->success(
            new EmployeeSettlementResource($settlement),
            'Settlement retrieved'
        );
    }

    public function complete(Request $request, string $id): JsonResponse
    {
        $settlement = EmployeeSettlement::findOrFail($id);

        try {
            $settlement = $this->settlementService->complete($settlement, $request->all());
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new EmployeeSettlementResource($settlement),
            'Settlement completed successfully'
        );
    }

    public function reverse(string $id): JsonResponse
    {
        $settlement = EmployeeSettlement::findOrFail($id);

        try {
            $settlement = $this->settlementService->reverse($settlement);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new EmployeeSettlementResource($settlement),
            'Settlement reversed successfully'
        );
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\EmployeeAdvance\StoreEmployeeAdvanceRequest;
use App\Http\Resources\Api\V1\EmployeeAdvanceResource;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Services\Employee\EmployeeAdvanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeAdvanceController extends BaseController
{
    public function __construct(private EmployeeAdvanceService $advanceService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $advances = $this->advanceService->list($request->all());

        return $this->paginatedResponse(
            $advances->through(fn ($a) => new EmployeeAdvanceResource($a)),
            'Employee advances retrieved'
        );
    }

    public function store(StoreEmployeeAdvanceRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $advance = $this->advanceService->create($data);

        return $this->success(
            new EmployeeAdvanceResource($advance->load('employee')),
            'Employee advance created successfully',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $advance = EmployeeAdvance::with('employee')->findOrFail($id);

        return $this->success(
            new EmployeeAdvanceResource($advance),
            'Employee advance retrieved'
        );
    }

    public function reverse(string $id): JsonResponse
    {
        $advance = EmployeeAdvance::findOrFail($id);

        try {
            $advance = $this->advanceService->reverse($advance);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new EmployeeAdvanceResource($advance),
            'Employee advance reversed successfully'
        );
    }

    public function advanceSummary(string $employeeId): JsonResponse
    {
        $employee = Employee::findOrFail($employeeId);
        $summary = $this->advanceService->getAdvanceSummary($employee);

        return $this->success($summary, 'Employee advance summary retrieved');
    }
}

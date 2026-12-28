<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Employee\StoreEmployeeRequest;
use App\Http\Requests\Api\V1\Employee\UpdateEmployeeRequest;
use App\Http\Resources\Api\V1\EmployeeAdvanceResource;
use App\Http\Resources\Api\V1\EmployeeExpenseResource;
use App\Http\Resources\Api\V1\EmployeeResource;
use App\Http\Resources\Api\V1\EmployeeSalaryRecordResource;
use App\Http\Resources\Api\V1\EmployeeSettlementResource;
use App\Http\Resources\Api\V1\ProjectEmployeeResource;
use App\Models\Employee;
use App\Services\Employee\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends BaseController
{
    public function __construct(private EmployeeService $employeeService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $employees = $this->employeeService->list($request->all());

        return $this->paginatedResponse(
            $employees->through(fn ($e) => new EmployeeResource($e)),
            'Employees retrieved'
        );
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $employee = $this->employeeService->create($data);

        return $this->success(
            new EmployeeResource($employee),
            'Employee created successfully',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);

        return $this->success(
            new EmployeeResource($employee),
            'Employee retrieved'
        );
    }

    public function update(UpdateEmployeeRequest $request, string $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $employee = $this->employeeService->update($employee, $request->validated());

        return $this->success(
            new EmployeeResource($employee),
            'Employee updated successfully'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $this->employeeService->delete($employee);

        return $this->success(null, 'Employee deleted successfully');
    }

    public function projects(string $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $projects = $this->employeeService->getProjects($employee);

        return $this->success(
            ProjectEmployeeResource::collection($projects),
            'Employee projects retrieved'
        );
    }

    public function summary(string $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $summary = $this->employeeService->getSummary($employee);

        return $this->success($summary, 'Employee summary retrieved');
    }

    public function advances(Request $request, string $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $advances = $this->employeeService->getAdvances($employee, $request->all());

        return $this->paginatedResponse(
            $advances->through(fn ($a) => new EmployeeAdvanceResource($a)),
            'Employee advances retrieved'
        );
    }

    public function expenses(Request $request, string $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $expenses = $this->employeeService->getExpenses($employee, $request->all());

        return $this->paginatedResponse(
            $expenses->through(fn ($e) => new EmployeeExpenseResource($e)),
            'Employee expenses retrieved'
        );
    }

    public function salary(Request $request, string $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $salaryRecords = $this->employeeService->getSalary($employee, $request->all());

        return $this->paginatedResponse(
            $salaryRecords,
            'Employee salary records retrieved'
        );
    }

    public function settlements(Request $request, string $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $settlements = $this->employeeService->getSettlements($employee, $request->all());

        return $this->paginatedResponse(
            $settlements,
            'Employee settlements retrieved'
        );
    }
}

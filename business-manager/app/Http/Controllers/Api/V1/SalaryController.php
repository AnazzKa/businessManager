<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Salary\CalculateSalaryRequest;
use App\Http\Requests\Api\V1\Salary\PaySalaryRequest;
use App\Http\Resources\Api\V1\EmployeeSalaryRecordResource;
use App\Models\Employee;
use App\Services\Employee\SalaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalaryController extends BaseController
{
    public function __construct(private SalaryService $salaryService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $records = $this->salaryService->list($request->all());

        return $this->paginatedResponse(
            $records->setCollection(
                $records->getCollection()->map(fn ($r) => new EmployeeSalaryRecordResource($r))
            ),
            'Salary records retrieved'
        );
    }

    public function calculate(CalculateSalaryRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $record = $this->salaryService->calculate($data);

        return $this->success(
            new EmployeeSalaryRecordResource($record->load('employee:id,name,employee_code')),
            'Salary calculated successfully',
            201
        );
    }

    public function pay(PaySalaryRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $record = $this->salaryService->pay($data);

        return $this->success(
            new EmployeeSalaryRecordResource($record),
            'Salary paid successfully'
        );
    }

    public function salarySummary(string $employeeId): JsonResponse
    {
        $employee = Employee::findOrFail($employeeId);
        $summary = $this->salaryService->getSalarySummary($employee);

        return $this->success($summary, 'Salary summary retrieved');
    }
}

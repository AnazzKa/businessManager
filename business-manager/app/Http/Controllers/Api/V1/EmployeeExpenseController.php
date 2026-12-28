<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\EmployeeExpense\StoreEmployeeExpenseRequest;
use App\Http\Resources\Api\V1\EmployeeExpenseResource;
use App\Models\EmployeeExpense;
use App\Services\Employee\EmployeeExpenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeExpenseController extends BaseController
{
    public function __construct(private EmployeeExpenseService $expenseService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $expenses = $this->expenseService->list($request->all());

        return $this->paginatedResponse(
            $expenses->through(fn ($e) => new EmployeeExpenseResource($e)),
            'Employee expenses retrieved'
        );
    }

    public function store(StoreEmployeeExpenseRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $expense = $this->expenseService->create($data);

        return $this->success(
            new EmployeeExpenseResource($expense->load('employee')),
            'Employee expense created successfully',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $expense = EmployeeExpense::with(['employee', 'advance'])->findOrFail($id);

        return $this->success(
            new EmployeeExpenseResource($expense),
            'Employee expense retrieved'
        );
    }

    public function approve(string $id): JsonResponse
    {
        $expense = EmployeeExpense::findOrFail($id);

        try {
            $expense = $this->expenseService->approve($expense);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new EmployeeExpenseResource($expense),
            'Employee expense approved'
        );
    }

    public function reject(string $id): JsonResponse
    {
        $expense = EmployeeExpense::findOrFail($id);

        try {
            $expense = $this->expenseService->reject($expense);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new EmployeeExpenseResource($expense),
            'Employee expense rejected'
        );
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Expense\StoreExpenseRequest;
use App\Http\Requests\Api\V1\Expense\UpdateExpenseRequest;
use App\Http\Resources\Api\V1\ExpenseResource;
use App\Models\Expense;
use App\Models\Project;
use App\Services\Expense\ExpenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpenseController extends BaseController
{
    public function __construct(private ExpenseService $expenseService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $expenses = $this->expenseService->list($request->all());

        return $this->paginatedResponse(
            $expenses->through(fn ($e) => new ExpenseResource($e)),
            'Expenses retrieved'
        );
    }

    public function store(StoreExpenseRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $expense = $this->expenseService->create($data);

        return $this->success(
            new ExpenseResource($expense),
            'Expense recorded successfully',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $expense = Expense::with(['project', 'employee', 'supplier', 'account'])->findOrFail($id);

        return $this->success(
            new ExpenseResource($expense),
            'Expense retrieved'
        );
    }

    public function update(UpdateExpenseRequest $request, string $id): JsonResponse
    {
        $expense = Expense::findOrFail($id);
        $expense = $this->expenseService->update($expense, $request->validated());

        return $this->success(
            new ExpenseResource($expense),
            'Expense updated successfully'
        );
    }

    public function reverse(string $id): JsonResponse
    {
        $expense = Expense::findOrFail($id);

        try {
            $expense = $this->expenseService->reverse($expense);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new ExpenseResource($expense),
            'Expense reversed successfully'
        );
    }

    public function categories(): JsonResponse
    {
        $categories = $this->expenseService->getCategories();

        return $this->success($categories, 'Expense categories retrieved');
    }

    public function expenseSummary(string $projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        $summary = $this->expenseService->getExpenseSummary($project);

        return $this->success($summary, 'Expense summary retrieved');
    }
}

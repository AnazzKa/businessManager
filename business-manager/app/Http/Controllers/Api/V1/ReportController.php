<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Report\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends BaseController
{
    public function __construct(private ReportService $reportService)
    {
    }

    public function dashboard(): JsonResponse
    {
        $data = $this->reportService->getDashboard();

        return $this->success($data, 'Dashboard data retrieved');
    }

    public function income(Request $request): JsonResponse
    {
        $data = $this->reportService->getIncomeReport($request->only([
            'start_date', 'end_date', 'project_id', 'customer_id',
        ]));

        return $this->success($data, 'Income report retrieved');
    }

    public function expenses(Request $request): JsonResponse
    {
        $data = $this->reportService->getExpenseReport($request->only([
            'start_date', 'end_date', 'project_id', 'category',
        ]));

        return $this->success($data, 'Expense report retrieved');
    }

    public function projects(Request $request): JsonResponse
    {
        $data = $this->reportService->getProjectReport($request->only([
            'status', 'customer_id',
        ]));

        return $this->success($data, 'Project report retrieved');
    }

    public function projectProfit(Request $request): JsonResponse
    {
        $request->validate(['project_id' => 'required|uuid']);

        $data = $this->reportService->getProjectProfitReport($request->only([
            'project_id',
        ]));

        return $this->success($data, 'Project profit report retrieved');
    }

    public function customerOutstanding(Request $request): JsonResponse
    {
        $data = $this->reportService->getCustomerOutstandingReport($request->only([
            'customer_id',
        ]));

        return $this->success($data, 'Customer outstanding report retrieved');
    }

    public function employeeAdvances(Request $request): JsonResponse
    {
        $data = $this->reportService->getEmployeeAdvanceReport($request->only([
            'start_date', 'end_date', 'employee_id',
        ]));

        return $this->success($data, 'Employee advance report retrieved');
    }

    public function employeeSettlements(Request $request): JsonResponse
    {
        $data = $this->reportService->getEmployeeSettlementReport($request->only([
            'start_date', 'end_date', 'employee_id',
        ]));

        return $this->success($data, 'Employee settlement report retrieved');
    }

    public function supplierOutstanding(Request $request): JsonResponse
    {
        $data = $this->reportService->getSupplierOutstandingReport($request->only([
            'supplier_id',
        ]));

        return $this->success($data, 'Supplier outstanding report retrieved');
    }

    public function monthlyCashflow(Request $request): JsonResponse
    {
        $data = $this->reportService->getMonthlyCashflowReport($request->only([
            'start_date', 'end_date',
        ]));

        return $this->success($data, 'Monthly cashflow report retrieved');
    }

    public function yearlySummary(Request $request): JsonResponse
    {
        $data = $this->reportService->getYearlySummary($request->only([
            'year',
        ]));

        return $this->success($data, 'Yearly summary retrieved');
    }
}

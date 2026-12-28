<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BuildingController;
use App\Http\Controllers\Api\V1\BusinessSettingController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\ContractController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\CustomerPaymentController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\EmployeeAdvanceController;
use App\Http\Controllers\Api\V1\EmployeeAttendanceController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\EmployeeExpenseController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SalaryController;
use App\Http\Controllers\Api\V1\SettlementController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Api\V1\TaskController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Auth (public, rate-limited)
    Route::middleware('throttle:auth')->group(function () {
        Route::post('auth/login', [AuthController::class, 'login']);
        Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.email');
    });

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/refresh', [AuthController::class, 'refresh']);

        // Business Settings
        Route::get('business-settings', [BusinessSettingController::class, 'show']);
        Route::put('business-settings', [BusinessSettingController::class, 'update']);

        // Customers
        Route::apiResource('customers', CustomerController::class);
        Route::get('customers/{customer}/buildings', [CustomerController::class, 'buildings']);
        Route::get('customers/{customer}/projects', [CustomerController::class, 'projects']);
        Route::get('customers/{customer}/payments', [CustomerController::class, 'payments']);
        Route::get('customers/{customer}/statement', [CustomerController::class, 'statement']);

        // Buildings
        Route::apiResource('buildings', BuildingController::class);
        Route::get('buildings/{building}/projects', [BuildingController::class, 'projects']);

        // Projects
        Route::apiResource('projects', ProjectController::class);
        Route::patch('projects/{project}/status', [ProjectController::class, 'updateStatus']);
        Route::get('projects/{project}/summary', [ProjectController::class, 'summary']);
        Route::get('projects/{project}/payments', [ProjectController::class, 'payments']);
        Route::get('projects/{project}/expenses', [ProjectController::class, 'expenses']);
        Route::get('projects/{project}/tasks', [ProjectController::class, 'tasks']);
        Route::get('projects/{project}/employees', [ProjectController::class, 'employees']);
        Route::get('projects/{project}/profit-report', [ProjectController::class, 'profitReport']);
        Route::get('projects/{project}/payment-summary', [CustomerPaymentController::class, 'paymentSummary']);
        Route::get('projects/{project}/expense-summary', [ExpenseController::class, 'expenseSummary']);

        // Contracts
        Route::apiResource('contracts', ContractController::class)->except(['destroy']);
        Route::post('contracts/{contract}/approve', [ContractController::class, 'approve']);
        Route::post('contracts/{contract}/complete', [ContractController::class, 'complete']);
        Route::get('contracts/{contract}/versions', [ContractController::class, 'versions']);

        // Tasks
        Route::apiResource('tasks', TaskController::class);
        Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus']);
        Route::post('tasks/{task}/approve-additional-work', [TaskController::class, 'approveAdditionalWork']);

        // Employees
        Route::apiResource('employees', EmployeeController::class);
        Route::get('employees/{employee}/projects', [EmployeeController::class, 'projects']);
        Route::get('employees/{employee}/summary', [EmployeeController::class, 'summary']);
        Route::get('employees/{employee}/advances', [EmployeeController::class, 'advances']);
        Route::get('employees/{employee}/expenses', [EmployeeController::class, 'expenses']);
        Route::get('employees/{employee}/salary', [EmployeeController::class, 'salary']);
        Route::get('employees/{employee}/settlements', [EmployeeController::class, 'settlements']);
        Route::get('employees/{employee}/advance-summary', [EmployeeAdvanceController::class, 'advanceSummary']);
        Route::get('employees/{employee}/salary-summary', [SalaryController::class, 'salarySummary']);

        // Employee Attendance
        Route::apiResource('employee-attendance', EmployeeAttendanceController::class)->except(['destroy']);

        // Employee Advances
        Route::apiResource('employee-advances', EmployeeAdvanceController::class)->except(['update', 'destroy']);
        Route::post('employee-advances/{employee_advance}/reverse', [EmployeeAdvanceController::class, 'reverse']);

        // Employee Expenses
        Route::apiResource('employee-expenses', EmployeeExpenseController::class)->except(['update', 'destroy']);
        Route::patch('employee-expenses/{employee_expense}/approve', [EmployeeExpenseController::class, 'approve']);
        Route::patch('employee-expenses/{employee_expense}/reject', [EmployeeExpenseController::class, 'reject']);

        // Salaries
        Route::get('salaries', [SalaryController::class, 'index']);
        Route::post('salaries/calculate', [SalaryController::class, 'calculate']);
        Route::post('salaries/pay', [SalaryController::class, 'pay']);

        // Settlements
        Route::apiResource('settlements', SettlementController::class)->except(['update', 'destroy']);
        Route::post('settlements/{settlement}/complete', [SettlementController::class, 'complete']);
        Route::post('settlements/{settlement}/reverse', [SettlementController::class, 'reverse']);

        // Customer Payments
        Route::apiResource('payments', CustomerPaymentController::class)->except(['update', 'destroy']);
        Route::post('payments/{payment}/reverse', [CustomerPaymentController::class, 'reverse']);
        Route::get('payments/{payment}/receipt', [CustomerPaymentController::class, 'receipt']);
        Route::get('customers/{customer}/payment-history', [CustomerPaymentController::class, 'paymentHistory']);

        // Suppliers
        Route::apiResource('suppliers', SupplierController::class)->except(['destroy']);
        Route::get('suppliers/{supplier}/ledger', [SupplierController::class, 'ledger']);
        Route::get('suppliers/{supplier}/outstanding', [SupplierController::class, 'outstanding']);

        // Expenses
        Route::apiResource('expenses', ExpenseController::class)->except(['destroy']);
        Route::post('expenses/{expense}/reverse', [ExpenseController::class, 'reverse']);
        Route::get('expense-categories', [ExpenseController::class, 'categories']);

        // Accounts
        Route::apiResource('accounts', AccountController::class)->except(['destroy']);
        Route::post('accounts/transfer', [AccountController::class, 'transfer']);

        // Cashbook / Transactions
        Route::get('transactions', [TransactionController::class, 'index']);
        Route::get('transactions/{transaction}', [TransactionController::class, 'show']);
        Route::get('cashbook/summary', [TransactionController::class, 'summary']);
        Route::get('cashbook/statement', [TransactionController::class, 'statement']);

        // Reports
        Route::prefix('reports')->group(function () {
            Route::get('dashboard', [ReportController::class, 'dashboard']);
            Route::get('income', [ReportController::class, 'income']);
            Route::get('expenses', [ReportController::class, 'expenses']);
            Route::get('projects', [ReportController::class, 'projects']);
            Route::get('project-profit', [ReportController::class, 'projectProfit']);
            Route::get('customer-outstanding', [ReportController::class, 'customerOutstanding']);
            Route::get('employee-advances', [ReportController::class, 'employeeAdvances']);
            Route::get('employee-settlements', [ReportController::class, 'employeeSettlements']);
            Route::get('supplier-outstanding', [ReportController::class, 'supplierOutstanding']);
            Route::get('monthly-cashflow', [ReportController::class, 'monthlyCashflow']);
            Route::get('yearly-summary', [ReportController::class, 'yearlySummary']);
        });

        // Documents
        Route::post('documents/upload', [DocumentController::class, 'upload']);
        Route::get('documents', [DocumentController::class, 'index']);
        Route::get('documents/{document}', [DocumentController::class, 'show']);
        Route::delete('documents/{document}', [DocumentController::class, 'destroy']);
        Route::get('documents/{document}/download', [DocumentController::class, 'download']);

        // Sync
        Route::post('sync/register-device', [SyncController::class, 'registerDevice']);
        Route::post('sync/push', [SyncController::class, 'push']);
        Route::get('sync/pull', [SyncController::class, 'pull']);
        Route::get('sync/bootstrap', [SyncController::class, 'bootstrap']);
        Route::get('sync/status', [SyncController::class, 'status']);
    });
});

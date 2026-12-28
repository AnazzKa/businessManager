<?php

namespace App\Services\Report;

use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSalaryRecord;
use App\Models\Expense;
use App\Models\Project;
use App\Models\Transaction;
use App\Services\Project\ProjectFinancialService;
use Carbon\Carbon;

class DashboardService
{
    public function __construct(
        private ProjectFinancialService $projectFinancialService
    ) {
    }

    public function getDashboard(): array
    {
        $userId = request()->user()->id;

        // Auto-create default accounts if user has none
        if (Account::count() === 0) {
            $defaults = [
                ['account_name' => 'Cash in Hand', 'account_type' => 'cash', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true],
                ['account_name' => 'Bank Account', 'account_type' => 'bank', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true],
                ['account_name' => 'UPI', 'account_type' => 'upi', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true],
            ];
            foreach ($defaults as $acct) {
                Account::create($acct);
            }
        }

        // Account balances
        $accounts = Account::where('is_active', true)->get();
        $cashInHand = (int) $accounts->where('account_type', 'cash')->sum('current_balance');
        $bankUpiBalance = (int) $accounts->whereIn('account_type', ['bank', 'upi'])->sum('current_balance');
        $totalLiquidBalance = $cashInHand + $bankUpiBalance;

        // Projects
        $activeProjectModels = Project::whereIn('status', ['in_progress', 'on_hold'])
            ->with('customer:id,name')
            ->get();
        $activeProjectsCount = $activeProjectModels->count();
        $completedProjects = (int) Project::where('status', 'completed')->count();

        // Active projects with financial details for the dashboard list
        $activeProjects = $activeProjectModels->take(5)->map(function ($project) {
            $totalReceived = (int) CustomerPayment::where('project_id', $project->id)
                ->where('status', 'confirmed')
                ->sum('amount');
            $contractAmount = (int) $project->contract_amount;
            $totalPending = $contractAmount - $totalReceived;
            $progress = $contractAmount > 0 ? round(($totalReceived / $contractAmount) * 100) : 0;

            return [
                'id' => $project->id,
                'project_name' => $project->project_name,
                'customer_name' => $project->customer?->name ?? 'N/A',
                'work_type' => $project->work_type ?? 'General',
                'status' => $project->status,
                'contract_amount' => $contractAmount,
                'total_received' => $totalReceived,
                'total_pending' => max(0, $totalPending),
                'progress_percentage' => min(100, $progress),
            ];
        })->values();

        // Employees
        $totalEmployees = (int) Employee::count();
        $activeEmployees = (int) Employee::where('status', 'active')->count();
        $onSiteToday = (int) EmployeeAttendance::where('attendance_date', Carbon::today()->toDateString())
            ->where('attendance_status', 'present')
            ->count();

        // Collections (payments received)
        $totalCollections = (int) CustomerPayment::where('status', 'confirmed')->sum('amount');
        $receiptCount = (int) CustomerPayment::where('status', 'confirmed')->count();
        $collectionToday = (int) CustomerPayment::where('status', 'confirmed')
            ->whereDate('payment_date', Carbon::today())
            ->sum('amount');
        $collectionThisWeek = (int) CustomerPayment::where('status', 'confirmed')
            ->whereBetween('payment_date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->sum('amount');
        $collectionThisMonth = (int) CustomerPayment::where('status', 'confirmed')
            ->whereMonth('payment_date', Carbon::now()->month)
            ->whereYear('payment_date', Carbon::now()->year)
            ->sum('amount');

        // Expenses
        $totalExpenses = (int) Expense::where('status', 'active')->sum('amount');
        $expenseToday = (int) Expense::where('status', 'active')
            ->whereDate('expense_date', Carbon::today())
            ->sum('amount');
        $expenseThisMonth = (int) Expense::where('status', 'active')
            ->whereMonth('expense_date', Carbon::now()->month)
            ->whereYear('expense_date', Carbon::now()->year)
            ->sum('amount');

        // Customer outstanding
        $customerOutstanding = 0;
        foreach ($activeProjectModels as $project) {
            $outstanding = $this->projectFinancialService->calculateCustomerOutstanding($project);
            if ($outstanding > 0) {
                $customerOutstanding += $outstanding;
            }
        }

        // Employee advances outstanding
        $pendingAdvances = (int) EmployeeAdvance::where('status', 'active')->sum('amount');
        $approvedAdvanceExpenses = (int) \App\Models\EmployeeExpense::where('approval_status', 'approved')
            ->where('payment_source', 'employee_advance')
            ->sum('amount');
        $advanceCashReturned = (int) Transaction::where('transaction_type', 'cash_return')
            ->where('direction', 'in')
            ->where('status', 'active')
            ->sum('amount');
        $employeeAdvancesOutstanding = $pendingAdvances - $approvedAdvanceExpenses - $advanceCashReturned;

        // Salary payable
        $totalSalaryPaid = (int) EmployeeSalaryRecord::where('status', 'paid')->sum('net_amount');
        $wagesEarned = (int) EmployeeSalaryRecord::sum('net_amount');
        $salaryPayable = $wagesEarned - $totalSalaryPaid;

        // Estimated profit
        $estimatedProfit = $totalCollections - $totalExpenses;

        // Recent transactions
        $recentTransactions = Transaction::with(['account'])
            ->where('status', 'active')
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(function ($txn) {
                return [
                    'id' => $txn->id,
                    'transaction_number' => $txn->transaction_number,
                    'transaction_date' => $txn->transaction_date->toDateString(),
                    'transaction_type' => $txn->transaction_type,
                    'direction' => $txn->direction,
                    'amount' => $txn->amount,
                    'payment_method' => $txn->account?->account_type ?? 'cash',
                    'description' => $txn->description,
                ];
            });

        return [
            // Balance
            'total_liquid_balance' => $totalLiquidBalance,
            'cash_in_hand' => $cashInHand,
            'bank_upi_balance' => $bankUpiBalance,

            // KPI cards
            'total_collections' => $totalCollections,
            'receipt_count' => $receiptCount,
            'total_expenses' => $totalExpenses,
            'customer_outstanding' => $customerOutstanding,
            'employee_advances_outstanding' => max(0, $employeeAdvancesOutstanding),
            'salary_payable' => max(0, $salaryPayable),
            'estimated_profit' => $estimatedProfit,
            'pending_settlements' => 0,

            // Collection breakdown
            'collection_today' => $collectionToday,
            'collection_this_week' => $collectionThisWeek,
            'collection_this_month' => $collectionThisMonth,

            // Expense breakdown
            'expense_today' => $expenseToday,
            'expense_this_month' => $expenseThisMonth,

            // Projects
            'active_projects' => $activeProjects,
            'active_projects_count' => $activeProjectsCount,

            // Team
            'total_employees' => $totalEmployees,
            'active_employees' => $activeEmployees,
            'on_site_employees' => $onSiteToday,

            // Transactions
            'recent_transactions' => $recentTransactions,
        ];
    }
}

<?php

namespace App\Services\Report;

use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\Expense;
use App\Models\Project;
use App\Models\Transaction;
use App\Services\Project\ProjectFinancialService;

class DashboardService
{
    public function __construct(
        private ProjectFinancialService $projectFinancialService
    ) {
    }

    public function getDashboard(): array
    {
        $userId = request()->user()->id;

        $activeProjects = (int) Project::where('status', 'in_progress')->count();
        $completedProjects = (int) Project::where('status', 'completed')->count();
        $totalProjects = (int) Project::count();

        $totalCustomers = (int) Customer::count();
        $activeEmployees = (int) Employee::where('status', 'active')->count();

        $totalRevenue = (int) CustomerPayment::where('status', 'confirmed')->sum('amount');

        $totalExpenses = (int) Expense::where('status', 'active')->sum('amount');

        $netProfit = $totalRevenue - $totalExpenses;

        $accountBalances = Account::where('is_active', true)
            ->get(['id', 'account_name', 'account_type', 'current_balance'])
            ->map(function ($account) {
                return [
                    'id' => $account->id,
                    'account_name' => $account->account_name,
                    'account_type' => $account->account_type,
                    'current_balance' => $account->current_balance,
                ];
            });

        $recentTransactions = Transaction::with(['account', 'project', 'customer'])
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
                    'account_name' => $txn->account?->account_name,
                    'description' => $txn->description,
                ];
            });

        $outstandingReceivables = 0;
        $activeProjectModels = Project::whereIn('status', ['in_progress', 'on_hold'])->get();
        foreach ($activeProjectModels as $project) {
            $outstanding = $this->projectFinancialService->calculateCustomerOutstanding($project);
            if ($outstanding > 0) {
                $outstandingReceivables += $outstanding;
            }
        }

        $pendingEmployeeAdvances = (int) EmployeeAdvance::where('status', 'active')->sum('amount');

        $approvedAdvanceExpenses = (int) \App\Models\EmployeeExpense::where('approval_status', 'approved')
            ->where('payment_source', 'employee_advance')
            ->sum('amount');

        $advanceCashReturned = (int) Transaction::where('transaction_type', 'cash_return')
            ->where('direction', 'in')
            ->where('status', 'active')
            ->sum('amount');

        $pendingAdvanceOutstanding = $pendingEmployeeAdvances - $approvedAdvanceExpenses - $advanceCashReturned;

        return [
            'projects' => [
                'active' => $activeProjects,
                'completed' => $completedProjects,
                'total' => $totalProjects,
            ],
            'total_customers' => $totalCustomers,
            'active_employees' => $activeEmployees,
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
            'account_balances' => $accountBalances,
            'recent_transactions' => $recentTransactions,
            'outstanding_receivables' => $outstandingReceivables,
            'pending_employee_advances' => $pendingAdvanceOutstanding,
        ];
    }
}

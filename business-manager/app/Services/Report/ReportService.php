<?php

namespace App\Services\Report;

use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeExpense;
use App\Models\EmployeeSettlement;
use App\Models\Expense;
use App\Models\Project;
use App\Models\Supplier;
use App\Models\EmployeeSalaryRecord;
use App\Models\Transaction;
use App\Services\Account\AccountService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(
        private AccountService $accountService
    ) {
    }

    public function getDashboard(): array
    {
        $today = Carbon::today()->toDateString();
        $weekStart = Carbon::now()->startOfWeek()->toDateString();
        $monthStart = Carbon::now()->startOfMonth()->toDateString();

        $this->accountService->ensureDefaultAccounts();

        // --- Account Balances ---
        $accounts = Account::where('is_active', true)->get();
        $cashInHand = $accounts->where('account_type', 'cash')->sum('current_balance');
        $bankUpiBalance = $accounts->whereIn('account_type', ['bank', 'upi'])->sum('current_balance');
        $totalLiquidBalance = $cashInHand + $bankUpiBalance;

        // --- Counts ---
        $totalEmployees = Employee::where('status', 'active')->count();
        $totalCustomers = Customer::count();
        $onSiteEmployees = Employee::where('status', 'active')
            ->whereHas('projectEmployees', fn ($q) => $q->whereNull('end_date'))
            ->count();

        // --- Collections (confirmed payments) ---
        $totalCollections = CustomerPayment::where('status', 'confirmed')->sum('amount');
        $receiptCount = CustomerPayment::where('status', 'confirmed')->count();
        $collectionToday = CustomerPayment::where('status', 'confirmed')
            ->where('payment_date', $today)->sum('amount');
        $collectionThisWeek = CustomerPayment::where('status', 'confirmed')
            ->whereBetween('payment_date', [$weekStart, $today])->sum('amount');
        $collectionThisMonth = CustomerPayment::where('status', 'confirmed')
            ->whereBetween('payment_date', [$monthStart, $today])->sum('amount');

        // --- Expenses ---
        $totalExpenses = Expense::where('status', 'active')->sum('amount');
        $expenseToday = Expense::where('status', 'active')
            ->where('expense_date', $today)->sum('amount');
        $expenseThisMonth = Expense::where('status', 'active')
            ->whereBetween('expense_date', [$monthStart, $today])->sum('amount');

        // --- Customer Outstanding ---
        $customerOutstanding = 0;
        $activeProjectModels = Project::where('status', 'in_progress')->with('customer:id,name')->get();
        foreach ($activeProjectModels as $project) {
            $contractAmount = $project->contract_amount;
            $additional = $project->tasks()
                ->where('is_additional_work', true)
                ->where('customer_approved', true)
                ->sum('total_amount');
            $received = $project->payments()->where('status', 'confirmed')->sum('amount');
            $customerOutstanding += ($contractAmount + $additional) - $received;
        }

        // --- Employee Advances Outstanding ---
        $employeeAdvancesOutstanding = 0;
        $salaryPayable = 0;
        $activeEmployees = Employee::where('status', 'active')->get();
        $employeeService = app(\App\Services\Employee\EmployeeService::class);
        foreach ($activeEmployees as $employee) {
            $given = $employee->advances()->where('status', 'active')->sum('amount');
            $approved = $employee->expenses()->where('approval_status', 'approved')->sum('amount');
            $returned = Transaction::where('employee_id', $employee->id)
                ->where('direction', 'in')
                ->where('status', 'active')
                ->whereIn('transaction_type', ['advance', 'receipt', 'cash_return'])
                ->sum('amount');
            $advanceOutstanding = max(0, $given - $approved - $returned);
            $employeeAdvancesOutstanding += $advanceOutstanding;

            $wagesEarned = $employeeService->calculateWagesFromAttendance($employee);
            $totalPaid = EmployeeSalaryRecord::where('employee_id', $employee->id)
                ->where('status', 'paid')
                ->sum('net_amount');
            $balance = $wagesEarned - $totalPaid - $advanceOutstanding;
            if ($balance > 0) {
                $salaryPayable += $balance;
            }
        }

        // --- Pending Settlements count ---
        $pendingSettlements = Employee::where('status', 'active')
            ->whereDoesntHave('settlements', fn ($q) => $q->where('status', 'completed')
                ->where('settlement_date', '>=', $monthStart))
            ->count();

        // --- Estimated Profit ---
        $estimatedProfit = $totalCollections - $totalExpenses;

        // --- Active Projects (as array for cards) ---
        $activeProjectsArray = $activeProjectModels->map(function (Project $project) {
            $contractAmount = $project->contract_amount;
            $additional = $project->tasks()
                ->where('is_additional_work', true)
                ->where('customer_approved', true)
                ->sum('total_amount');
            $totalValue = $contractAmount + $additional;
            $received = $project->payments()->where('status', 'confirmed')->sum('amount');
            $pending = $totalValue - $received;
            $completedTasks = $project->tasks()->where('status', 'completed')->count();
            $totalTasks = $project->tasks()->count();
            $progress = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

            return [
                'id' => $project->id,
                'project_name' => $project->project_name,
                'customer_name' => $project->customer?->name,
                'work_type' => $project->work_type ?? 'General',
                'status' => $project->status,
                'progress_percentage' => $progress,
                'contract_amount' => $contractAmount,
                'total_received' => $received,
                'total_pending' => max(0, $pending),
            ];
        })->values();

        // --- Recent Transactions ---
        $recentTransactions = Transaction::where('status', 'active')
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(function (Transaction $txn) {
                $relatedEntity = '';
                if ($txn->customer_id) {
                    $relatedEntity = Customer::find($txn->customer_id)?->name ?? '';
                } elseif ($txn->employee_id) {
                    $relatedEntity = Employee::find($txn->employee_id)?->name ?? '';
                } elseif ($txn->supplier_id) {
                    $relatedEntity = Supplier::find($txn->supplier_id)?->supplier_name ?? '';
                }

                return [
                    'id' => $txn->id,
                    'direction' => $txn->direction,
                    'amount' => $txn->amount,
                    'description' => $txn->description ?? $txn->transaction_type,
                    'transaction_date' => $txn->transaction_date,
                    'payment_method' => $txn->transaction_type,
                    'related_entity' => $relatedEntity,
                ];
            });

        return [
            'total_liquid_balance' => $totalLiquidBalance,
            'cash_in_hand' => $cashInHand,
            'bank_upi_balance' => $bankUpiBalance,
            'total_collections' => $totalCollections,
            'total_expenses' => $totalExpenses,
            'receipt_count' => $receiptCount,
            'customer_outstanding' => $customerOutstanding,
            'employee_advances_outstanding' => $employeeAdvancesOutstanding,
            'salary_payable' => $salaryPayable,
            'pending_settlements' => $pendingSettlements,
            'estimated_profit' => $estimatedProfit,
            'collection_today' => $collectionToday,
            'collection_this_week' => $collectionThisWeek,
            'collection_this_month' => $collectionThisMonth,
            'expense_today' => $expenseToday,
            'expense_this_month' => $expenseThisMonth,
            'total_employees' => $totalEmployees,
            'total_customers' => $totalCustomers,
            'on_site_employees' => $onSiteEmployees,
            'active_projects_count' => $activeProjectModels->count(),
            'active_projects' => $activeProjectsArray,
            'recent_transactions' => $recentTransactions,
        ];
    }

    public function getIncomeReport(array $filters): array
    {
        $query = CustomerPayment::where('status', 'confirmed');

        $this->applyDateRange($query, $filters, 'payment_date');

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }
        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        $total = (clone $query)->sum('amount');

        $byPaymentType = (clone $query)
            ->select('payment_type', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('payment_type')
            ->get();

        $byCustomer = (clone $query)
            ->join('customers', 'customer_payments.customer_id', '=', 'customers.id')
            ->select('customers.id', 'customers.name', DB::raw('SUM(customer_payments.amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('customers.id', 'customers.name')
            ->orderByDesc('total')
            ->get();

        $byProject = (clone $query)
            ->join('projects', 'customer_payments.project_id', '=', 'projects.id')
            ->select('projects.id', 'projects.project_name', DB::raw('SUM(customer_payments.amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('projects.id', 'projects.project_name')
            ->orderByDesc('total')
            ->get();

        return [
            'total_income' => $total,
            'by_payment_type' => $byPaymentType,
            'by_customer' => $byCustomer,
            'by_project' => $byProject,
        ];
    }

    public function getExpenseReport(array $filters): array
    {
        $query = Expense::where('status', 'active');

        $this->applyDateRange($query, $filters, 'expense_date');

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }
        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        $total = (clone $query)->sum('amount');

        $byCategory = (clone $query)
            ->select('category', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $byProject = (clone $query)
            ->whereNotNull('project_id')
            ->join('projects', 'expenses.project_id', '=', 'projects.id')
            ->select('projects.id', 'projects.project_name', DB::raw('SUM(expenses.amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('projects.id', 'projects.project_name')
            ->orderByDesc('total')
            ->get();

        return [
            'total_expenses' => $total,
            'by_category' => $byCategory,
            'by_project' => $byProject,
        ];
    }

    public function getProjectReport(array $filters): array
    {
        $query = Project::query();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        $projects = $query->with('customer:id,name')->get();

        $report = $projects->map(function (Project $project) {
            $contractAmount = $project->contract_amount;
            $additionalApproved = $project->tasks()
                ->where('is_additional_work', true)
                ->where('customer_approved', true)
                ->sum('total_amount');
            $projectValue = $contractAmount + $additionalApproved;

            $received = $project->payments()->where('status', 'confirmed')->sum('amount');
            $expenses = $project->expenses()->where('status', 'active')->sum('amount');

            return [
                'id' => $project->id,
                'project_name' => $project->project_name,
                'customer_name' => $project->customer?->name,
                'status' => $project->status,
                'project_value' => $projectValue,
                'received' => $received,
                'outstanding' => $projectValue - $received,
                'expenses' => $expenses,
                'estimated_profit' => $projectValue - $expenses,
            ];
        });

        return [
            'projects' => $report,
            'summary' => [
                'total_value' => $report->sum('project_value'),
                'total_received' => $report->sum('received'),
                'total_outstanding' => $report->sum('outstanding'),
                'total_expenses' => $report->sum('expenses'),
                'total_profit' => $report->sum('estimated_profit'),
            ],
        ];
    }

    public function getProjectProfitReport(array $filters): array
    {
        $project = Project::with('customer:id,name')->findOrFail($filters['project_id']);

        $contractAmount = $project->contract_amount;
        $additionalApproved = $project->tasks()
            ->where('is_additional_work', true)
            ->where('customer_approved', true)
            ->sum('total_amount');
        $projectValue = $contractAmount + $additionalApproved;

        $received = $project->payments()->where('status', 'confirmed')->sum('amount');

        $materialExpenses = $project->expenses()->where('status', 'active')->sum('amount');

        $labourCost = $project->projectEmployees()->sum('agreed_labour_amount');

        $employeeExpenses = EmployeeExpense::where('project_id', $project->id)
            ->where('approval_status', 'approved')
            ->sum('amount');

        $totalCost = $materialExpenses + $labourCost + $employeeExpenses;

        return [
            'project' => [
                'id' => $project->id,
                'project_name' => $project->project_name,
                'customer_name' => $project->customer?->name,
                'status' => $project->status,
            ],
            'revenue' => [
                'contract_amount' => $contractAmount,
                'additional_work_approved' => $additionalApproved,
                'project_value' => $projectValue,
                'received' => $received,
                'outstanding' => $projectValue - $received,
            ],
            'costs' => [
                'material_expenses' => $materialExpenses,
                'labour_cost' => $labourCost,
                'employee_expenses' => $employeeExpenses,
                'total_cost' => $totalCost,
            ],
            'profit' => [
                'estimated_profit' => $projectValue - $totalCost,
                'profit_margin_percentage' => $projectValue > 0
                    ? round(($projectValue - $totalCost) / $projectValue * 100, 2)
                    : 0,
                'actual_profit' => $received - $totalCost,
            ],
        ];
    }

    public function getCustomerOutstandingReport(array $filters): array
    {
        $customers = Customer::withCount('projects')
            ->get()
            ->map(function (Customer $customer) {
                $projects = $customer->projects()->get();
                $totalValue = 0;
                $totalReceived = 0;

                foreach ($projects as $project) {
                    $contractAmount = $project->contract_amount;
                    $additional = $project->tasks()
                        ->where('is_additional_work', true)
                        ->where('customer_approved', true)
                        ->sum('total_amount');
                    $totalValue += $contractAmount + $additional;
                    $totalReceived += $project->payments()->where('status', 'confirmed')->sum('amount');
                }

                $outstanding = $totalValue - $totalReceived;

                return [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'mobile' => $customer->mobile,
                    'projects_count' => $customer->projects_count,
                    'total_value' => $totalValue,
                    'total_received' => $totalReceived,
                    'outstanding' => $outstanding,
                ];
            })
            ->filter(fn ($c) => $c['outstanding'] != 0)
            ->values();

        return [
            'customers' => $customers,
            'total_outstanding' => $customers->sum('outstanding'),
        ];
    }

    public function getEmployeeAdvanceReport(array $filters): array
    {
        $query = Employee::query();

        if (!empty($filters['employee_id'])) {
            $query->where('id', $filters['employee_id']);
        }

        $employees = $query->get()->map(function (Employee $employee) use ($filters) {
            $advanceQuery = $employee->advances()->where('status', 'active');
            $expenseQuery = $employee->expenses()->where('approval_status', 'approved');

            if (!empty($filters['start_date'])) {
                $advanceQuery->where('advance_date', '>=', $filters['start_date']);
                $expenseQuery->where('expense_date', '>=', $filters['start_date']);
            }
            if (!empty($filters['end_date'])) {
                $advanceQuery->where('advance_date', '<=', $filters['end_date']);
                $expenseQuery->where('expense_date', '<=', $filters['end_date']);
            }

            $totalGiven = $advanceQuery->sum('amount');
            $approvedExpenses = $expenseQuery->sum('amount');

            $cashReturned = Transaction::where('employee_id', $employee->id)
                ->whereIn('transaction_type', ['advance', 'receipt', 'cash_return'])
                ->where('direction', 'in')
                ->where('status', 'active')
                ->sum('amount');

            $outstanding = $totalGiven - $approvedExpenses - $cashReturned;

            return [
                'id' => $employee->id,
                'name' => $employee->name,
                'employee_code' => $employee->employee_code,
                'advance_given' => $totalGiven,
                'approved_expenses' => $approvedExpenses,
                'cash_returned' => $cashReturned,
                'outstanding' => $outstanding,
            ];
        })->filter(fn ($e) => $e['advance_given'] > 0 || $e['outstanding'] != 0)->values();

        return [
            'employees' => $employees,
            'total_advance_given' => $employees->sum('advance_given'),
            'total_approved_expenses' => $employees->sum('approved_expenses'),
            'total_cash_returned' => $employees->sum('cash_returned'),
            'total_outstanding' => $employees->sum('outstanding'),
        ];
    }

    public function getEmployeeSettlementReport(array $filters): array
    {
        $query = EmployeeSettlement::with('employee:id,name,employee_code');

        $this->applyDateRange($query, $filters, 'settlement_date');

        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        $settlements = $query->get();

        $byEmployee = $settlements->groupBy('employee_id')->map(function ($group) {
            $employee = $group->first()->employee;
            return [
                'employee_id' => $employee?->id,
                'employee_name' => $employee?->name,
                'employee_code' => $employee?->employee_code,
                'settlement_count' => $group->count(),
                'total_advance_given' => $group->sum('advance_given'),
                'total_approved_expenses' => $group->sum('approved_expenses'),
                'total_wages_earned' => $group->sum('wages_earned'),
                'total_salary_paid' => $group->sum('salary_paid'),
                'total_paid' => $group->sum('total_paid'),
            ];
        })->values();

        return [
            'by_employee' => $byEmployee,
            'summary' => [
                'total_settlements' => $settlements->count(),
                'total_advance_given' => $settlements->sum('advance_given'),
                'total_wages_earned' => $settlements->sum('wages_earned'),
                'total_paid' => $settlements->sum('total_paid'),
            ],
        ];
    }

    public function getSupplierOutstandingReport(array $filters): array
    {
        $suppliers = Supplier::all()->map(function (Supplier $supplier) {
            $totalExpenses = Expense::where('supplier_id', $supplier->id)
                ->where('status', 'active')
                ->sum('amount');

            $totalPaid = Transaction::where('supplier_id', $supplier->id)
                ->where('direction', 'out')
                ->where('status', 'active')
                ->whereIn('transaction_type', ['expense', 'payment'])
                ->sum('amount');

            return [
                'id' => $supplier->id,
                'supplier_name' => $supplier->supplier_name,
                'mobile' => $supplier->mobile,
                'total_expenses' => $totalExpenses,
                'total_paid' => $totalPaid,
                'outstanding' => $totalExpenses - $totalPaid,
            ];
        })->filter(fn ($s) => $s['total_expenses'] > 0 || $s['outstanding'] != 0)->values();

        return [
            'suppliers' => $suppliers,
            'total_outstanding' => $suppliers->sum('outstanding'),
        ];
    }

    public function getMonthlyCashflowReport(array $filters): array
    {
        $startDate = $filters['start_date'] ?? now()->startOfYear()->toDateString();
        $endDate = $filters['end_date'] ?? now()->toDateString();

        $transactions = Transaction::where('status', 'active')
            ->where('transaction_type', '!=', 'transfer')
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->select(
                DB::raw("DATE_FORMAT(transaction_date, '%Y-%m') as month"),
                'direction',
                DB::raw('SUM(amount) as total')
            )
            ->groupBy('month', 'direction')
            ->orderBy('month')
            ->get();

        $monthly = [];
        foreach ($transactions as $row) {
            if (!isset($monthly[$row->month])) {
                $monthly[$row->month] = ['month' => $row->month, 'income' => 0, 'expenses' => 0, 'net' => 0];
            }
            if ($row->direction === 'in') {
                $monthly[$row->month]['income'] = $row->total;
            } else {
                $monthly[$row->month]['expenses'] = $row->total;
            }
            $monthly[$row->month]['net'] = $monthly[$row->month]['income'] - $monthly[$row->month]['expenses'];
        }

        $cashflow = array_values($monthly);

        return [
            'period' => ['start_date' => $startDate, 'end_date' => $endDate],
            'monthly_cashflow' => $cashflow,
            'totals' => [
                'total_income' => collect($cashflow)->sum('income'),
                'total_expenses' => collect($cashflow)->sum('expenses'),
                'net_cashflow' => collect($cashflow)->sum('net'),
            ],
        ];
    }

    public function getYearlySummary(array $filters): array
    {
        $year = $filters['year'] ?? now()->year;
        $startDate = "{$year}-01-01";
        $endDate = "{$year}-12-31";

        $totalIncome = CustomerPayment::where('status', 'confirmed')
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->sum('amount');

        $totalExpenses = Expense::where('status', 'active')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');

        $totalAdvances = EmployeeAdvance::where('status', 'active')
            ->whereBetween('advance_date', [$startDate, $endDate])
            ->sum('amount');

        $totalSalaries = EmployeeSettlement::where('status', 'completed')
            ->whereBetween('settlement_date', [$startDate, $endDate])
            ->sum('total_paid');

        $projectsCompleted = Project::where('status', 'completed')
            ->whereBetween('actual_completion_date', [$startDate, $endDate])
            ->count();

        $projectsStarted = Project::whereBetween('start_date', [$startDate, $endDate])->count();

        return [
            'year' => $year,
            'income' => $totalIncome,
            'expenses' => $totalExpenses,
            'employee_advances' => $totalAdvances,
            'employee_salaries' => $totalSalaries,
            'net_profit' => $totalIncome - $totalExpenses - $totalSalaries,
            'projects_started' => $projectsStarted,
            'projects_completed' => $projectsCompleted,
        ];
    }

    protected function applyDateRange($query, array $filters, string $dateColumn): void
    {
        if (!empty($filters['start_date'])) {
            $query->where($dateColumn, '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $query->where($dateColumn, '<=', $filters['end_date']);
        }
    }
}

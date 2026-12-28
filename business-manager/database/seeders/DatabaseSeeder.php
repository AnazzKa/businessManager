<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Building;
use App\Models\BusinessSetting;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\Expense;
use App\Models\Project;
use App\Models\ProjectContract;
use App\Models\ProjectEmployee;
use App\Models\ProjectTask;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $owner = User::create([
                'name' => 'Business Owner',
                'email' => 'owner@business.com',
                'mobile' => '9876543210',
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $userId = $owner->id;

            BusinessSetting::create([
                'id' => Str::uuid(),
                'user_id' => $userId,
                'business_name' => 'Al-Noor Electrical & Plumbing',
                'owner_name' => $owner->name,
                'mobile' => '9876543210',
                'email' => 'owner@business.com',
                'address' => '123 Main Road, City Center',
                'currency' => 'INR',
                'timezone' => 'Asia/Kolkata',
            ]);

            // Accounts
            $cashAccount = Account::create([
                'id' => Str::uuid(),
                'user_id' => $userId,
                'account_name' => 'Cash',
                'account_type' => 'cash',
                'opening_balance' => 5000000,
                'current_balance' => 5000000,
                'is_active' => true,
            ]);

            $bankAccount = Account::create([
                'id' => Str::uuid(),
                'user_id' => $userId,
                'account_name' => 'SBI Bank',
                'account_type' => 'bank',
                'opening_balance' => 25000000,
                'current_balance' => 25000000,
                'is_active' => true,
            ]);

            $upiAccount = Account::create([
                'id' => Str::uuid(),
                'user_id' => $userId,
                'account_name' => 'Google Pay',
                'account_type' => 'upi',
                'opening_balance' => 1000000,
                'current_balance' => 1000000,
                'is_active' => true,
            ]);

            $accounts = [$cashAccount, $bankAccount, $upiAccount];

            // Customers
            $customers = collect();
            for ($i = 0; $i < 10; $i++) {
                $customers->push(Customer::factory()->create(['user_id' => $userId]));
            }

            // Buildings (2-3 per customer)
            $buildings = collect();
            foreach ($customers as $customer) {
                $count = rand(2, 3);
                for ($j = 0; $j < $count; $j++) {
                    $buildings->push(Building::factory()->create([
                        'user_id' => $userId,
                        'customer_id' => $customer->id,
                    ]));
                }
            }

            // Suppliers
            $suppliers = collect();
            for ($i = 0; $i < 5; $i++) {
                $suppliers->push(Supplier::factory()->create(['user_id' => $userId]));
            }

            // Employees
            $employees = collect();
            for ($i = 0; $i < 10; $i++) {
                $employees->push(Employee::factory()->create(['user_id' => $userId]));
            }

            // Projects (15 across customers/buildings)
            $projects = collect();
            for ($i = 0; $i < 15; $i++) {
                $customer = $customers->random();
                $customerBuildings = $buildings->where('customer_id', $customer->id);
                $building = $customerBuildings->isNotEmpty() ? $customerBuildings->random() : null;

                $projects->push(Project::factory()->create([
                    'user_id' => $userId,
                    'customer_id' => $customer->id,
                    'building_id' => $building?->id,
                ]));
            }

            // Contracts for contract-type projects
            $txnCounter = 0;
            foreach ($projects as $project) {
                if (in_array($project->project_type, ['contract', 'mixed'])) {
                    ProjectContract::create([
                        'id' => Str::uuid(),
                        'user_id' => $userId,
                        'project_id' => $project->id,
                        'contract_number' => 'CTR-' . now()->format('Ym') . '-' . str_pad(++$txnCounter, 3, '0', STR_PAD_LEFT),
                        'title' => $project->project_name . ' Contract',
                        'contract_date' => $project->start_date ?? now(),
                        'start_date' => $project->start_date,
                        'completion_date' => $project->expected_completion_date,
                        'agreed_amount' => $project->contract_amount,
                        'advance_expected' => (int) ($project->contract_amount * 0.2),
                        'included_work' => 'All ' . $project->work_type . ' work as per agreement.',
                        'payment_terms' => '20% advance, balance on completion.',
                        'status' => $project->status === 'completed' ? 'completed' : 'approved',
                        'version_number' => 1,
                    ]);
                }

                // Tasks per project (3-8)
                $taskCount = rand(3, 8);
                for ($t = 0; $t < $taskCount; $t++) {
                    $isAdditional = $t > 4 && rand(0, 1);
                    $qty = rand(1, 50);
                    $rate = rand(10000, 500000);
                    ProjectTask::create([
                        'id' => Str::uuid(),
                        'user_id' => $userId,
                        'project_id' => $project->id,
                        'task_name' => fake()->randomElement([
                            'Wire pulling', 'Switch board fitting', 'Pipe laying',
                            'Tap fitting', 'DB box installation', 'Light fitting',
                            'Fan point wiring', 'Drain pipe', 'Water heater connection',
                            'Main line connection', 'Earthing work', 'Panel wiring',
                        ]),
                        'description' => fake()->optional(0.3)->sentence(),
                        'category' => fake()->randomElement(['electrical', 'plumbing', 'general']),
                        'quantity' => $qty,
                        'unit' => fake()->randomElement(['nos', 'meters', 'sqft', 'points', 'sets']),
                        'rate' => $rate,
                        'total_amount' => $qty * $rate,
                        'is_additional_work' => $isAdditional,
                        'customer_approved' => !$isAdditional || rand(0, 1),
                        'assigned_employee_id' => $employees->random()->id,
                        'start_date' => $project->start_date,
                        'priority' => fake()->randomElement(['low', 'medium', 'high']),
                        'status' => fake()->randomElement(['pending', 'in_progress', 'completed']),
                    ]);
                }

                // Assign 2-4 employees per project
                $assignedEmployees = $employees->random(rand(2, min(4, $employees->count())));
                foreach ($assignedEmployees as $emp) {
                    ProjectEmployee::create([
                        'id' => Str::uuid(),
                        'user_id' => $userId,
                        'project_id' => $project->id,
                        'employee_id' => $emp->id,
                        'assigned_date' => $project->start_date ?? now()->subMonths(2),
                        'agreed_labour_amount' => rand(2000000, 8000000),
                        'status' => 'active',
                    ]);
                }
            }

            // Customer Payments
            $payCounter = 0;
            foreach ($projects->take(10) as $project) {
                $paymentCount = rand(1, 3);
                for ($p = 0; $p < $paymentCount; $p++) {
                    $amount = rand(1000000, 10000000);
                    $account = $accounts[array_rand($accounts)];
                    $payCounter++;

                    $txnId = Str::uuid();
                    Transaction::create([
                        'id' => $txnId,
                        'user_id' => $userId,
                        'transaction_number' => 'TXN-' . now()->format('Ym') . '-' . str_pad($payCounter, 4, '0', STR_PAD_LEFT),
                        'transaction_date' => now()->subDays(rand(1, 90)),
                        'transaction_type' => 'payment',
                        'direction' => 'in',
                        'amount' => $amount,
                        'account_id' => $account->id,
                        'project_id' => $project->id,
                        'customer_id' => $project->customer_id,
                        'description' => 'Customer payment',
                        'status' => 'active',
                    ]);

                    CustomerPayment::create([
                        'id' => Str::uuid(),
                        'user_id' => $userId,
                        'customer_id' => $project->customer_id,
                        'project_id' => $project->id,
                        'payment_number' => 'PAY-' . now()->format('Ym') . '-' . str_pad($payCounter, 3, '0', STR_PAD_LEFT),
                        'payment_date' => now()->subDays(rand(1, 90)),
                        'amount' => $amount,
                        'payment_type' => fake()->randomElement(['advance', 'installment', 'installment']),
                        'payment_method' => fake()->randomElement(['cash', 'bank_transfer', 'upi']),
                        'account_id' => $account->id,
                        'receipt_number' => 'RCP-' . now()->format('Ym') . '-' . str_pad($payCounter, 3, '0', STR_PAD_LEFT),
                        'status' => 'confirmed',
                        'transaction_id' => $txnId,
                    ]);

                    $account->increment('current_balance', $amount);
                }
            }

            // Employee Advances
            $advCounter = 0;
            foreach ($employees->take(6) as $employee) {
                $advCount = rand(1, 2);
                for ($a = 0; $a < $advCount; $a++) {
                    $amount = rand(200000, 2000000);
                    $account = $accounts[0]; // Cash
                    $advCounter++;

                    $txnId = Str::uuid();
                    Transaction::create([
                        'id' => $txnId,
                        'user_id' => $userId,
                        'transaction_number' => 'TXN-' . now()->format('Ym') . '-' . str_pad(100 + $advCounter, 4, '0', STR_PAD_LEFT),
                        'transaction_date' => now()->subDays(rand(1, 60)),
                        'transaction_type' => 'advance',
                        'direction' => 'out',
                        'amount' => $amount,
                        'account_id' => $account->id,
                        'employee_id' => $employee->id,
                        'description' => 'Employee cash advance',
                        'status' => 'active',
                    ]);

                    EmployeeAdvance::create([
                        'id' => Str::uuid(),
                        'user_id' => $userId,
                        'employee_id' => $employee->id,
                        'project_id' => $projects->random()->id,
                        'advance_number' => 'ADV-' . now()->format('Ym') . '-' . str_pad($advCounter, 3, '0', STR_PAD_LEFT),
                        'advance_date' => now()->subDays(rand(1, 60)),
                        'amount' => $amount,
                        'payment_method' => 'cash',
                        'reason' => fake()->randomElement(['Material purchase', 'Transport', 'Site expenses']),
                        'transaction_id' => $txnId,
                        'status' => 'active',
                    ]);

                    $account->decrement('current_balance', $amount);
                }
            }

            // Business Expenses
            $expCounter = 0;
            foreach ($projects->take(8) as $project) {
                $expCount = rand(1, 3);
                for ($e = 0; $e < $expCount; $e++) {
                    $amount = rand(100000, 5000000);
                    $account = $accounts[array_rand($accounts)];
                    $expCounter++;

                    $txnId = Str::uuid();
                    Transaction::create([
                        'id' => $txnId,
                        'user_id' => $userId,
                        'transaction_number' => 'TXN-' . now()->format('Ym') . '-' . str_pad(200 + $expCounter, 4, '0', STR_PAD_LEFT),
                        'transaction_date' => now()->subDays(rand(1, 60)),
                        'transaction_type' => 'expense',
                        'direction' => 'out',
                        'amount' => $amount,
                        'account_id' => $account->id,
                        'project_id' => $project->id,
                        'supplier_id' => $suppliers->random()->id,
                        'description' => 'Material purchase',
                        'status' => 'active',
                    ]);

                    Expense::create([
                        'id' => Str::uuid(),
                        'user_id' => $userId,
                        'project_id' => $project->id,
                        'supplier_id' => $suppliers->random()->id,
                        'category' => fake()->randomElement(['material', 'transport', 'tools', 'labour', 'miscellaneous']),
                        'expense_title' => fake()->randomElement([
                            'Wire purchase', 'Pipe fittings', 'Tools', 'Transport',
                            'Cement', 'Switches', 'MCB', 'Tape and connectors',
                        ]),
                        'amount' => $amount,
                        'expense_date' => now()->subDays(rand(1, 60)),
                        'payment_method' => fake()->randomElement(['cash', 'bank_transfer', 'upi']),
                        'account_id' => $account->id,
                        'status' => 'active',
                        'transaction_id' => $txnId,
                    ]);

                    $account->decrement('current_balance', $amount);
                }
            }
        });
    }
}

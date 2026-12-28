<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\Expense;
use App\Models\Project;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    private function seedBaseData(): array
    {
        $customer = Customer::factory()->create(['user_id' => $this->user->id]);
        $project = Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $customer->id,
            'contract_amount' => 10000000,
            'status' => 'in_progress',
        ]);
        $employee = Employee::factory()->create(['user_id' => $this->user->id]);
        $account = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Cash',
            'account_type' => 'cash',
            'opening_balance' => 20000000,
            'current_balance' => 20000000,
        ]);

        return compact('customer', 'project', 'employee', 'account');
    }

    public function test_can_get_dashboard(): void
    {
        $this->seedBaseData();

        $response = $this->getJson('/api/v1/reports/dashboard');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure(['data']);
    }

    public function test_can_get_income_report(): void
    {
        $data = $this->seedBaseData();

        CustomerPayment::create([
            'user_id' => $this->user->id,
            'customer_id' => $data['customer']->id,
            'project_id' => $data['project']->id,
            'payment_number' => 'PAY-001',
            'payment_date' => '2026-01-20',
            'amount' => 3000000,
            'payment_type' => 'advance',
            'payment_method' => 'cash',
            'account_id' => $data['account']->id,
            'status' => 'confirmed',
        ]);

        $response = $this->getJson('/api/v1/reports/income?start_date=2026-01-01&end_date=2026-12-31');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_can_get_expense_report(): void
    {
        $data = $this->seedBaseData();

        Expense::create([
            'user_id' => $this->user->id,
            'project_id' => $data['project']->id,
            'category' => 'material',
            'expense_title' => 'Wire',
            'amount' => 500000,
            'expense_date' => '2026-01-15',
            'payment_method' => 'cash',
            'account_id' => $data['account']->id,
            'status' => 'active',
        ]);

        $response = $this->getJson('/api/v1/reports/expenses?start_date=2026-01-01&end_date=2026-12-31');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_can_get_project_profit_report(): void
    {
        $data = $this->seedBaseData();

        $response = $this->getJson("/api/v1/reports/project-profit?project_id={$data['project']->id}");

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_can_get_customer_outstanding_report(): void
    {
        $this->seedBaseData();

        $response = $this->getJson('/api/v1/reports/customer-outstanding');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeAdvanceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Employee $employee;
    private Account $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
        $this->employee = Employee::factory()->create(['user_id' => $this->user->id]);
        $this->account = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Cash',
            'account_type' => 'cash',
            'opening_balance' => 10000000,
            'current_balance' => 10000000,
        ]);
    }

    public function test_can_create_advance(): void
    {
        $response = $this->postJson('/api/v1/employee-advances', [
            'employee_id' => $this->employee->id,
            'advance_date' => '2026-01-15',
            'amount' => 500000,
            'payment_method' => 'cash',
            'account_id' => $this->account->id,
            'reason' => 'Material purchase',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('employee_advances', [
            'employee_id' => $this->employee->id,
            'amount' => 500000,
        ]);

        $this->account->refresh();
        $this->assertEquals(9500000, $this->account->current_balance);

        $this->assertDatabaseHas('transactions', [
            'employee_id' => $this->employee->id,
            'direction' => 'out',
            'amount' => 500000,
        ]);
    }

    public function test_can_reverse_advance(): void
    {
        $advance = EmployeeAdvance::create([
            'user_id' => $this->user->id,
            'employee_id' => $this->employee->id,
            'advance_number' => 'ADV-202601-001',
            'advance_date' => '2026-01-15',
            'amount' => 300000,
            'payment_method' => 'cash',
            'status' => 'active',
        ]);

        $response = $this->postJson("/api/v1/employee-advances/{$advance->id}/reverse");

        $response->assertOk();
        $this->assertDatabaseHas('employee_advances', [
            'id' => $advance->id,
            'status' => 'reversed',
        ]);
    }

    public function test_can_get_advance_summary(): void
    {
        EmployeeAdvance::create([
            'user_id' => $this->user->id,
            'employee_id' => $this->employee->id,
            'advance_number' => 'ADV-001',
            'advance_date' => '2026-01-15',
            'amount' => 500000,
            'payment_method' => 'cash',
            'status' => 'active',
        ]);

        $response = $this->getJson("/api/v1/employees/{$this->employee->id}/advance-summary");

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_advance_outstanding_calculation(): void
    {
        EmployeeAdvance::create([
            'user_id' => $this->user->id,
            'employee_id' => $this->employee->id,
            'advance_number' => 'ADV-001',
            'advance_date' => '2026-01-10',
            'amount' => 500000,
            'payment_method' => 'cash',
            'status' => 'active',
        ]);
        EmployeeAdvance::create([
            'user_id' => $this->user->id,
            'employee_id' => $this->employee->id,
            'advance_number' => 'ADV-002',
            'advance_date' => '2026-01-20',
            'amount' => 300000,
            'payment_method' => 'cash',
            'status' => 'active',
        ]);

        $response = $this->getJson("/api/v1/employees/{$this->employee->id}/advance-summary");

        $response->assertOk();
        $data = $response->json('data');
        $this->assertEquals(800000, $data['total_cash_given'] ?? $data['total_given'] ?? $data['total_advances']);
    }
}

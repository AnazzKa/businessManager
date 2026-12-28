<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
        $this->employee = Employee::factory()->create(['user_id' => $this->user->id]);
    }

    public function test_can_create_expense(): void
    {
        $advance = EmployeeAdvance::create([
            'user_id' => $this->user->id,
            'employee_id' => $this->employee->id,
            'advance_number' => 'ADV-001',
            'advance_date' => '2026-01-10',
            'amount' => 500000,
            'payment_method' => 'cash',
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/v1/employee-expenses', [
            'employee_id' => $this->employee->id,
            'advance_id' => $advance->id,
            'expense_category' => 'material',
            'expense_date' => '2026-01-12',
            'description' => 'Wire purchase',
            'amount' => 200000,
            'payment_source' => 'employee_advance',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('employee_expenses', [
            'employee_id' => $this->employee->id,
            'amount' => 200000,
            'approval_status' => 'pending',
        ]);
    }

    public function test_can_approve_expense(): void
    {
        $expense = EmployeeExpense::create([
            'user_id' => $this->user->id,
            'employee_id' => $this->employee->id,
            'expense_category' => 'material',
            'expense_date' => '2026-01-12',
            'amount' => 200000,
            'payment_source' => 'employee_advance',
            'approval_status' => 'pending',
        ]);

        $response = $this->patchJson("/api/v1/employee-expenses/{$expense->id}/approve");

        $response->assertOk();
        $this->assertDatabaseHas('employee_expenses', [
            'id' => $expense->id,
            'approval_status' => 'approved',
        ]);
    }

    public function test_can_reject_expense(): void
    {
        $expense = EmployeeExpense::create([
            'user_id' => $this->user->id,
            'employee_id' => $this->employee->id,
            'expense_category' => 'material',
            'expense_date' => '2026-01-12',
            'amount' => 200000,
            'payment_source' => 'employee_advance',
            'approval_status' => 'pending',
        ]);

        $response = $this->patchJson("/api/v1/employee-expenses/{$expense->id}/reject");

        $response->assertOk();
        $this->assertDatabaseHas('employee_expenses', [
            'id' => $expense->id,
            'approval_status' => 'rejected',
        ]);
    }
}

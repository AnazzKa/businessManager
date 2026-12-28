<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Project $project;
    private Account $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
        $customer = Customer::factory()->create(['user_id' => $this->user->id]);
        $this->project = Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $customer->id,
        ]);
        $this->account = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Cash',
            'account_type' => 'cash',
            'opening_balance' => 10000000,
            'current_balance' => 10000000,
        ]);
    }

    public function test_can_create_expense(): void
    {
        $response = $this->postJson('/api/v1/expenses', [
            'project_id' => $this->project->id,
            'category' => 'material',
            'expense_title' => 'Wire purchase',
            'amount' => 500000,
            'expense_date' => '2026-01-15',
            'payment_method' => 'cash',
            'account_id' => $this->account->id,
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('expenses', [
            'expense_title' => 'Wire purchase',
            'amount' => 500000,
        ]);

        $this->account->refresh();
        $this->assertEquals(9500000, $this->account->current_balance);

        $this->assertDatabaseHas('transactions', [
            'direction' => 'out',
            'amount' => 500000,
        ]);
    }

    public function test_can_reverse_expense(): void
    {
        $expense = Expense::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'category' => 'material',
            'expense_title' => 'Wrong entry',
            'amount' => 300000,
            'expense_date' => '2026-01-15',
            'payment_method' => 'cash',
            'account_id' => $this->account->id,
            'status' => 'active',
        ]);

        $response = $this->postJson("/api/v1/expenses/{$expense->id}/reverse");

        $response->assertOk();
        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'status' => 'reversed',
        ]);
    }
}

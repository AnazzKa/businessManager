<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Customer $customer;
    private Project $project;
    private Account $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
        $this->customer = Customer::factory()->create(['user_id' => $this->user->id]);
        $this->project = Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'contract_amount' => 10000000,
        ]);
        $this->account = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Bank Account',
            'account_type' => 'bank',
            'opening_balance' => 5000000,
            'current_balance' => 5000000,
        ]);
    }

    public function test_can_create_payment(): void
    {
        $response = $this->postJson('/api/v1/payments', [
            'customer_id' => $this->customer->id,
            'project_id' => $this->project->id,
            'payment_date' => '2026-01-20',
            'amount' => 2000000,
            'payment_type' => 'advance',
            'payment_method' => 'bank_transfer',
            'account_id' => $this->account->id,
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('customer_payments', [
            'customer_id' => $this->customer->id,
            'project_id' => $this->project->id,
            'amount' => 2000000,
            'status' => 'confirmed',
        ]);

        $this->account->refresh();
        $this->assertEquals(7000000, $this->account->current_balance);
    }

    public function test_can_reverse_payment(): void
    {
        $payment = CustomerPayment::create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'project_id' => $this->project->id,
            'payment_number' => 'PAY-202601-001',
            'payment_date' => '2026-01-20',
            'amount' => 2000000,
            'payment_type' => 'advance',
            'payment_method' => 'bank_transfer',
            'account_id' => $this->account->id,
            'status' => 'confirmed',
        ]);

        $response = $this->postJson("/api/v1/payments/{$payment->id}/reverse");

        $response->assertOk();
        $this->assertDatabaseHas('customer_payments', [
            'id' => $payment->id,
            'status' => 'reversed',
        ]);
    }

    public function test_payment_creates_transaction(): void
    {
        $response = $this->postJson('/api/v1/payments', [
            'customer_id' => $this->customer->id,
            'project_id' => $this->project->id,
            'payment_date' => '2026-01-20',
            'amount' => 1500000,
            'payment_type' => 'installment',
            'payment_method' => 'cash',
            'account_id' => $this->account->id,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('transactions', [
            'customer_id' => $this->customer->id,
            'direction' => 'in',
            'amount' => 1500000,
        ]);
    }

    public function test_cannot_reverse_already_reversed_payment(): void
    {
        $payment = CustomerPayment::create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'project_id' => $this->project->id,
            'payment_number' => 'PAY-202601-002',
            'payment_date' => '2026-01-20',
            'amount' => 2000000,
            'payment_type' => 'advance',
            'payment_method' => 'cash',
            'status' => 'reversed',
        ]);

        $response = $this->postJson("/api/v1/payments/{$payment->id}/reverse");

        $response->assertStatus(400);
    }

    public function test_customer_payment_balance_calculation(): void
    {
        $this->postJson('/api/v1/payments', [
            'customer_id' => $this->customer->id,
            'project_id' => $this->project->id,
            'payment_date' => '2026-01-20',
            'amount' => 3000000,
            'payment_type' => 'advance',
            'payment_method' => 'bank_transfer',
            'account_id' => $this->account->id,
        ]);

        $this->postJson('/api/v1/payments', [
            'customer_id' => $this->customer->id,
            'project_id' => $this->project->id,
            'payment_date' => '2026-02-20',
            'amount' => 2000000,
            'payment_type' => 'installment',
            'payment_method' => 'bank_transfer',
            'account_id' => $this->account->id,
        ]);

        $response = $this->getJson("/api/v1/projects/{$this->project->id}/payment-summary");

        $response->assertOk()
            ->assertJson(['success' => true]);

        $data = $response->json('data');
        $totalReceived = $data['total_received'] ?? $data['total_payments'] ?? $data['total_paid'] ?? 0;
        $this->assertEquals(5000000, $totalReceived);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_can_create_account(): void
    {
        $response = $this->postJson('/api/v1/accounts', [
            'account_name' => 'Business Savings',
            'account_type' => 'bank',
            'opening_balance' => 5000000,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'account_name' => 'Business Savings',
                    'account_type' => 'bank',
                ],
            ]);

        $this->assertDatabaseHas('accounts', [
            'account_name' => 'Business Savings',
            'opening_balance' => 5000000,
            'current_balance' => 5000000,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_can_list_accounts(): void
    {
        Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Cash',
            'account_type' => 'cash',
            'opening_balance' => 1000000,
            'current_balance' => 1000000,
        ]);
        Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Bank',
            'account_type' => 'bank',
            'opening_balance' => 5000000,
            'current_balance' => 5000000,
        ]);

        $response = $this->getJson('/api/v1/accounts');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_can_transfer_between_accounts(): void
    {
        $cashAccount = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Cash',
            'account_type' => 'cash',
            'opening_balance' => 5000000,
            'current_balance' => 5000000,
        ]);
        $bankAccount = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Bank',
            'account_type' => 'bank',
            'opening_balance' => 2000000,
            'current_balance' => 2000000,
        ]);

        $response = $this->postJson('/api/v1/accounts/transfer', [
            'from_account_id' => $cashAccount->id,
            'to_account_id' => $bankAccount->id,
            'amount' => 1000000,
            'description' => 'Cash deposit to bank',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $cashAccount->refresh();
        $bankAccount->refresh();

        $this->assertEquals(4000000, $cashAccount->current_balance);
        $this->assertEquals(3000000, $bankAccount->current_balance);
    }

    public function test_cannot_transfer_with_insufficient_balance(): void
    {
        $cashAccount = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Cash',
            'account_type' => 'cash',
            'opening_balance' => 100000,
            'current_balance' => 100000,
        ]);
        $bankAccount = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Bank',
            'account_type' => 'bank',
            'opening_balance' => 0,
            'current_balance' => 0,
        ]);

        $response = $this->postJson('/api/v1/accounts/transfer', [
            'from_account_id' => $cashAccount->id,
            'to_account_id' => $bankAccount->id,
            'amount' => 500000,
        ]);

        $response->assertStatus(400);

        $cashAccount->refresh();
        $this->assertEquals(100000, $cashAccount->current_balance);
    }

    public function test_transfer_creates_two_transactions(): void
    {
        $cashAccount = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Cash',
            'account_type' => 'cash',
            'opening_balance' => 5000000,
            'current_balance' => 5000000,
        ]);
        $bankAccount = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Bank',
            'account_type' => 'bank',
            'opening_balance' => 2000000,
            'current_balance' => 2000000,
        ]);

        $this->postJson('/api/v1/accounts/transfer', [
            'from_account_id' => $cashAccount->id,
            'to_account_id' => $bankAccount->id,
            'amount' => 1000000,
        ]);

        $this->assertDatabaseHas('transactions', [
            'account_id' => $cashAccount->id,
            'direction' => 'out',
            'amount' => 1000000,
            'transaction_type' => 'transfer',
        ]);

        $this->assertDatabaseHas('transactions', [
            'account_id' => $bankAccount->id,
            'direction' => 'in',
            'amount' => 1000000,
            'transaction_type' => 'transfer',
        ]);
    }

    public function test_transfer_not_counted_as_income_or_expense(): void
    {
        $cashAccount = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Cash',
            'account_type' => 'cash',
            'opening_balance' => 5000000,
            'current_balance' => 5000000,
        ]);
        $bankAccount = Account::create([
            'user_id' => $this->user->id,
            'account_name' => 'Bank',
            'account_type' => 'bank',
            'opening_balance' => 2000000,
            'current_balance' => 2000000,
        ]);

        $this->postJson('/api/v1/accounts/transfer', [
            'from_account_id' => $cashAccount->id,
            'to_account_id' => $bankAccount->id,
            'amount' => 1000000,
        ]);

        $response = $this->getJson('/api/v1/cashbook/summary');

        $response->assertOk();
        $data = $response->json('data');
        $cashIn = $data['total_cash_in'] ?? $data['total_in'] ?? 0;
        $cashOut = $data['total_cash_out'] ?? $data['total_out'] ?? 0;
        $this->assertEquals(0, $cashIn);
        $this->assertEquals(0, $cashOut);
    }
}

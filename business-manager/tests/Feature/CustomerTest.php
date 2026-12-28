<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_can_list_customers(): void
    {
        Customer::factory()->count(3)->create(['user_id' => $this->user->id]);

        $response = $this->getJson('/api/v1/customers');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonCount(3, 'data');
    }

    public function test_can_create_customer(): void
    {
        $response = $this->postJson('/api/v1/customers', [
            'name' => 'Mohammed Ali',
            'mobile' => '9876543210',
            'email' => 'mohammed@example.com',
            'address' => '123 Main Street',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Mohammed Ali',
                    'mobile' => '9876543210',
                ],
            ]);

        $this->assertDatabaseHas('customers', [
            'name' => 'Mohammed Ali',
            'mobile' => '9876543210',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_can_show_customer(): void
    {
        $customer = Customer::factory()->create(['user_id' => $this->user->id]);

        $response = $this->getJson("/api/v1/customers/{$customer->id}");

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => ['id' => $customer->id],
            ]);
    }

    public function test_can_update_customer(): void
    {
        $customer = Customer::factory()->create(['user_id' => $this->user->id]);

        $response = $this->putJson("/api/v1/customers/{$customer->id}", [
            'name' => 'Updated Name',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_can_delete_customer(): void
    {
        $customer = Customer::factory()->create(['user_id' => $this->user->id]);

        $response = $this->deleteJson("/api/v1/customers/{$customer->id}");

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }

    public function test_can_search_customers(): void
    {
        Customer::factory()->create(['user_id' => $this->user->id, 'name' => 'Ahmed Khan']);
        Customer::factory()->create(['user_id' => $this->user->id, 'name' => 'Ravi Kumar']);

        $response = $this->getJson('/api/v1/customers?search=Ahmed');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('Ahmed Khan', $data[0]['name']);
    }

    public function test_can_filter_customers_by_status(): void
    {
        Customer::factory()->create(['user_id' => $this->user->id, 'status' => 'active']);
        Customer::factory()->create(['user_id' => $this->user->id, 'status' => 'active']);
        Customer::factory()->create(['user_id' => $this->user->id, 'status' => 'inactive']);

        $response = $this->getJson('/api/v1/customers?status=active');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_can_get_customer_buildings(): void
    {
        $customer = Customer::factory()->create(['user_id' => $this->user->id]);
        Building::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'customer_id' => $customer->id,
        ]);

        $response = $this->getJson("/api/v1/customers/{$customer->id}/buildings");

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_can_get_customer_projects(): void
    {
        $customer = Customer::factory()->create(['user_id' => $this->user->id]);
        Project::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'customer_id' => $customer->id,
        ]);

        $response = $this->getJson("/api/v1/customers/{$customer->id}/projects");

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_cannot_access_other_users_customers(): void
    {
        $otherUser = User::factory()->create();
        $customer = Customer::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->getJson("/api/v1/customers/{$customer->id}");

        $response->assertStatus(404);
    }

    public function test_create_customer_validation_errors(): void
    {
        $response = $this->postJson('/api/v1/customers', []);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['name', 'mobile']);
    }
}

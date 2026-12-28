<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BuildingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
        $this->customer = Customer::factory()->create(['user_id' => $this->user->id]);
    }

    public function test_can_list_buildings(): void
    {
        Building::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
        ]);

        $response = $this->getJson('/api/v1/buildings');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonCount(3, 'data');
    }

    public function test_can_create_building(): void
    {
        $response = $this->postJson('/api/v1/buildings', [
            'customer_id' => $this->customer->id,
            'building_name' => 'Villa Complex A',
            'building_type' => 'residential',
            'address' => '456 Oak Avenue',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => ['building_name' => 'Villa Complex A'],
            ]);

        $this->assertDatabaseHas('buildings', [
            'building_name' => 'Villa Complex A',
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
        ]);
    }

    public function test_can_show_building(): void
    {
        $building = Building::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
        ]);

        $response = $this->getJson("/api/v1/buildings/{$building->id}");

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => ['id' => $building->id],
            ]);
    }

    public function test_can_update_building(): void
    {
        $building = Building::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
        ]);

        $response = $this->putJson("/api/v1/buildings/{$building->id}", [
            'building_name' => 'Updated Building',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('buildings', [
            'id' => $building->id,
            'building_name' => 'Updated Building',
        ]);
    }

    public function test_can_delete_building(): void
    {
        $building = Building::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
        ]);

        $response = $this->deleteJson("/api/v1/buildings/{$building->id}");

        $response->assertOk();
        $this->assertSoftDeleted('buildings', ['id' => $building->id]);
    }

    public function test_cannot_create_building_with_other_users_customer(): void
    {
        $otherUser = User::factory()->create();
        $otherCustomer = Customer::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->postJson('/api/v1/buildings', [
            'customer_id' => $otherCustomer->id,
            'building_name' => 'Test Building',
        ]);

        $response->assertStatus(422);
    }
}

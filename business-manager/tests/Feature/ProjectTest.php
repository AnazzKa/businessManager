<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectTest extends TestCase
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

    public function test_can_list_projects(): void
    {
        Project::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
        ]);

        $response = $this->getJson('/api/v1/projects');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonCount(3, 'data');
    }

    public function test_can_create_project(): void
    {
        $response = $this->postJson('/api/v1/projects', [
            'customer_id' => $this->customer->id,
            'project_name' => 'Electrical Wiring Phase 1',
            'work_type' => 'electrical',
            'project_type' => 'contract',
            'contract_amount' => 5000000,
            'start_date' => '2026-01-15',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => ['project_name' => 'Electrical Wiring Phase 1'],
            ]);

        $this->assertDatabaseHas('projects', [
            'project_name' => 'Electrical Wiring Phase 1',
            'contract_amount' => 5000000,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_can_show_project(): void
    {
        $project = Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
        ]);

        $response = $this->getJson("/api/v1/projects/{$project->id}");

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => ['id' => $project->id],
            ]);
    }

    public function test_can_update_project(): void
    {
        $project = Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
        ]);

        $response = $this->putJson("/api/v1/projects/{$project->id}", [
            'project_name' => 'Updated Project Name',
            'progress_percentage' => 50.00,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'project_name' => 'Updated Project Name',
        ]);
    }

    public function test_can_delete_project(): void
    {
        $project = Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
        ]);

        $response = $this->deleteJson("/api/v1/projects/{$project->id}");

        $response->assertOk();
        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_can_update_project_status(): void
    {
        $project = Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'status' => 'planning',
        ]);

        $response = $this->patchJson("/api/v1/projects/{$project->id}/status", [
            'status' => 'in_progress',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_can_get_project_summary(): void
    {
        $project = Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'contract_amount' => 10000000,
        ]);

        $response = $this->getJson("/api/v1/projects/{$project->id}/summary");

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_can_filter_projects_by_status(): void
    {
        Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'status' => 'in_progress',
        ]);
        Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'status' => 'completed',
        ]);

        $response = $this->getJson('/api/v1/projects?status=in_progress');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
    }

    public function test_can_filter_projects_by_work_type(): void
    {
        Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'work_type' => 'electrical',
        ]);
        Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'work_type' => 'plumbing',
        ]);

        $response = $this->getJson('/api/v1/projects?work_type=electrical');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
    }
}

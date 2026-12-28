<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Project $project;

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
    }

    public function test_can_list_tasks(): void
    {
        ProjectTask::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'task_name' => 'Wire main panel',
            'status' => 'pending',
            'priority' => 'medium',
        ]);

        $response = $this->getJson('/api/v1/tasks');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_can_create_task(): void
    {
        $response = $this->postJson('/api/v1/tasks', [
            'project_id' => $this->project->id,
            'task_name' => 'Install switchboard',
            'quantity' => 5,
            'unit' => 'nos',
            'rate' => 150000,
            'priority' => 'high',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('project_tasks', [
            'task_name' => 'Install switchboard',
            'project_id' => $this->project->id,
        ]);
    }

    public function test_can_update_task(): void
    {
        $task = ProjectTask::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'task_name' => 'Original Task',
            'status' => 'pending',
            'priority' => 'medium',
        ]);

        $response = $this->putJson("/api/v1/tasks/{$task->id}", [
            'task_name' => 'Updated Task',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('project_tasks', [
            'id' => $task->id,
            'task_name' => 'Updated Task',
        ]);
    }

    public function test_can_delete_task(): void
    {
        $task = ProjectTask::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'task_name' => 'Task to delete',
            'status' => 'pending',
            'priority' => 'low',
        ]);

        $response = $this->deleteJson("/api/v1/tasks/{$task->id}");

        $response->assertOk();
        $this->assertSoftDeleted('project_tasks', ['id' => $task->id]);
    }

    public function test_can_update_task_status(): void
    {
        $task = ProjectTask::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'task_name' => 'Task',
            'status' => 'pending',
            'priority' => 'medium',
        ]);

        $response = $this->patchJson("/api/v1/tasks/{$task->id}/status", [
            'status' => 'in_progress',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('project_tasks', [
            'id' => $task->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_can_approve_additional_work(): void
    {
        $task = ProjectTask::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'task_name' => 'Extra wiring',
            'is_additional_work' => true,
            'customer_approved' => false,
            'total_amount' => 500000,
            'status' => 'pending',
            'priority' => 'medium',
        ]);

        $response = $this->postJson("/api/v1/tasks/{$task->id}/approve-additional-work");

        $response->assertOk();
        $this->assertDatabaseHas('project_tasks', [
            'id' => $task->id,
            'customer_approved' => true,
        ]);
    }

    public function test_additional_work_total_calculated_correctly(): void
    {
        $response = $this->postJson('/api/v1/tasks', [
            'project_id' => $this->project->id,
            'task_name' => 'Install outlets',
            'quantity' => 10,
            'unit' => 'nos',
            'rate' => 50000,
        ]);

        $response->assertStatus(201);
        $data = $response->json('data');
        $this->assertEquals(500000, $data['total_amount']);
    }
}

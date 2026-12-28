<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Project;
use App\Models\ProjectEmployee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_can_list_employees(): void
    {
        Employee::factory()->count(3)->create(['user_id' => $this->user->id]);

        $response = $this->getJson('/api/v1/employees');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonCount(3, 'data');
    }

    public function test_can_create_employee(): void
    {
        $response = $this->postJson('/api/v1/employees', [
            'name' => 'Raju Kumar',
            'mobile' => '9876543210',
            'role' => 'electrician',
            'salary_type' => 'daily',
            'daily_rate' => 80000,
            'joining_date' => '2026-01-01',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => ['name' => 'Raju Kumar'],
            ]);

        $this->assertDatabaseHas('employees', [
            'name' => 'Raju Kumar',
            'daily_rate' => 80000,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_can_update_employee(): void
    {
        $employee = Employee::factory()->create(['user_id' => $this->user->id]);

        $response = $this->putJson("/api/v1/employees/{$employee->id}", [
            'name' => 'Updated Name',
            'daily_rate' => 90000,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_can_delete_employee(): void
    {
        $employee = Employee::factory()->create(['user_id' => $this->user->id]);

        $response = $this->deleteJson("/api/v1/employees/{$employee->id}");

        $response->assertOk();
        $this->assertSoftDeleted('employees', ['id' => $employee->id]);
    }

    public function test_can_get_employee_summary(): void
    {
        $employee = Employee::factory()->create(['user_id' => $this->user->id]);

        $response = $this->getJson("/api/v1/employees/{$employee->id}/summary");

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_can_get_employee_projects(): void
    {
        $employee = Employee::factory()->create(['user_id' => $this->user->id]);
        $customer = Customer::factory()->create(['user_id' => $this->user->id]);
        $project = Project::factory()->create([
            'user_id' => $this->user->id,
            'customer_id' => $customer->id,
        ]);

        ProjectEmployee::create([
            'user_id' => $this->user->id,
            'project_id' => $project->id,
            'employee_id' => $employee->id,
            'assigned_date' => '2026-01-15',
            'status' => 'active',
        ]);

        $response = $this->getJson("/api/v1/employees/{$employee->id}/projects");

        $response->assertOk()
            ->assertJson(['success' => true]);
    }
}

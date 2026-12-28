<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\ProjectContract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContractTest extends TestCase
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
            'project_type' => 'contract',
        ]);
    }

    public function test_can_list_contracts(): void
    {
        ProjectContract::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'contract_number' => 'CTR-001',
            'title' => 'Main Contract',
            'agreed_amount' => 5000000,
            'status' => 'draft',
            'version_number' => 1,
        ]);

        $response = $this->getJson('/api/v1/contracts');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_can_create_contract(): void
    {
        $response = $this->postJson('/api/v1/contracts', [
            'project_id' => $this->project->id,
            'contract_number' => 'CTR-202601-001',
            'title' => 'Electrical Work Contract',
            'agreed_amount' => 7500000,
            'advance_expected' => 2000000,
            'contract_date' => '2026-01-15',
            'included_work' => 'All electrical wiring',
            'payment_terms' => '50% advance, 50% on completion',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('project_contracts', [
            'contract_number' => 'CTR-202601-001',
            'agreed_amount' => 7500000,
        ]);
    }

    public function test_can_update_contract(): void
    {
        $contract = ProjectContract::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'contract_number' => 'CTR-001',
            'title' => 'Original Title',
            'agreed_amount' => 5000000,
            'status' => 'draft',
            'version_number' => 1,
        ]);

        $response = $this->putJson("/api/v1/contracts/{$contract->id}", [
            'title' => 'Updated Title',
            'agreed_amount' => 6000000,
        ]);

        $response->assertOk();
    }

    public function test_can_approve_contract(): void
    {
        $contract = ProjectContract::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'contract_number' => 'CTR-001',
            'title' => 'Contract A',
            'agreed_amount' => 5000000,
            'status' => 'draft',
            'version_number' => 1,
        ]);

        $response = $this->postJson("/api/v1/contracts/{$contract->id}/approve");

        $response->assertOk();
        $this->assertDatabaseHas('project_contracts', [
            'id' => $contract->id,
            'status' => 'approved',
        ]);
    }

    public function test_can_complete_contract(): void
    {
        $contract = ProjectContract::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'contract_number' => 'CTR-001',
            'title' => 'Contract A',
            'agreed_amount' => 5000000,
            'status' => 'approved',
            'version_number' => 1,
        ]);

        $response = $this->postJson("/api/v1/contracts/{$contract->id}/complete");

        $response->assertOk();
        $this->assertDatabaseHas('project_contracts', [
            'id' => $contract->id,
            'status' => 'completed',
        ]);
    }

    public function test_can_get_contract_versions(): void
    {
        $contract = ProjectContract::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'contract_number' => 'CTR-001',
            'title' => 'Contract A',
            'agreed_amount' => 5000000,
            'status' => 'draft',
            'version_number' => 1,
        ]);

        $response = $this->getJson("/api/v1/contracts/{$contract->id}/versions");

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_cannot_approve_already_approved_contract(): void
    {
        $contract = ProjectContract::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'contract_number' => 'CTR-001',
            'title' => 'Contract A',
            'agreed_amount' => 5000000,
            'status' => 'approved',
            'version_number' => 1,
        ]);

        $response = $this->postJson("/api/v1/contracts/{$contract->id}/approve");

        $response->assertStatus(400);
    }
}

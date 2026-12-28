<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\SyncDevice;
use App\Models\SyncRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SyncTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $deviceUuid;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
        $this->deviceUuid = (string) Str::uuid();
    }

    public function test_can_register_device(): void
    {
        $response = $this->postJson('/api/v1/sync/register-device', [
            'device_uuid' => $this->deviceUuid,
            'device_name' => 'iPhone 15',
            'platform' => 'ios',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('sync_devices', [
            'device_uuid' => $this->deviceUuid,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_can_push_changes(): void
    {
        SyncDevice::create([
            'user_id' => $this->user->id,
            'device_uuid' => $this->deviceUuid,
            'device_name' => 'Test Device',
            'platform' => 'android',
        ]);

        $recordId = (string) Str::uuid();

        $response = $this->postJson('/api/v1/sync/push', [
            'device_uuid' => $this->deviceUuid,
            'changes' => [
                [
                    'table' => 'customers',
                    'record_id' => $recordId,
                    'operation' => 'create',
                    'version' => 1,
                    'client_updated_at' => '2026-01-15T10:00:00Z',
                    'data' => [
                        'name' => 'Sync Customer',
                        'mobile' => '9876543210',
                        'status' => 'active',
                    ],
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_can_pull_changes(): void
    {
        SyncDevice::create([
            'user_id' => $this->user->id,
            'device_uuid' => $this->deviceUuid,
            'device_name' => 'Test Device',
            'platform' => 'android',
        ]);

        Customer::factory()->count(3)->create(['user_id' => $this->user->id]);

        $response = $this->getJson("/api/v1/sync/pull?device_uuid={$this->deviceUuid}");

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_duplicate_push_prevention(): void
    {
        SyncDevice::create([
            'user_id' => $this->user->id,
            'device_uuid' => $this->deviceUuid,
            'device_name' => 'Test Device',
            'platform' => 'android',
        ]);

        $recordId = (string) Str::uuid();

        SyncRecord::create([
            'user_id' => $this->user->id,
            'device_uuid' => $this->deviceUuid,
            'table_name' => 'customers',
            'record_id' => $recordId,
            'operation' => 'create',
            'version' => 1,
            'synced_at' => now(),
        ]);

        $response = $this->postJson('/api/v1/sync/push', [
            'device_uuid' => $this->deviceUuid,
            'changes' => [
                [
                    'table' => 'customers',
                    'record_id' => $recordId,
                    'operation' => 'create',
                    'version' => 1,
                    'client_updated_at' => '2026-01-15T10:00:00Z',
                    'data' => [
                        'name' => 'Duplicate Customer',
                        'mobile' => '9876543210',
                    ],
                ],
            ],
        ]);

        $response->assertOk();
        $data = $response->json('data');
        $rejected = $data['rejected'] ?? [];
        $this->assertNotEmpty($rejected);
    }

    public function test_can_bootstrap(): void
    {
        Customer::factory()->count(5)->create(['user_id' => $this->user->id]);

        $response = $this->getJson('/api/v1/sync/bootstrap');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Models\UserDevice;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeviceTokenRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_unauthenticated_user_cannot_register_device_token(): void
    {
        $this->postJson('/api/v1/devices', [
            'token' => 'fcm-token-123',
            'platform' => 'android',
        ])->assertUnauthorized();
    }

    public function test_authenticated_user_can_register_and_refresh_fcm_device_token(): void
    {
        $user = User::factory()->create(['locale' => 'ar']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/devices', [
            'token' => 'fcm-sample-token-001',
            'platform' => 'android',
            'device_name' => 'Pixel 8',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.device_name', 'Pixel 8')
            ->assertJsonPath('data.locale', 'ar');

        $this->assertDatabaseHas('user_devices', [
            'user_id' => $user->id,
            'token' => 'fcm-sample-token-001',
            'platform' => 'android',
        ]);

        // Refreshing the same token updates the record idempotently
        $this->postJson('/api/v1/devices', [
            'token' => 'fcm-sample-token-001',
            'platform' => 'web',
            'device_name' => 'Chrome Desktop',
        ])->assertCreated()
            ->assertJsonPath('data.platform', 'web');

        $this->assertDatabaseCount('user_devices', 1);
        $this->assertSame(['fcm-sample-token-001'], $user->routeNotificationForFcm());
    }

    public function test_user_can_revoke_own_device_token_but_not_others(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $device = UserDevice::query()->create([
            'user_id' => $owner->id,
            'token' => 'fcm-owner-token',
            'platform' => 'web',
        ]);

        Sanctum::actingAs($otherUser);
        $this->deleteJson("/api/v1/devices/{$device->public_id}")
            ->assertNotFound();

        Sanctum::actingAs($owner);
        $this->deleteJson("/api/v1/devices/{$device->public_id}")
            ->assertOk()
            ->assertJsonPath('message', 'Device token revoked.');

        $this->assertDatabaseMissing('user_devices', [
            'id' => $device->id,
        ]);
    }
}

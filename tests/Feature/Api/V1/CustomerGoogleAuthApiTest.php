<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerGoogleAuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        config()->set('services.google.client_id', 'test-client-id.apps.googleusercontent.com');
    }

    public function test_google_auth_registers_new_customer_and_returns_token(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'sub' => 'google-sub-12345',
                'aud' => 'test-client-id.apps.googleusercontent.com',
                'email' => 'newcustomer@gmail.com',
                'email_verified' => 'true',
                'name' => 'Sara Ahmed',
                'picture' => 'https://example.com/avatar.jpg',
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'valid-id-token',
            'device_name' => 'flutter-customer',
            'locale' => 'en',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.is_new', true)
            ->assertJsonPath('data.user.email', 'newcustomer@gmail.com')
            ->assertJsonStructure(['data' => ['token', 'token_type', 'user']]);

        $user = User::where('email', 'newcustomer@gmail.com')->firstOrFail();
        $this->assertEquals('google-sub-12345', $user->google_id);
        $this->assertTrue($user->hasRole('customer'));
    }

    public function test_google_auth_rejects_invalid_token_and_admin_accounts(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response(['error' => 'invalid_token'], 400),
        ]);

        $this->postJson('/api/v1/auth/google', [
            'id_token' => 'bad-token',
        ])->assertStatus(422);

        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->assignRole('super_admin');

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'sub' => 'google-admin-sub',
                'aud' => 'test-client-id.apps.googleusercontent.com',
                'email' => 'admin@example.com',
                'email_verified' => 'true',
                'name' => 'Admin User',
            ], 200),
        ]);

        $this->postJson('/api/v1/auth/google', [
            'id_token' => 'admin-id-token',
        ])->assertStatus(422);
    }
}

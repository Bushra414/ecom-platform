<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_register_via_api_with_email(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Ahmed Mahmoud',
            'email' => 'ahmed@shoppingstreets.eg',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'device_name' => 'flutter-customer-app',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'locale',
                        'status',
                        'roles',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'ahmed@shoppingstreets.eg',
        ]);

        $user = User::where('email', 'ahmed@shoppingstreets.eg')->first();
        $this->assertNotNull($user);
        $this->assertEquals(26, strlen($user->public_id));
        $this->assertTrue($user->hasRole('customer'));
    }

    public function test_user_can_register_via_api_with_phone(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Mohamed Ali',
            'phone' => '+201011112222',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'device_name' => 'flutter-merchant-app',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.user.phone', '+201011112222');

        $this->assertDatabaseHas('users', [
            'phone' => '+201011112222',
        ]);
    }

    public function test_user_registration_requires_at_least_one_contact_method(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'No Contact User',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'phone']);
    }

    public function test_user_can_login_via_api_with_email(): void
    {
        $user = User::factory()->create([
            'email' => 'seller@shoppingstreets.eg',
            'password_hash' => Hash::make('SellerSecret123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'seller@shoppingstreets.eg',
            'password' => 'SellerSecret123!',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'user' => [
                        'id',
                        'email',
                    ],
                ],
            ]);
    }

    public function test_user_can_login_via_api_with_phone(): void
    {
        $user = User::factory()->create([
            'phone' => '+201099998888',
            'password_hash' => Hash::make('PhonePass123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'identifier' => '+201099998888',
            'password' => 'PhonePass123!',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.user.phone', '+201099998888');
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'victim@shoppingstreets.eg',
            'password_hash' => Hash::make('CorrectPass123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'victim@shoppingstreets.eg',
            'password' => 'WrongPass!',
            'device_name' => 'attacker-device',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['identifier']);
    }

    public function test_api_response_does_not_leak_internal_integer_id(): void
    {
        $user = User::factory()->create([
            'email' => 'privacy@shoppingstreets.eg',
            'password_hash' => Hash::make('Pass123!'),
        ]);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'privacy@shoppingstreets.eg',
            'password' => 'Pass123!',
        ]);

        $data = $loginResponse->json('data.user');

        // Must expose public_id (ULID, length 26) as 'id'
        $this->assertEquals($user->public_id, $data['id']);
        $this->assertEquals(26, strlen($data['id']));

        // Must not expose internal auto-increment integer ID
        $this->assertArrayNotHasKey('internal_id', $data);
        $this->assertNotEquals($user->id, $data['id']);
    }

    public function test_authenticated_user_can_fetch_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Kareem Tarek',
            'email' => 'kareem@shoppingstreets.eg',
        ]);
        $user->assignRole('customer');

        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me');

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $user->public_id)
            ->assertJsonPath('data.name', 'Kareem Tarek')
            ->assertJsonPath('data.roles.0', 'customer');
    }

    public function test_unauthenticated_request_to_me_endpoint_returns_401(): void
    {
        $response = $this->getJson('/api/v1/me');

        $response->assertStatus(401);
    }

    public function test_user_can_logout_via_api_and_revoke_token(): void
    {
        $user = User::factory()->create([
            'email' => 'logout@shoppingstreets.eg',
        ]);

        $token = $user->createToken('revocable-token')->plainTextToken;

        $logoutResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout');

        $logoutResponse->assertStatus(200);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);

        app('auth')->forgetGuards();

        // Subsequent call with the same token must fail with 401
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me')
            ->assertStatus(401);
    }
}

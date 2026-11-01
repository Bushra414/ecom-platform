<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Merchants\Models\Merchant;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_create_merchant_business_via_api(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('merchant-device')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/merchant/businesses', [
                'display_name' => 'Al-Basha Electronics',
                'legal_name' => 'Al-Basha Trading LLC',
                'business_type' => 'retail',
                'description' => 'Specialized in flagship phones and home appliances.',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.display_name', 'Al-Basha Electronics')
            ->assertJsonPath('data.business_type', 'retail')
            ->assertJsonPath('data.verification_status', 'not_submitted')
            ->assertJsonPath('data.status', 'active');

        $merchant = Merchant::where('display_name', 'Al-Basha Electronics')->first();
        $this->assertNotNull($merchant);
        $this->assertTrue($merchant->hasOwner($user));
        $this->assertTrue($user->fresh()->hasRole('merchant'));

        // Onboarding progress initialized
        $this->assertDatabaseHas('onboarding_progress', [
            'merchant_id' => $merchant->id,
            'business_created' => true,
            'store_created' => false,
        ]);
    }

    public function test_single_user_can_own_multiple_merchant_businesses(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('multi-business')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/merchant/businesses', [
                'display_name' => 'Business Alpha',
                'business_type' => 'retail',
            ])->assertStatus(201);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/merchant/businesses', [
                'display_name' => 'Business Beta',
                'business_type' => 'wholesale',
            ])->assertStatus(201);

        $listResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/merchant/businesses');

        $listResponse->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_merchant_business_creation_requires_valid_business_type(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/merchant/businesses', [
                'display_name' => 'Invalid Business',
                'business_type' => 'unsupported_type',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['business_type']);
    }
}

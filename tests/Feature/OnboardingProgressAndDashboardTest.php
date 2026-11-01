<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Models\Market;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingProgressAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);
    }

    public function test_onboarding_progress_api_returns_milestones_and_next_action(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('merchant-device')->plainTextToken;

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Horizon Electronics',
            legalName: null,
            businessType: BusinessType::Retail
        ));

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/merchant/businesses/{$merchant->public_id}/onboarding-progress");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'merchant_id',
                    'display_name',
                    'verification_status',
                    'milestones' => [
                        'registration' => ['label', 'status', 'steps'],
                        'store_publication' => ['label', 'status', 'steps', 'blockers'],
                        'online_selling' => ['label', 'status', 'steps', 'blockers'],
                    ],
                    'next_action' => ['key', 'label', 'route'],
                ],
            ])
            ->assertJsonPath('data.next_action.key', 'create_store');
    }

    public function test_merchant_web_onboarding_dashboard_loads(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Web Merchant',
            legalName: null,
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل ويب عبد العزيز',
            addressText: '١٠ شارع عبد العزيز'
        ));

        $response = $this->actingAs($user, 'web')
            ->get('/merchant/onboarding');

        $response->assertStatus(200)
            ->assertSee('Web Merchant')
            ->assertSee('محل ويب عبد العزيز');
    }

    public function test_merchant_web_forms_save_successfully(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        // Stage 2: Business form save
        $this->actingAs($user, 'web')
            ->post('/merchant/onboarding/business', [
                'display_name' => 'Al-Amal Appliances',
                'business_type' => 'retail',
            ])->assertRedirect('/merchant/onboarding/store');

        $this->assertDatabaseHas('merchants', [
            'display_name' => 'Al-Amal Appliances',
        ]);
    }
}

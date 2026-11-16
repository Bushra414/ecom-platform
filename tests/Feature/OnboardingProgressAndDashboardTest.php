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

    public function test_merchant_onboarding_views_render_in_arabic_and_english(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Al-Basha Electronics',
            legalName: 'Al-Basha LLC',
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'معرض الباشا',
            nameEn: 'Al-Basha Showroom',
            addressText: '٤٢ شارع عبد العزيز'
        ));

        // Test Arabic Routes
        $arHub = $this->actingAs($user, 'web')->get('/ar/merchant/onboarding');
        $arHub->assertStatus(200)
            ->assertSee('المركز الرئيسي لإطلاق المعرض والنشاط التجاري')
            ->assertSee('مؤشر جاهزية المتجر للتدشين');

        $arBusiness = $this->actingAs($user, 'web')->get('/ar/merchant/onboarding/business');
        $arBusiness->assertStatus(200)
            ->assertSee('المرحلة الأولى من ٣')
            ->assertSee('الاسم التجاري للمحل / المعرض');

        $arStore = $this->actingAs($user, 'web')->get('/ar/merchant/onboarding/store');
        $arStore->assertStatus(200)
            ->assertSee('المرحلة الثانية من ٣')
            ->assertSee('تحديد مدخل المحل على خريطة الشارع');

        $arVerification = $this->actingAs($user, 'web')->get('/ar/merchant/onboarding/verification');
        $arVerification->assertStatus(200)
            ->assertSee('المرحلة الثالثة من ٣')
            ->assertSee('حالة التوثيق القانوني');

        // Test English Routes
        $enHub = $this->actingAs($user, 'web')->get('/merchant/onboarding');
        $enHub->assertStatus(200)
            ->assertSee('Storefront & Commercial Entity Launch Center')
            ->assertSee('Store Launch Readiness Gauge');

        $enBusiness = $this->actingAs($user, 'web')->get('/merchant/onboarding/business');
        $enBusiness->assertStatus(200)
            ->assertSee('Stage 1 of 3')
            ->assertSee('Commercial Display Name (Public Customer Name)');

        $enStore = $this->actingAs($user, 'web')->get('/merchant/onboarding/store');
        $enStore->assertStatus(200)
            ->assertSee('Stage 2 of 3')
            ->assertSee('Pin Shop Entrance on Street Map');

        $enVerification = $this->actingAs($user, 'web')->get('/merchant/onboarding/verification');
        $enVerification->assertStatus(200)
            ->assertSee('Stage 3 of 3')
            ->assertSee('Legal Verification Status');
    }

    public function test_onboarding_progress_api_respects_locale(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('merchant-device')->plainTextToken;

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Horizon Electronics',
            legalName: null,
            businessType: BusinessType::Retail
        ));

        // Arabic API Request
        $arResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('Accept-Language', 'ar')
            ->getJson("/api/v1/merchant/businesses/{$merchant->public_id}/onboarding-progress");

        $arResponse->assertStatus(200)
            ->assertJsonPath('data.milestones.registration.label', 'تسجيل الكيان التجاري والمعرض')
            ->assertJsonPath('data.next_action.label', 'إنشاء متجرك الأول');

        // English API Request
        $enResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('Accept-Language', 'en')
            ->getJson("/api/v1/merchant/businesses/{$merchant->public_id}/onboarding-progress");

        $enResponse->assertStatus(200)
            ->assertJsonPath('data.milestones.registration.label', 'Business Entity & Store Registration')
            ->assertJsonPath('data.next_action.label', 'Create Your First Store');
    }

    public function test_merchant_can_save_store_with_plus_code_and_hidden_coordinates(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Al-Farouk Traders',
            legalName: 'Al-Farouk LLC',
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        // 1. Visit Store view: verify coordinates are hidden and Plus Code is displayed
        $viewResponse = $this->actingAs($user, 'web')->get('/merchant/onboarding/store');
        $viewResponse->assertOk()
            ->assertDontSee('type="number" name="latitude"', false)
            ->assertDontSee('type="number" name="longitude"', false)
            ->assertSee('type="hidden" name="latitude"', false)
            ->assertSee('type="hidden" name="longitude"', false)
            ->assertSee('type="hidden" name="plus_code"', false)
            ->assertSee('display-plus-code');

        // 2. Submit store with Google Maps produced address & Plus Code
        $postResponse = $this->actingAs($user, 'web')->post('/merchant/onboarding/store', [
            'market_id' => $market->id,
            'name_ar' => 'محل الفاروق للأجهزة',
            'name_en' => 'Al-Farouk Store',
            'address_text' => '١٤ شارع العطار، العتبة، القاهرة',
            'plus_code' => '8G4P2QC9+XX',
            'latitude' => 30.051234,
            'longitude' => 31.251234,
        ]);

        $postResponse->assertRedirect('/merchant/onboarding/verification');

        $this->assertDatabaseHas('store_locations', [
            'address_text' => '١٤ شارع العطار، العتبة، القاهرة',
            'plus_code' => '8G4P2QC9+XX',
            'latitude' => 30.051234,
            'longitude' => 31.251234,
        ]);
    }

    public function test_onboarding_views_render_common_translation_keys_without_raw_strings(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Al-Farouk Traders',
            legalName: 'Al-Farouk LLC',
            businessType: BusinessType::Retail
        ));

        // English business view
        $responseEn = $this->actingAs($user, 'web')->get('/merchant/onboarding/business');
        $responseEn->assertOk()
            ->assertDontSee('merchant.onboarding.common.back_to_hub')
            ->assertDontSee('merchant.onboarding.common.abdel_aziz_street')
            ->assertSee('Back to Command Hub');

        // Arabic business view
        $responseAr = $this->actingAs($user, 'web')->get('/ar/merchant/onboarding/business');
        $responseAr->assertOk()
            ->assertDontSee('merchant.onboarding.common.back_to_hub')
            ->assertDontSee('merchant.onboarding.common.abdel_aziz_street')
            ->assertSee('العودة للوحة التحكم');

        // English store view
        $responseStoreEn = $this->actingAs($user, 'web')->get('/merchant/onboarding/store');
        $responseStoreEn->assertOk()
            ->assertDontSee('merchant.onboarding.common.back_to_hub')
            ->assertSee('Back to Command Hub');

        // Arabic store view
        $responseStoreAr = $this->actingAs($user, 'web')->get('/ar/merchant/onboarding/store');
        $responseStoreAr->assertOk()
            ->assertDontSee('merchant.onboarding.common.back_to_hub')
            ->assertSee('العودة للوحة التحكم');
    }
}

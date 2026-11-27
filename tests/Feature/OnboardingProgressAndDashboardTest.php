<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Moderation\Actions\RejectMerchantVerification;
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
            ->assertSee('المرحلة 1')
            ->assertSee('الاسم التجاري للمحل / المعرض');

        $arStore = $this->actingAs($user, 'web')->get('/ar/merchant/onboarding/store');
        $arStore->assertStatus(200)
            ->assertSee('المرحلة 3')
            ->assertSee('تحديد مدخل المحل على خريطة الشارع');

        $arVerification = $this->actingAs($user, 'web')->get('/ar/merchant/onboarding/verification');
        $arVerification->assertStatus(200)
            ->assertSee('المرحلة 4')
            ->assertSee('حالة التوثيق القانوني');

        // Test English Routes
        $enHub = $this->actingAs($user, 'web')->get('/merchant/onboarding');
        $enHub->assertStatus(200)
            ->assertSee('Storefront & Commercial Entity Launch Center')
            ->assertSee('Store Launch Readiness Gauge');

        $enBusiness = $this->actingAs($user, 'web')->get('/merchant/onboarding/business');
        $enBusiness->assertStatus(200)
            ->assertSee('Stage 1')
            ->assertSee('Commercial Display Name (Public Customer Name)');

        $enStore = $this->actingAs($user, 'web')->get('/merchant/onboarding/store');
        $enStore->assertStatus(200)
            ->assertSee('Stage 3')
            ->assertSee('Pin Shop Entrance on Street Map');

        $enVerification = $this->actingAs($user, 'web')->get('/merchant/onboarding/verification');
        $enVerification->assertStatus(200)
            ->assertSee('Stage 4')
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

    public function test_streamlined_onboarding_wizard_handles_name_merging_and_defaults(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        // 1. Submit Stage 1 with single display_name (no legal_name submitted)
        $this->actingAs($user, 'web')
            ->post('/merchant/onboarding/business', [
                'display_name' => 'El-Helal Store',
                'business_type' => 'retail',
            ])->assertRedirect('/merchant/onboarding/store');

        $merchant = $user->activeMerchant();
        $this->assertNotNull($merchant);
        $this->assertSame('El-Helal Store', $merchant->display_name);
        $this->assertSame('El-Helal Store', $merchant->legal_name);

        // 2. Submit Stage 2 with single branch name and single phone
        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();
        $this->actingAs($user, 'web')
            ->post('/merchant/onboarding/store', [
                'market_id' => $market->id,
                'name_ar' => 'فرع الهلال الميداني',
                'address_text' => '٢٢ شارع عبد العزيز، العتبة',
                'contact_phone' => '+201012345678',
            ])->assertRedirect('/merchant/onboarding/verification');

        $store = $merchant->stores()->first();
        $this->assertNotNull($store);
        $this->assertSame('فرع الهلال الميداني', $store->name_ar);
        $this->assertSame('فرع الهلال الميداني', $store->name_en);
        $this->assertSame('+201012345678', $store->contact_phone);
    }

    public function test_onboarding_progress_handles_verification_needs_changes_and_rejection(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Al-Farouk Traders',
            legalName: 'Al-Farouk LLC',
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();
        app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل الفاروق للأجهزة',
            addressText: '١٤ شارع العطار، العتبة'
        ));

        $reviewer = User::factory()->create();
        $reviewer->assignRole('super_admin');

        // Simulate changes requested by admin reviewer
        app(RejectMerchantVerification::class)->execute(
            merchant: $merchant,
            reviewer: $reviewer,
            reason: 'National ID front scan is blurry. Please upload high resolution.',
            needsChangesOnly: true
        );

        // Verify API milestone status and next action reflect needs_changes
        $token = $user->createToken('merchant-app')->plainTextToken;
        $apiResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/merchant/businesses/{$merchant->public_id}/onboarding-progress");

        $apiResponse->assertOk()
            ->assertJsonPath('data.verification_status', 'needs_changes')
            ->assertJsonPath('data.milestones.online_selling.status', 'needs_changes')
            ->assertJsonPath('data.next_action.key', 'resubmit_verification');

        // Verify Web Hub shows the feedback and resubmit CTA
        $hubResponse = $this->actingAs($user, 'web')->get('/merchant/onboarding');
        $hubResponse->assertOk()
            ->assertSee('National ID front scan is blurry')
            ->assertSee('Fix & Resubmit Documents');

        // Verify Verification Form shows the needs_changes banner
        $verResponse = $this->actingAs($user, 'web')->get('/merchant/onboarding/verification');
        $verResponse->assertOk()
            ->assertSee('National ID front scan is blurry')
            ->assertSee('Upload Corrected Documents & Resubmit');

        // Simulate rejection
        app(RejectMerchantVerification::class)->execute(
            merchant: $merchant,
            reviewer: $reviewer,
            reason: 'Commercial activity could not be verified in the selected district.',
            needsChangesOnly: false
        );

        $hubResponseRejected = $this->actingAs($user, 'web')->get('/merchant/onboarding');
        $hubResponseRejected->assertOk()
            ->assertSee('Verification Declined')
            ->assertSee('Commercial activity could not be verified');
    }

    public function test_merchant_can_update_business_profile_before_verification(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Initial Store Name',
            legalName: 'Initial Legal LLC',
            businessType: BusinessType::Retail
        ));

        $response = $this->actingAs($user, 'web')->post('/merchant/onboarding/business', [
            'display_name' => 'Updated Commercial Brand',
            'legal_name' => 'Updated Commercial Brand Official LLC',
            'business_type' => 'both',
            'description' => 'Updated bio information',
        ]);

        $response->assertRedirect('/merchant/onboarding/store');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'display_name' => 'Updated Commercial Brand',
            'legal_name' => 'Updated Commercial Brand Official LLC',
            'business_type' => 'both',
            'description' => 'Updated bio information',
        ]);
    }

    public function test_saving_business_while_pending_resets_verification_status(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Pending Merchant',
            businessType: BusinessType::Retail
        ));

        $merchant->update(['verification_status' => VerificationStatus::Pending]);
        $merchant->onboarding?->update(['verification_submitted' => true]);

        $response = $this->actingAs($user, 'web')->post('/merchant/onboarding/business', [
            'display_name' => 'Pending Merchant Renamed',
            'business_type' => 'retail',
        ]);

        $response->assertRedirect('/merchant/onboarding/store');

        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'display_name' => 'Pending Merchant Renamed',
            'verification_status' => 'not_submitted',
        ]);

        $this->assertDatabaseHas('onboarding_progress', [
            'merchant_id' => $merchant->id,
            'verification_submitted' => false,
        ]);
    }

    public function test_merchant_cannot_update_business_profile_when_approved(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Approved Merchant',
            businessType: BusinessType::Retail
        ));

        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $response = $this->actingAs($user, 'web')->post('/merchant/onboarding/business', [
            'display_name' => 'Attempted Change After Approval',
            'business_type' => 'retail',
        ]);

        $response->assertRedirect('/merchant/dashboard');
        $response->assertSessionHas('info');

        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'display_name' => 'Approved Merchant',
        ]);
    }

    public function test_merchant_can_update_store_and_location_before_verification(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Cairo Electronics Group',
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'الفرع القديم',
            addressText: 'العنوان القديم'
        ));

        $response = $this->actingAs($user, 'web')->post('/merchant/onboarding/store', [
            'market_id' => $market->id,
            'name_ar' => 'الفرع المحدث الجديد',
            'name_en' => 'Updated New Branch',
            'address_text' => 'شارع عبدالعزيز الرئيسي رقم 50',
            'contact_phone' => '+201099887766',
            'plus_code' => '8G4P2QC9+YY',
            'latitude' => 30.0511,
            'longitude' => 31.2499,
        ]);

        $response->assertRedirect('/merchant/onboarding/verification');
        $response->assertSessionHas('success');

        // Verify existing store was updated without creating a second store
        $this->assertEquals(1, $merchant->stores()->count());
        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'name_ar' => 'الفرع المحدث الجديد',
            'name_en' => 'Updated New Branch',
            'contact_phone' => '+201099887766',
        ]);

        $this->assertDatabaseHas('store_locations', [
            'store_id' => $store->id,
            'address_text' => 'شارع عبدالعزيز الرئيسي رقم 50',
            'plus_code' => '8G4P2QC9+YY',
        ]);
    }

    public function test_merchant_can_save_business_and_return_to_hub(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $response = $this->actingAs($user, 'web')->post('/merchant/onboarding/business', [
            'display_name' => 'Cairo Hub Store',
            'business_type' => 'retail',
            'action' => 'save_and_hub',
        ]);

        $response->assertRedirect('/merchant/onboarding');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('merchants', [
            'display_name' => 'Cairo Hub Store',
        ]);
    }

    public function test_merchant_can_save_store_and_return_to_hub(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Cairo Hub Merchant',
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        $response = $this->actingAs($user, 'web')->post('/merchant/onboarding/store', [
            'market_id' => $market->id,
            'name_ar' => 'فرع العتبة السريع',
            'address_text' => 'شارع عبدالعزيز رقم 12',
            'action' => 'save_and_hub',
        ]);

        $response->assertRedirect('/merchant/onboarding');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('stores', [
            'merchant_id' => $merchant->id,
            'name_ar' => 'فرع العتبة السريع',
        ]);
    }

    public function test_dashboard_displays_direct_edit_buttons_for_milestones(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Al-Nour Trade Hub',
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل النور سنتر',
            addressText: '١٥ شارع عبد العزيز'
        ));

        $response = $this->actingAs($user, 'web')->get('/merchant/onboarding');

        $response->assertStatus(200);
        // Milestone 1 has edit link
        $response->assertSee('/merchant/onboarding/business');
        // Milestone 2 has edit link
        $response->assertSee('/merchant/onboarding/store');
        // Milestone 3 has verification link
        $response->assertSee('/merchant/onboarding/verification');
    }

    public function test_wizard_views_render_stepper_and_previous_step_navigation(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Navigation Test Store',
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'فرع التنقل',
            addressText: '١٥ شارع عبد العزيز'
        ));

        // Step 1: Business form has stepper and save_and_hub button
        $r1 = $this->actingAs($user, 'web')->get('/merchant/onboarding/business');
        $r1->assertStatus(200)
            ->assertSee('save_and_hub')
            ->assertSee('save_and_continue')
            ->assertSee('/merchant/onboarding/store');

        // Step 2: Store form has stepper, previous step, and save_and_hub button
        $r2 = $this->actingAs($user, 'web')->get('/merchant/onboarding/store');
        $r2->assertStatus(200)
            ->assertSee('save_and_hub')
            ->assertSee('save_and_continue')
            ->assertSee('/merchant/onboarding/business');

        // Step 3: Verification form has stepper and previous step to store
        $r3 = $this->actingAs($user, 'web')->get('/merchant/onboarding/verification');
        $r3->assertStatus(200)
            ->assertSee('/merchant/onboarding/store');
    }
}

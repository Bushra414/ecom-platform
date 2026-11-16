<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiStoreManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);
        $this->seed(StoreTypeAndCategoryAttributeSeeder::class);
    }

    public function test_unverified_merchant_cannot_create_additional_store(): void
    {
        $user = User::factory()->create(['name' => 'Pending Merchant']);
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Pending Shop',
            legalName: 'Pending Shop Co.',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Pending]);

        $market = Market::where('status', 'active')->firstOrFail();
        $store1 = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل قيد التوثيق',
            addressText: 'وسط البلد'
        ));
        $store1->update(['verification_status' => StoreVerificationStatus::PendingVerification]);

        $storeType = StoreType::first();

        // Attempt to create a 2nd store
        $response = $this->actingAs($user)->post('/merchant/stores', [
            'market_id' => $market->id,
            'store_type_id' => $storeType->id,
            'name_ar' => 'فرع إضافي غير مسموح',
            'address_text' => 'شارع الجمهورية',
        ]);

        $response->assertRedirect('/merchant/stores');
        $response->assertSessionHas('error');
        $this->assertEquals(1, $merchant->stores()->count());
    }

    public function test_verified_merchant_can_create_and_switch_between_multiple_stores(): void
    {
        $user = User::factory()->create(['name' => 'Verified Multi Merchant']);
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Mega Electronics',
            legalName: 'Mega Electronics SAE',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::where('status', 'active')->firstOrFail();
        $store1 = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'فرع العتبة الرئيسي',
            addressText: 'شارع عبد العزيز'
        ));
        $store1->update(['verification_status' => StoreVerificationStatus::Verified]);

        $storeType = StoreType::first();

        // 1. Visit Create Store page
        $createPageResponse = $this->actingAs($user)->get('/merchant/stores/create');
        $createPageResponse->assertStatus(200);

        // 2. Submit 2nd Store
        $postResponse = $this->actingAs($user)->post('/merchant/stores', [
            'market_id' => $market->id,
            'store_type_id' => $storeType->id,
            'name_ar' => 'فرع مدينة نصر',
            'name_en' => 'Nasr City Branch',
            'address_text' => 'شارع مكرم عبيد',
            'plus_code' => '8G4P2QC9+XX',
            'latitude' => 30.0552,
            'longitude' => 31.3321,
        ]);

        $postResponse->assertRedirect('/merchant/stores');
        $postResponse->assertSessionHas('success');

        $this->assertEquals(2, $merchant->stores()->count());
        $store2 = Store::where('name_ar', 'فرع مدينة نصر')->firstOrFail();
        $this->assertDatabaseHas('store_locations', [
            'store_id' => $store2->id,
            'plus_code' => '8G4P2QC9+XX',
        ]);

        // 3. Switch back to Store 1
        $switchResponse = $this->actingAs($user)->post("/merchant/stores/{$store1->public_id}/switch");
        $switchResponse->assertSessionHas('active_store_id', $store1->id);
    }

    public function test_merchant_can_view_edit_store_page_and_update_name_and_location(): void
    {
        $user = User::factory()->create(['name' => 'Store Editor']);
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Al-Bostan Electronics',
            legalName: 'Al-Bostan Electronics LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'اسم المتجر القديم',
            nameEn: 'Old Store Name',
            addressText: 'عنوان قديم 1',
            latitude: 30.0400,
            longitude: 31.2300,
        ));

        // 1. Visit Edit Page
        $editPageResponse = $this->actingAs($user)->get("/merchant/stores/{$store->public_id}/edit");
        $editPageResponse->assertStatus(200);
        $editPageResponse->assertSee('اسم المتجر القديم');
        $editPageResponse->assertSee('عنوان قديم 1');

        // 2. Submit Update with new Name and Location
        $updateResponse = $this->actingAs($user)->put("/merchant/stores/{$store->public_id}", [
            'name_ar' => 'اسم المتجر الجديد المطور',
            'name_en' => 'Updated Modern Store',
            'market_id' => $market->id,
            'district' => 'الموسكي',
            'address_text' => '٢٥ شارع عبد العزيز التجاري، الدور الأرضي',
            'plus_code' => '8G4P3RD8+YY',
            'latitude' => 30.051234,
            'longitude' => 31.249876,
            'contact_phone' => '+201099887766',
            'whatsapp_phone' => '+201011223344',
            'description' => 'المتجر الرسمي المعتمد للإلكترونيات والأجهزة الذكية.',
        ]);

        $updateResponse->assertRedirect('/merchant/stores');
        $updateResponse->assertSessionHas('success');

        // 3. Verify Database Changes
        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'name_ar' => 'اسم المتجر الجديد المطور',
            'name_en' => 'Updated Modern Store',
            'district' => 'الموسكي',
            'contact_phone' => '+201099887766',
        ]);

        $this->assertDatabaseHas('store_locations', [
            'store_id' => $store->id,
            'address_text' => '٢٥ شارع عبد العزيز التجاري، الدور الأرضي',
            'plus_code' => '8G4P3RD8+YY',
            'latitude' => 30.051234,
            'longitude' => 31.249876,
        ]);
    }

    public function test_merchant_cannot_edit_store_belonging_to_another_merchant(): void
    {
        $owner = User::factory()->create(['name' => 'Real Owner']);
        $owner->assignRole('merchant');
        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Real Merchant',
            businessType: BusinessType::Retail
        ));
        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل التاجر الأصلي',
            addressText: 'عنوان المحل الأصلي'
        ));

        $intruder = User::factory()->create(['name' => 'Intruder Merchant']);
        $intruder->assignRole('merchant');
        app(CreateMerchant::class)->execute($intruder, new CreateMerchantData(
            displayName: 'Intruder Business',
            businessType: BusinessType::Retail
        ));

        // Attempting to visit edit page should be forbidden
        $response = $this->actingAs($intruder)->get("/merchant/stores/{$store->public_id}/edit");
        $response->assertStatus(403);

        // Attempting to update should be forbidden
        $updateResponse = $this->actingAs($intruder)->put("/merchant/stores/{$store->public_id}", [
            'name_ar' => 'اختراق اسم المحل',
            'address_text' => 'عنوان مزور',
        ]);
        $updateResponse->assertStatus(403);
    }
}

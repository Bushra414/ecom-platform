<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MerchantProductCategoryRestrictionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            CategoryAndBrandSeeder::class,
            StoreTypeAndCategoryAttributeSeeder::class,
        ]);
    }

    public function test_merchant_add_product_restricts_categories_to_mobile_devices(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Safari Mobile Store',
            legalName: 'Safari Mobile LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->verification_status = VerificationStatus::Approved;
        $merchant->save();

        $mobilesStoreType = StoreType::where('slug', 'mobiles-computers')->first();
        $market = Market::first() ?? Market::create([
            'public_id' => (string) Str::ulid(),
            'name_ar' => 'شارع عبد العزيز',
            'name_en' => 'Abdel Aziz Street',
            'slug' => 'abdel-aziz-street',
            'status' => 'active',
        ]);

        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $mobilesStoreType->id,
            'public_id' => (string) Str::ulid(),
            'slug' => 'safari-mobile-store',
            'name_ar' => 'متجر سفاري للموبايلات',
            'name_en' => 'Safari Mobile Store',
            'verification_status' => StoreVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/ar/merchant/products/create');
        $response->assertStatus(200);

        // Section 1 Category & Brand card must NOT be rendered
        $response->assertDontSee('1. التصنيف والعلامة التجارية');
        $response->assertDontSee('<select name="root_category_id"', false);
        $response->assertDontSee('<select name="brand_id"', false);

        // Hidden input for category must be present
        $response->assertSee('name="primary_category_id"', false);
        $response->assertSee('name="brand_id"', false);

        // Renumbered sections must be present
        $response->assertSee('1. بيانات ومواصفات المنتج الأساسية');
        $response->assertSee('2. ألوان المنتج وعينات الـ HEX');
        $response->assertSee('3. الخصائص الفنية للقسم');
        $response->assertSee('4. عرض السعر والمخزون الخاص بمتجرك');

        // Unrelated store type categories must NOT be present
        $response->assertDontSee('الأجهزة المنزلية والكهربائية');
        $response->assertDontSee('أزياء وملابس');
    }

    public function test_merchant_with_null_store_type_defaults_to_mobile_restriction(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Demo Store',
            legalName: 'Demo Store LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->verification_status = VerificationStatus::Approved;
        $merchant->save();

        $market = Market::first() ?? Market::create([
            'public_id' => (string) Str::ulid(),
            'name_ar' => 'شارع عبد العزيز',
            'name_en' => 'Abdel Aziz Street',
            'slug' => 'abdel-aziz-street-2',
            'status' => 'active',
        ]);

        // Store with null store_type_id
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'store_type_id' => null,
            'public_id' => (string) Str::ulid(),
            'slug' => 'generic-store',
            'name_ar' => 'متجر عام',
            'name_en' => 'Generic Store',
            'verification_status' => StoreVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/ar/merchant/products/create');
        $response->assertStatus(200);

        // Category & Brand section removed, hidden category input present
        $response->assertDontSee('1. التصنيف والعلامة التجارية');
        $response->assertSee('name="primary_category_id"', false);

        // Non-mobile categories must NOT be offered
        $response->assertDontSee('الأجهزة المنزلية والكهربائية');
        $response->assertDontSee('أزياء وملابس');
    }

    public function test_subcategories_endpoint_only_returns_allowed_mobile_categories(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Safari Tech',
            legalName: 'Safari Tech LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->verification_status = VerificationStatus::Approved;
        $merchant->save();

        $mobilesStoreType = StoreType::where('slug', 'mobiles-computers')->first();
        $market = Market::first() ?? Market::create([
            'public_id' => (string) Str::ulid(),
            'name_ar' => 'سوق العتبة',
            'name_en' => 'Attaba Market',
            'slug' => 'attaba-market',
            'status' => 'active',
        ]);

        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $mobilesStoreType->id,
            'public_id' => (string) Str::ulid(),
            'slug' => 'safari-tech',
            'name_ar' => 'سفاري تيك',
            'name_en' => 'Safari Tech',
            'verification_status' => StoreVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $electronicsCat = Category::where('slug', 'electronics')->first();

        $response = $this->actingAs($user)->getJson("/merchant/products/subcategories/{$electronicsCat->id}");
        $response->assertStatus(200);

        // Permitted mobile subcategories must be present
        $response->assertJsonFragment(['slug' => 'smartphones']);
        $response->assertJsonFragment(['slug' => 'laptops-computers']);
    }
}

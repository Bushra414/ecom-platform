<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\CreateListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Models\Market;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifiedMerchantPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);
    }

    private function createMerchantUser(string $name = 'Mohamed Ahmed'): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->assignRole('merchant');

        return $user;
    }

    private function createMerchant(User $owner, string $displayName = 'El-Bostan Electronics', VerificationStatus $status = VerificationStatus::Pending): Merchant
    {
        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: $displayName,
            legalName: $displayName.' Ltd.',
            businessType: BusinessType::Retail
        ));

        $merchant->update(['verification_status' => $status]);

        return $merchant;
    }

    public function test_unverified_merchant_can_access_onboarding_hub(): void
    {
        $owner = $this->createMerchantUser('Unverified Owner');
        $merchant = $this->createMerchant($owner, 'Pending Store', VerificationStatus::Pending);

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();
        app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل قيد الانتظار',
            addressText: 'شارع عبد العزيز'
        ));

        $response = $this->actingAs($owner)->get('/merchant/onboarding');

        $response->assertStatus(200);
        $response->assertViewIs('merchant.onboarding.dashboard');
        $response->assertSee('Pending Store');
    }

    public function test_verified_merchant_is_locked_out_of_onboarding_and_redirected_to_dashboard(): void
    {
        $owner = $this->createMerchantUser('Verified Owner');
        $this->createMerchant($owner, 'Verified Electronics', VerificationStatus::Approved);

        $response = $this->actingAs($owner)->get('/merchant/onboarding');

        $response->assertRedirect('/merchant/dashboard');
        $response->assertSessionHas('info');
    }

    public function test_verified_merchant_onboarding_subroutes_are_all_locked_out(): void
    {
        $owner = $this->createMerchantUser('Verified Owner 2');
        $this->createMerchant($owner, 'Verified Store Two', VerificationStatus::Approved);

        $subroutes = [
            '/merchant/onboarding/business',
            '/merchant/onboarding/store',
            '/merchant/onboarding/listing',
            '/merchant/onboarding/verification',
        ];

        foreach ($subroutes as $url) {
            $response = $this->actingAs($owner)->get($url);
            $response->assertRedirect('/merchant/dashboard');
            $response->assertSessionHas('info');
        }
    }

    public function test_verified_merchant_dashboard_renders_operational_panel_with_real_tenant_data(): void
    {
        $owner = $this->createMerchantUser('Tariq Store Partner');
        $merchant = $this->createMerchant($owner, 'Al-Nour Mobile Hub', VerificationStatus::Approved);

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'فرع شارع عبد العزيز الرئيسي',
            addressText: '١٥ شارع عبد العزيز، وسط البلد، القاهرة'
        ));

        // Create sample product variant & listing
        $category = Category::first();
        $brand = Brand::first();
        $product = Product::create([
            'primary_category_id' => $category?->id,
            'brand_id' => $brand?->id,
            'name_ar' => 'سامسونج جالاكسي إس ٢٤',
            'name_en' => 'Samsung Galaxy S24',
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SAM-S24-BLK',
            'name_ar' => 'أسود 256 جيجا',
            'name_en' => 'Black 256GB',
        ]);

        $listing = app(CreateListing::class)->execute($store, $owner, new CreateListingData(
            productVariantId: $variant->id,
            price: 39999.00,
            stockQuantity: 12,
            sellerSku: 'ALNOUR-S24-001',
            condition: ProductCondition::New
        ));
        $listing->update(['status' => ListingStatus::Active]);

        $response = $this->actingAs($owner)->get('/merchant/dashboard');

        $response->assertStatus(200);
        $response->assertViewIs('merchant.dashboard');
        $response->assertSee('Al-Nour Mobile Hub');
        $response->assertSee('Verified Business');
        $response->assertSee('Physical Stores', false);
        $response->assertSee('فرع شارع عبد العزيز الرئيسي');
        $response->assertSee('Products & Inventory Listings', false);
        $response->assertSee('ALNOUR-S24-001');
        $response->assertSee('39,999.00');
    }

    public function test_merchant_dashboard_enforces_strict_tenant_isolation(): void
    {
        $ownerA = $this->createMerchantUser('Owner Alpha');
        $merchantA = $this->createMerchant($ownerA, 'Alpha Electronics', VerificationStatus::Approved);

        $ownerB = $this->createMerchantUser('Owner Beta');
        $merchantB = $this->createMerchant($ownerB, 'Beta Home Appliances', VerificationStatus::Approved);

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();
        app(CreateStore::class)->execute($merchantA, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل ألفا',
            addressText: '١ شارع عبد العزيز'
        ));

        app(CreateStore::class)->execute($merchantB, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل بيتا السري',
            addressText: '٩٩ شارع العتبة'
        ));

        // Acting as Merchant A
        $responseA = $this->actingAs($ownerA)->get('/merchant/dashboard');
        $responseA->assertStatus(200);
        $responseA->assertSee('Alpha Electronics');
        $responseA->assertSee('محل ألفا');
        $responseA->assertDontSee('Beta Home Appliances');
        $responseA->assertDontSee('محل بيتا السري');
    }

    public function test_merchant_dashboard_renders_in_arabic_and_english(): void
    {
        $owner = $this->createMerchantUser('Bilingual Merchant');
        $this->createMerchant($owner, 'Bilingual Shop', VerificationStatus::Approved);

        // English
        $responseEn = $this->actingAs($owner)->get('/merchant/dashboard');
        $responseEn->assertStatus(200);
        $responseEn->assertViewIs('merchant.dashboard');
        $responseEn->assertSee('Bilingual Shop');
        $responseEn->assertSee('Merchant Hub');

        // Arabic
        $responseAr = $this->actingAs($owner)->get('/ar/merchant/dashboard');
        $responseAr->assertStatus(200);
        $responseAr->assertViewIs('merchant.dashboard');
        $responseAr->assertSee('Bilingual Shop');
    }
}
